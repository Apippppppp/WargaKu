<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Pemakaian di rute:  ->middleware(EnsureRole::class . ':KETUA_RT,KETUA_RW')
 * Memeriksa kolom pengguna.peran di sisi server. Route guard di frontend
 * hanya mengatur tampilan, bukan keamanan.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (! $user || ! in_array($user->peran, $roles, true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke fitur ini.'], 403);
        }

        return $next($request);
    }
}
