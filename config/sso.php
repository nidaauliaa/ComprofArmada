<?php

/**
 * SSO dengan token (superapp -> dashboard admin New Armada).
 *
 * Dashboard admin TETAP satu aplikasi Laravel dengan web company profile. Marketing bisa masuk dengan dua cara:
 *   1. Biasa : buka /login lalu isi email + kata sandi.
 *   2. SSO   : klik menu di superapp -> superapp membuat token bertanda tangan (JWT HS256, JSON standar)
 *              -> browser dibawa ke  https://situs/<SSO_PATH>?token=...  -> langsung masuk ke dashboard.
 *
 * Alamat SSO (SSO_PATH) sengaja tidak /sso agar tidak mudah ditebak. Token berlaku singkat dan hanya sekali pakai.
 * Opsional: token dibungkus enkripsi AES-256-GCM (SSO_ENCRYPT_KEY) sehingga isinya (email dll) tidak terbaca di URL/log.
 * Rahasia bersama (SSO_SHARED_SECRET) TIDAK boleh dibagikan lewat chat/email/Git.
 */
return [

    'enabled' => (bool) env('SSO_ENABLED', false),

    // Alamat masuk SSO (tanpa garis miring di awal). Ganti dengan teks acak yang sulit ditebak.
    'path' => env('SSO_PATH', 'masuk-sso'),

    // Rahasia bersama untuk tanda tangan HS256. Minimal 32 karakter. Buat dengan: php artisan sso:keys
    'secret' => env('SSO_SHARED_SECRET'),

    // (Opsional) kunci enkripsi AES-256-GCM, format base64 dari 32 byte. Kosong = token hanya ditandatangani.
    'enc_key' => env('SSO_ENCRYPT_KEY'),
    // true = tolak token yang tidak terenkripsi
    'require_encryption' => (bool) env('SSO_REQUIRE_ENCRYPTION', false),

    // Isi klaim yang harus cocok
    'issuer' => env('SSO_ISSUER', 'superapp'),
    'audience' => env('SSO_AUDIENCE', 'comprof-admin'),

    // Masa berlaku token maksimal (detik) dan toleransi selisih jam server (detik)
    'max_ttl' => (int) env('SSO_MAX_TTL', 300),
    'leeway' => (int) env('SSO_LEEWAY', 30),

    // false = hanya akun yang sudah ada di tabel users yang boleh masuk lewat SSO
    // true  = akun dibuat otomatis (kata sandi acak) saat pertama kali masuk
    'auto_create' => (bool) env('SSO_AUTO_CREATE', false),

    // Batasi domain email dan/atau peran (klaim "role"), pisahkan dengan koma. Kosong = tidak dibatasi.
    'allowed_domains' => array_values(array_filter(array_map('trim', explode(',', strtolower((string) env('SSO_ALLOWED_DOMAINS', '')))))),
    'allowed_roles' => array_values(array_filter(array_map('trim', explode(',', strtolower((string) env('SSO_ALLOWED_ROLES', '')))))),

    // Tujuan setelah berhasil masuk, dan (opsional) alamat superapp tujuan setelah Keluar
    'redirect' => env('SSO_REDIRECT', '/dashboard'),
    'logout_redirect' => env('SSO_LOGOUT_REDIRECT'),

    // true = pengunjung yang belum login dan membuka /admin, /dashboard, /profile mendapat 404 (bukan diarahkan ke /login).
    // /login dan alamat SSO tetap bisa dibuka langsung.
    'hide_admin' => (bool) env('AUTH_HIDE_ADMIN', true),
];
