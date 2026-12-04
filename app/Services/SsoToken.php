<?php

namespace App\Services;

use App\Exceptions\SsoException;

/**
 * Membuat dan memeriksa token SSO.
 *
 * Format dasar = JWT standar (JSON Web Token) HS256:   base64url(header).base64url(payload).base64url(tanda_tangan)
 *   header  : {"alg":"HS256","typ":"JWT"}
 *   payload : {"iss":"superapp","aud":"comprof-admin","sub":"123","email":"marketing@perusahaan.co.id",
 *              "name":"Nama Marketing","role":"marketing","iat":1700000000,"exp":1700000120,"jti":"acak-unik"}
 *
 * Opsional dibungkus enkripsi AES-256-GCM:  e1.<iv>.<tag>.<ciphertext>   (semua base64url)
 */
class SsoToken
{
    public static function b64u(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function unb64u(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $out = base64_decode(strtr($data, '-_', '+/'), true);
        if ($out === false) {
            throw new SsoException('base64 tidak valid');
        }

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /*  Membuat token (dipakai perintah sso:token dan tes)                 */
    /* ------------------------------------------------------------------ */

    public function make(array $claims, ?string $secret = null): string
    {
        $secret = $secret ?? $this->secret();
        $header = self::b64u(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::b64u(json_encode($claims, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $signature = self::b64u(hash_hmac('sha256', $header.'.'.$payload, $secret, true));

        return $header.'.'.$payload.'.'.$signature;
    }

    public function encrypt(string $jwt, ?string $key = null): string
    {
        $raw = $this->encKey($key);
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($jwt, 'aes-256-gcm', $raw, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new SsoException('enkripsi gagal');
        }

        return 'e1.'.self::b64u($iv).'.'.self::b64u($tag).'.'.self::b64u($cipher);
    }

    /* ------------------------------------------------------------------ */
    /*  Memeriksa token                                                    */
    /* ------------------------------------------------------------------ */

    /** @return array klaim yang sudah tervalidasi */
    public function verify(string $token): array
    {
        $token = trim($token);
        if ($token === '' || strlen($token) > 8192) {
            throw new SsoException('token kosong atau terlalu panjang');
        }

        if (str_starts_with($token, 'e1.')) {
            $token = $this->decrypt($token);
        } elseif (config('sso.require_encryption')) {
            throw new SsoException('token wajib terenkripsi');
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new SsoException('format token salah');
        }
        [$h, $p, $s] = $parts;

        $header = json_decode(self::unb64u($h), true);
        if (! is_array($header) || ($header['alg'] ?? null) !== 'HS256') {
            throw new SsoException('algoritma tidak diizinkan'); // menolak "none" dan algoritma lain
        }

        $expected = hash_hmac('sha256', $h.'.'.$p, $this->secret(), true);
        if (! hash_equals($expected, self::unb64u($s))) {
            throw new SsoException('tanda tangan tidak cocok');
        }

        $c = json_decode(self::unb64u($p), true);
        if (! is_array($c)) {
            throw new SsoException('isi token bukan JSON');
        }

        $now = time();
        $leeway = (int) config('sso.leeway', 30);
        $maxTtl = (int) config('sso.max_ttl', 300);

        if (($c['iss'] ?? null) !== config('sso.issuer')) {
            throw new SsoException('issuer tidak cocok');
        }
        $aud = $c['aud'] ?? null;
        $audOk = is_array($aud) ? in_array(config('sso.audience'), $aud, true) : $aud === config('sso.audience');
        if (! $audOk) {
            throw new SsoException('audience tidak cocok');
        }
        if (! isset($c['iat'], $c['exp']) || ! is_int($c['iat']) || ! is_int($c['exp'])) {
            throw new SsoException('iat/exp wajib berupa angka (detik)');
        }
        if ($c['exp'] + $leeway < $now) {
            throw new SsoException('token kedaluwarsa');
        }
        if ($c['iat'] - $leeway > $now) {
            throw new SsoException('token berasal dari masa depan');
        }
        if ($c['exp'] - $c['iat'] > $maxTtl) {
            throw new SsoException('masa berlaku token terlalu panjang');
        }
        if (empty($c['jti']) || ! is_string($c['jti']) || strlen($c['jti']) > 128) {
            throw new SsoException('jti wajib ada');
        }
        if (empty($c['email']) || ! is_string($c['email']) || ! filter_var($c['email'], FILTER_VALIDATE_EMAIL)) {
            throw new SsoException('email tidak valid');
        }

        return $c;
    }

    private function decrypt(string $token): string
    {
        $parts = explode('.', $token);
        if (count($parts) !== 4) {
            throw new SsoException('format amplop terenkripsi salah');
        }
        $plain = openssl_decrypt(
            self::unb64u($parts[3]), 'aes-256-gcm', $this->encKey(), OPENSSL_RAW_DATA,
            self::unb64u($parts[1]), self::unb64u($parts[2])
        );
        if ($plain === false) {
            throw new SsoException('dekripsi gagal (kunci salah atau data diubah)');
        }

        return $plain;
    }

    private function secret(): string
    {
        $secret = (string) config('sso.secret');
        if (strlen($secret) < 32) {
            throw new SsoException('SSO_SHARED_SECRET belum diatur / kurang dari 32 karakter');
        }

        return $secret;
    }

    private function encKey(?string $override = null): string
    {
        $b64 = (string) ($override ?? config('sso.enc_key'));
        $raw = base64_decode($b64, true);
        if ($raw === false || strlen($raw) !== 32) {
            throw new SsoException('SSO_ENCRYPT_KEY harus base64 dari 32 byte');
        }

        return $raw;
    }
}
