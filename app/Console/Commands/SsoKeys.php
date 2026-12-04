<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** php artisan sso:keys — membuat nilai acak untuk .env (rahasia bersama, kunci enkripsi, alamat SSO). */
class SsoKeys extends Command
{
    protected $signature = 'sso:keys';

    protected $description = 'Buat SSO_SHARED_SECRET, SSO_ENCRYPT_KEY, dan SSO_PATH acak untuk .env';

    public function handle(): int
    {
        $this->line('Salin ke .env di server (JANGAN dibagikan lewat chat/email/Git):');
        $this->newLine();
        $this->line('SSO_ENABLED=true');
        $this->line('SSO_PATH=masuk-'.Str::lower(Str::random(14)));
        $this->line('SSO_SHARED_SECRET='.bin2hex(random_bytes(32)));
        $this->line('SSO_ENCRYPT_KEY='.base64_encode(random_bytes(32)));
        $this->newLine();
        $this->comment('Berikan SSO_SHARED_SECRET (dan SSO_ENCRYPT_KEY bila dipakai) ke tim superapp lewat jalur aman.');

        return self::SUCCESS;
    }
}
