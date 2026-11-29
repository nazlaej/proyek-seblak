<?php

namespace App\Http\Middleware;

use App\Support\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCashierRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'kasir') {
            return ApiProblem::response(
                403,
                'Akses ditolak',
                'Fitur ini hanya dapat diakses oleh kasir aktif.',
                '/'.$request->path(),
            );
        }

        return $next($request);
    }
}
