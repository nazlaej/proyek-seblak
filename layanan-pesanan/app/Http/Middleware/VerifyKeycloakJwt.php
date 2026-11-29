<?php

namespace App\Http\Middleware;

use App\Exceptions\JwksUnavailable;
use App\Services\KeycloakJwksProvider;
use App\Support\ApiProblem;
use Closure;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VerifyKeycloakJwt
{
    public function __construct(private KeycloakJwksProvider $jwksProvider) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (! is_string($token) || $token === '') {
            return $this->unauthorized('Bearer');
        }

        $header = $this->decodeHeader($token);
        if (($header['alg'] ?? null) !== 'RS256'
            || ! is_string($header['kid'] ?? null)
            || $header['kid'] === '') {
            return $this->unauthorized('Bearer error="invalid_token"');
        }

        $issuer = config('oidc.issuer');
        $audience = config('oidc.audience');
        $allowedClients = config('oidc.allowed_clients', []);
        if (! is_string($issuer) || $issuer === ''
            || ! is_string($audience) || $audience === ''
            || ! is_array($allowedClients) || $allowedClients === []) {
            return ApiProblem::response(
                503,
                'Autentikasi internal belum dikonfigurasi',
                'Konfigurasi OIDC layanan Pesanan belum lengkap.',
                '/'.$request->path(),
            );
        }

        try {
            $keySet = $this->jwksProvider->keySetFor($header['kid']);
        } catch (JwksUnavailable) {
            return ApiProblem::response(
                503,
                'Autentikasi internal tidak tersedia',
                'Kunci verifikasi token tidak dapat diperoleh.',
                '/'.$request->path(),
            );
        }

        if (! array_key_exists($header['kid'], $keySet)) {
            return $this->unauthorized('Bearer error="invalid_token"');
        }

        try {
            $verifiedHeader = new \stdClass;
            $claims = JWT::decode($token, $keySet, $verifiedHeader);
        } catch (Throwable) {
            return $this->unauthorized('Bearer error="invalid_token"');
        }

        if (! $verifiedHeader instanceof \stdClass
            || ($verifiedHeader->alg ?? null) !== 'RS256'
            || ($verifiedHeader->kid ?? null) !== $header['kid']
            || ! property_exists($claims, 'exp')
            || (! is_int($claims->exp) && ! is_float($claims->exp))
            || ! is_finite((float) $claims->exp)
            || $claims->exp <= time()
            || (property_exists($claims, 'nbf') && (! is_int($claims->nbf) && ! is_float($claims->nbf)))
            || (property_exists($claims, 'nbf') && ! is_finite((float) $claims->nbf))
            || (property_exists($claims, 'nbf') && $claims->nbf > time())
            || ($claims->iss ?? null) !== $issuer
            || ! $this->audienceMatches($claims->aud ?? null, $audience)) {
            return $this->unauthorized('Bearer error="invalid_token"');
        }

        $authorizedParty = $claims->azp ?? null;
        if (! is_string($authorizedParty) || ! in_array($authorizedParty, $allowedClients, true)) {
            return ApiProblem::response(
                403,
                'Akses ditolak',
                'Client tidak diizinkan mengakses endpoint internal.',
                '/'.$request->path(),
                ['error' => 'client_not_allowed'],
            );
        }

        $request->attributes->set('oauth_claims', $claims);
        $request->attributes->set('jwt_azp', $authorizedParty);

        return $next($request);
    }

    /** @return array<string, mixed>|null */
    private function decodeHeader(string $token): ?array
    {
        $segments = explode('.', $token);
        if (count($segments) !== 3) {
            return null;
        }

        $encodedHeader = strtr($segments[0], '-_', '+/');
        $encodedHeader .= str_repeat('=', (4 - strlen($encodedHeader) % 4) % 4);
        $json = base64_decode($encodedHeader, true);
        if (! is_string($json)) {
            return null;
        }

        try {
            $header = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($header) ? $header : null;
    }

    private function audienceMatches(mixed $tokenAudience, string $audience): bool
    {
        if (is_string($tokenAudience)) {
            return $tokenAudience === $audience;
        }

        return is_array($tokenAudience)
            && in_array($audience, $tokenAudience, true)
            && count(array_filter($tokenAudience, 'is_string')) === count($tokenAudience);
    }

    private function unauthorized(string $challenge): JsonResponse
    {
        return ApiProblem::response(
            401,
            'Autentikasi gagal',
            'Access token tidak valid atau tidak tersedia.',
            '/api/v1/internal/pesanan/status-snapshot',
        )->header('WWW-Authenticate', $challenge);
    }
}
