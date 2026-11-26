<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Proteksi rute berdasarkan peran. Pemakaian: ->middleware('role:staff,admin').
 * Akun nonaktif langsung dikeluarkan.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi admin BeWild.']);
        }

        abort_unless(in_array($user->role, $roles, true), 403, 'Halaman ini hanya untuk '.implode(' / ', $roles).'.');

        return $next($request);
    }
}
