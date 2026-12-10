<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekPeran
{
    /**
     * Pemakaian di rute: ->middleware('role:admin') atau ->middleware('role:admin,kepala').
     * Pengguna yang perannya tidak termasuk daftar mendapat HTTP 403.
     * Akun yang dinonaktifkan saat masih masuk langsung dikeluarkan pada permintaan berikutnya.
     */
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('galat', 'Akun Anda dinonaktifkan, jadi Anda dikeluarkan. Hubungi Admin jika ini keliru.');
        }

        if (! $user || ! in_array($user->role, $peran, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
