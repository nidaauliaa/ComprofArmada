<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman admin dan login selalu berbahasa Indonesia, apa pun bahasa yang dipilih pengunjung di situs publik
 * (pilihan bahasa disimpan di sesi sehingga sebelumnya pesan error admin ikut berganti bahasa/tampil mentah).
 */
class AdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(
            'admin', 'admin/*', 'dashboard', 'profile', 'profile/*',
            'login', 'logout', 'forgot-password', 'reset-password/*',
            'confirm-password', 'verify-email', 'verify-email/*', 'email/*', 'password',
        ) || $request->is(trim((string) config('sso.path', 'masuk-sso'), '/'))) {
            app()->setLocale('id');
        }

        return $next($request);
    }
}
