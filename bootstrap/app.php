<?php

use App\Http\Middleware\CekPeran;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        // Nama pendek 'role' untuk dipakai di rute: ->middleware('role:admin')
        $middleware->alias([
            'role' => CekPeran::class,
        ]);

        // Pengguna yang sudah masuk dan membuka /login dialihkan ke beranda ('/').
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            // 403 dan 404 selalu memakai halaman Galat; 500/503 hanya di luar lingkungan lokal
            // (di lokal, halaman rinci Laravel lebih berguna saat belajar).
            $tampilkan = in_array($status, [403, 404], true)
                || (in_array($status, [500, 503], true) && ! app()->environment('local'));

            if ($tampilkan) {
                return Inertia::render('Galat', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            // Sesi habis (CSRF kedaluwarsa): kembali ke halaman sebelumnya dengan pesan.
            if ($status === 419) {
                return back()->with('galat', 'Sesi Anda sudah habis. Muat ulang halaman, lalu coba lagi.');
            }

            return $response;
        });
    })->create();
