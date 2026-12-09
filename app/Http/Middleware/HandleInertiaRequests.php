<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** Berkas Blade utama yang dimuat pada kunjungan pertama. */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** Data yang otomatis tersedia di semua halaman Vue (usePage().props). */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'nama' => $user->nama,
                    'email' => $user->email,
                    'role' => $user->role,
                ] : null,
            ],
            'flash' => [
                'sukses' => $request->hasSession() ? $request->session()->get('sukses') : null,
                'galat' => $request->hasSession() ? $request->session()->get('galat') : null,
            ],
        ];
    }
}
