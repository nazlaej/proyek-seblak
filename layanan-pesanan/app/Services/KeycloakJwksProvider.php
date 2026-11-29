<?php

namespace App\Services;

use App\Exceptions\JwksUnavailable;
use Firebase\JWT\JWK;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class KeycloakJwksProvider
{
    /** @return array<string, Key> */
    public function keySetFor(string $kid): array
    {
        $url = config('oidc.jwks_url');
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new JwksUnavailable('JWKS URL is not configured.');
        }

        $cacheKey = 'oidc:jwks:'.hash('sha256', $url);
        $jwks = Cache::get($cacheKey);

        if (! is_array($jwks)) {
            $jwks = $this->fetch($url);
            Cache::put($cacheKey, $jwks, max(1, (int) config('oidc.jwks_cache_seconds', 300)));

            return $this->parseSigningKeys($jwks);
        }

        $keySet = $this->parseSigningKeys($jwks);
        if (array_key_exists($kid, $keySet)) {
            return $keySet;
        }

        if (! Cache::add($cacheKey.':rotation-refresh', true, 5)) {
            return $keySet;
        }

        $jwks = $this->fetch($url);
        Cache::put($cacheKey, $jwks, max(1, (int) config('oidc.jwks_cache_seconds', 300)));

        return $this->parseSigningKeys($jwks);
    }

    /** @return array<string, Key> */
    private function parseSigningKeys(array $jwks): array
    {
        if (! is_array($jwks['keys'] ?? null)) {
            throw new JwksUnavailable('JWKS response has an invalid shape.');
        }

        $signingKeys = [];
        $seenKids = [];

        foreach ($jwks['keys'] as $key) {
            if (! is_array($key)
                || ($key['kty'] ?? null) !== 'RSA'
                || ! is_string($key['kid'] ?? null)
                || $key['kid'] === ''
                || (isset($key['use']) && $key['use'] !== 'sig')
                || (isset($key['alg']) && $key['alg'] !== 'RS256')) {
                continue;
            }

            if (isset($seenKids[$key['kid']])) {
                throw new JwksUnavailable('JWKS contains duplicate key identifiers.');
            }

            $seenKids[$key['kid']] = true;
            $key['alg'] = 'RS256';
            $signingKeys[] = $key;
        }

        if ($signingKeys === []) {
            return [];
        }

        try {
            return JWK::parseKeySet(['keys' => $signingKeys], 'RS256');
        } catch (Throwable $exception) {
            throw new JwksUnavailable('JWKS signing keys could not be parsed.', previous: $exception);
        }
    }

    private function fetch(string $url): array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(max(1, (int) config('oidc.jwks_timeout', 3)))
                ->withOptions(['allow_redirects' => false])
                ->get($url);

            $jwks = $response->successful() ? $response->json() : null;
            if (! is_array($jwks) || ! is_array($jwks['keys'] ?? null)) {
                throw new JwksUnavailable('JWKS endpoint returned an invalid response.');
            }

            return $jwks;
        } catch (JwksUnavailable $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new JwksUnavailable('JWKS endpoint could not be reached.', previous: $exception);
        }
    }
}
