<?php

namespace App\Console\Commands;

use App\Exceptions\SsoException;
use App\Services\SsoToken as Token;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * php artisan sso:token marketing@perusahaan.co.id --name="Nama" --role=marketing [--encrypt] [--ttl=120]
 * Membuat token SSO + link uji coba (meniru apa yang akan dibuat superapp).
 */
class SsoToken extends Command
{
    protected $signature = 'sso:token {email : Email akun admin}
        {--name= : Nama (untuk akun baru bila SSO_AUTO_CREATE=true)}
        {--role= : Klaim role (bila SSO_ALLOWED_ROLES dipakai)}
        {--ttl=120 : Masa berlaku (detik)}
        {--encrypt : Bungkus dengan enkripsi AES-256-GCM (butuh SSO_ENCRYPT_KEY)}';

    protected $description = 'Buat token SSO dan link uji coba';

    public function handle(Token $sso): int
    {
        $ttl = max(10, min((int) $this->option('ttl'), (int) config('sso.max_ttl', 300)));
        $now = time();
        $claims = array_filter([
            'iss' => config('sso.issuer'),
            'aud' => config('sso.audience'),
            'sub' => $this->argument('email'),
            'email' => $this->argument('email'),
            'name' => $this->option('name'),
            'role' => $this->option('role'),
            'iat' => $now,
            'exp' => $now + $ttl,
            'jti' => (string) Str::uuid(),
        ], fn ($v) => $v !== null && $v !== '');

        try {
            $token = $sso->make($claims);
            if ($this->option('encrypt')) {
                $token = $sso->encrypt($token);
            }
        } catch (SsoException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $url = rtrim((string) config('app.url'), '/').'/'.trim((string) config('sso.path'), '/').'?token='.$token;
        $this->info("Token berlaku {$ttl} detik dan hanya bisa dipakai sekali.");
        $this->line($url);

        return self::SUCCESS;
    }
}
