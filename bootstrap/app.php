<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // bahasa tampilan (ID/EN/中文) untuk situs publik; admin & login selalu Indonesia; halaman admin tidak di-cache browser
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\AdminLocale::class,
            \App\Http\Middleware\NoStoreForAuth::class,
        ]);

        // API Management (routes/api.php)
        $middleware->alias(['content.api' => \App\Http\Middleware\ContentApiAccess::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Opsional (AUTH_HIDE_ADMIN=true): pengunjung yang belum login dan membuka alamat admin mendapat 404,
        // bukan diarahkan ke /login, sehingga keberadaan panel admin tidak terlihat. /login tetap bisa dibuka langsung.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (config('sso.hide_admin') && ! $request->expectsJson()
                && $request->is('admin', 'admin/*', 'dashboard', 'profile', 'profile/*')) {
                return response()->view('errors.404', [], 404);
            }

            return null;
        });
    })->create();
