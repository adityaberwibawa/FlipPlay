<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Membatasi route hanya untuk role tertentu.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException('Autentikasi diperlukan untuk mengakses fitur ini.');
        }

        if (! $user->hasRole(...$roles)) {
            abort(403, 'Akses ditolak. Fitur ini hanya tersedia untuk role: '.implode(', ', $roles).'.');
        }

        return $next($request);
    }
}
