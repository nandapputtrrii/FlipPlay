<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * OTORISASI BERBASIS ROLE. Contoh pemakaian di route: ->middleware('role:creator')
 * atau beberapa role sekaligus: ->middleware('role:creator,admin').
 * Harus dipasang SETELAH auth.jwt.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Belum login.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        if (! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Akses ditolak. Fitur ini hanya untuk role: '.implode(', ', $roles).'.',
            ], 403);
        }

        return $next($request);
    }
}
