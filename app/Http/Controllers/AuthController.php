<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function tampilLogin(): Response
    {
        return Inertia::render('Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi. Ketik email akun Anda, contoh: nama@tpq.test.',
            'email.email' => 'Format email belum benar. Pastikan ada tanda @ dan nama domain, contoh: nama@tpq.test.',
            'password.required' => 'Kata sandi wajib diisi. Ketik kata sandi akun Anda.',
        ]);

        // Batasi percobaan: 5 kali per menit untuk kombinasi email + alamat IP.
        $kunci = Str::lower($data['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            // Hanya mengirim sisa detik; kalimat dan hitung mundurnya dibuat di Login.vue.
            return back()->withErrors([
                'tunggu' => (string) RateLimiter::availableIn($kunci),
            ])->onlyInput('email');
        }

        // Akun nonaktif (is_active = false) otomatis gagal masuk.
        $berhasil = Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
        ], $request->boolean('ingat'));

        if (! $berhasil) {
            RateLimiter::hit($kunci, 60);

            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak cocok. Periksa penulisannya, atau hubungi Admin jika akun Anda dinonaktifkan.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->halamanAwal());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
