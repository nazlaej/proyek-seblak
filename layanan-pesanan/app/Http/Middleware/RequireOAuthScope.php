<?php

namespace App\Http\Middleware;

use App\Support\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireOAuthScope
{
    public function handle(Request $request, Closure $next, string $requiredScope): Response
    {
        $claims = $request->attributes->get('oauth_claims');
        $scopeClaim = is_object($claims) ? ($claims->scope ?? null) : null;
        $scopes = is_string($scopeClaim)
            ? preg_split('/\s+/', trim($scopeClaim), -1, PREG_SPLIT_NO_EMPTY)
            : (is_array($scopeClaim) ? $scopeClaim : []);

        if (! in_array($requiredScope, $scopes, true)) {
            return ApiProblem::response(
                403,
                'Scope tidak mencukupi',
                'Token tidak memiliki scope yang diperlukan.',
                '/'.$request->path(),
                ['error' => 'insufficient_scope', 'scope' => $requiredScope],
            )->header('WWW-Authenticate', 'Bearer error="insufficient_scope", scope="'.$requiredScope.'"');
        }

        return $next($request);
    }
}
