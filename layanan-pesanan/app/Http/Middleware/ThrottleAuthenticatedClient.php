<?php

namespace App\Http\Middleware;

use App\Support\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleAuthenticatedClient
{
    private const MAX_ATTEMPTS = 60;

    private const DECAY_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $authorizedParty = $request->attributes->get('jwt_azp');
        if (! is_string($authorizedParty) || $authorizedParty === '') {
            return ApiProblem::response(
                401,
                'Autentikasi gagal',
                'Identitas client tidak tersedia.',
                '/'.$request->path(),
            )->header('WWW-Authenticate', 'Bearer error="invalid_token"');
        }

        $key = 'internal-pesanan-status:'.hash('sha256', $authorizedParty);
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return ApiProblem::response(
                429,
                'Terlalu banyak permintaan',
                'Batas permintaan client telah tercapai.',
                '/'.$request->path(),
            )->header('Retry-After', (string) max(1, RateLimiter::availableIn($key)));
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        return $next($request);
    }
}
