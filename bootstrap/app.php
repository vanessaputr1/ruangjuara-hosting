<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Pengecualian CSRF untuk Webhook Midtrans)
        $middleware->validateCsrfTokens(except: [
            'midtrans/webhook',
        ]);

        // Pengalihan ketika pengguna belum login mencoba mengakses rute terproteksi
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            if ($request->is('penyelenggara') || $request->is('penyelenggara/*')) {
                return route('organizer.login');
            }

            return route('visitor.login');
        });


        // Pengalihan ketika pengguna yang sudah login mencoba mengakses halaman login/register
        $middleware->redirectUsersTo(function (Request $request) {
            if (Auth::guard('admin')->check()) {
                return route('admin.dashboard');
            }

            if (Auth::guard('organizer')->check()) {
                return route('organizer.dashboard');
            }

            return route('home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();