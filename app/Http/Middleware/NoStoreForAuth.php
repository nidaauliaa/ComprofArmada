<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman admin/login tidak boleh disimpan di cache browser.
 * Tanpa ini, setelah Keluar lalu menekan tombol Back, halaman admin lama masih tampil dari cache.
 */
class NoStoreForAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $sensitive = Auth::check()
            || $request->is('admin', 'admin/*', 'dashboard', 'profile', 'profile/*', 'login', 'forgot-password', 'reset-password/*');

        if ($sensitive && ! $request->is('api/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
