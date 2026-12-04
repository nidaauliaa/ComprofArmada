<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\SsoException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SsoToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Masuk ke dashboard admin lewat token dari superapp. Alamat: /{SSO_PATH}?token=...  (GET atau POST).
 * /login biasa tetap berfungsi. Lihat docs/API-MANAGEMENT-SSO.md.
 */
class SsoController extends Controller
{
    public function login(Request $request, SsoToken $sso): RedirectResponse
    {
        abort_unless(config('sso.enabled'), 404);

        $token = (string) ($request->input('token') ?? '');

        try {
            $claims = $sso->verify($token);

            // Sekali pakai: token yang sama tidak bisa dipakai ulang (mencegah replay dari log/riwayat browser)
            $ttl = max(60, (int) config('sso.max_ttl', 300) + (int) config('sso.leeway', 30) + 60);
            if (! Cache::add('sso.jti.'.hash('sha256', $claims['jti']), 1, $ttl)) {
                throw new SsoException('token sudah pernah dipakai');
            }

            $email = strtolower(trim($claims['email']));
            $this->assertAllowed($email, $claims);
            $user = $this->resolveUser($email, $claims);
        } catch (SsoException $e) {
            Log::warning('SSO ditolak: '.$e->getMessage(), ['ip' => $request->ip()]);

            return $this->fail();
        }

        Auth::login($user);
        $request->session()->regenerate();
        if (method_exists($user, 'hasVerifiedEmail') && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified(); // email sudah dijamin oleh superapp
        }

        Log::info('SSO berhasil', ['email' => $email, 'ip' => $request->ip(), 'jti' => $claims['jti']]);

        return redirect($this->safeRedirect())->withHeaders(['Referrer-Policy' => 'no-referrer']);
    }

    private function assertAllowed(string $email, array $claims): void
    {
        $domains = config('sso.allowed_domains', []);
        if ($domains && ! in_array(substr(strrchr($email, '@') ?: '', 1), $domains, true)) {
            throw new SsoException('domain email tidak diizinkan: '.$email);
        }

        $roles = config('sso.allowed_roles', []);
        if ($roles && ! in_array(strtolower((string) ($claims['role'] ?? '')), $roles, true)) {
            throw new SsoException('peran tidak diizinkan: '.($claims['role'] ?? '(kosong)'));
        }
    }

    private function resolveUser(string $email, array $claims): User
    {
        $user = User::query()->where('email', $email)->first();
        if ($user) {
            return $user;
        }

        if (! config('sso.auto_create')) {
            throw new SsoException('akun belum terdaftar: '.$email);
        }

        $name = trim((string) ($claims['name'] ?? '')) ?: Str::before($email, '@');
        $user = new User();
        $user->name = mb_substr($name, 0, 120);
        $user->email = $email;
        $user->password = Hash::make(Str::random(48)); // tidak dipakai; masuk hanya lewat SSO atau "lupa kata sandi"
        $user->save();

        return $user;
    }

    /** Hanya ke alamat internal (diawali satu "/"), bukan ke situs lain. */
    private function safeRedirect(): string
    {
        $to = (string) config('sso.redirect', '/dashboard');

        return (str_starts_with($to, '/') && ! str_starts_with($to, '//')) ? $to : '/dashboard';
    }

    private function fail(): RedirectResponse
    {
        return redirect()->route('login')->withErrors([
            'email' => 'Tautan masuk dari superapp tidak valid atau sudah kedaluwarsa. Buka kembali dari superapp, atau masuk dengan email dan kata sandi.',
        ]);
    }
}
