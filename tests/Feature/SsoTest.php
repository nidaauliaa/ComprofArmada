<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SsoToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SsoTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'rahasia-uji-coba-sso-minimal-32-karakter!!';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'sso.enabled' => true, 'sso.secret' => self::SECRET,
            'sso.issuer' => 'superapp', 'sso.audience' => 'comprof-admin',
            'sso.max_ttl' => 300, 'sso.enc_key' => null, 'sso.require_encryption' => false,
            'sso.allowed_domains' => [], 'sso.allowed_roles' => [], 'sso.auto_create' => false,
        ]);
    }

    /** Alamat SSO dibaca dari config saat rute dimuat (SSO_PATH), jadi tes memakai nilai yang sama. */
    private function ssoUrl(): string
    {
        return '/'.trim((string) config('sso.path'), '/');
    }

    private function claims(array $over = []): array
    {
        $now = time();

        return array_merge([
            'iss' => 'superapp', 'aud' => 'comprof-admin', 'sub' => '1', 'email' => 'marketing@perusahaan.co.id',
            'name' => 'Marketing', 'iat' => $now, 'exp' => $now + 120, 'jti' => bin2hex(random_bytes(8)),
        ], $over);
    }

    private function token(array $over = []): string
    {
        return app(SsoToken::class)->make($this->claims($over));
    }

    public function test_token_valid_masuk_ke_dashboard(): void
    {
        $user = User::factory()->create(['email' => 'marketing@perusahaan.co.id']);

        $this->get($this->ssoUrl().'?token='.$this->token())->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_biasa_tetap_tersedia(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_token_hanya_sekali_pakai(): void
    {
        User::factory()->create(['email' => 'marketing@perusahaan.co.id']);
        $t = $this->token();

        $this->get($this->ssoUrl().'?token='.$t)->assertRedirect('/dashboard');
        auth()->logout();
        $this->get($this->ssoUrl().'?token='.$t)->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_tanda_tangan_salah_ditolak(): void
    {
        User::factory()->create(['email' => 'marketing@perusahaan.co.id']);
        $bad = app(SsoToken::class)->make($this->claims(), 'rahasia-lain-yang-juga-panjang-sekali-32+');

        $this->get($this->ssoUrl().'?token='.$bad)->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_token_kedaluwarsa_audience_dan_issuer_salah_ditolak(): void
    {
        User::factory()->create(['email' => 'marketing@perusahaan.co.id']);
        $now = time();

        foreach ([
            ['iat' => $now - 1000, 'exp' => $now - 900],
            ['aud' => 'sistem-lain'],
            ['iss' => 'penipu'],
            ['exp' => $now + 5000],          // masa berlaku terlalu panjang
        ] as $over) {
            $this->get($this->ssoUrl().'?token='.$this->token($over))->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_algoritma_none_ditolak(): void
    {
        User::factory()->create(['email' => 'marketing@perusahaan.co.id']);
        $h = SsoToken::b64u(json_encode(['alg' => 'none', 'typ' => 'JWT']));
        $p = SsoToken::b64u(json_encode($this->claims()));

        $this->get($this->ssoUrl().'?token='.$h.'.'.$p.'.')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_akun_belum_terdaftar_ditolak_kecuali_auto_create(): void
    {
        $this->get($this->ssoUrl().'?token='.$this->token())->assertRedirect('/login');
        $this->assertGuest();

        config(['sso.auto_create' => true]);
        $this->get($this->ssoUrl().'?token='.$this->token())->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', ['email' => 'marketing@perusahaan.co.id']);
        $this->assertAuthenticated();
    }

    public function test_batas_domain_dan_peran(): void
    {
        User::factory()->create(['email' => 'marketing@perusahaan.co.id']);

        config(['sso.allowed_domains' => ['lain.co.id']]);
        $this->get($this->ssoUrl().'?token='.$this->token())->assertRedirect('/login');
        $this->assertGuest();

        config(['sso.allowed_domains' => ['perusahaan.co.id'], 'sso.allowed_roles' => ['marketing']]);
        $this->get($this->ssoUrl().'?token='.$this->token(['role' => 'guest']))->assertRedirect('/login');
        $this->assertGuest();
        $this->get($this->ssoUrl().'?token='.$this->token(['role' => 'Marketing']))->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_token_terenkripsi(): void
    {
        $key = base64_encode(random_bytes(32));
        config(['sso.enc_key' => $key, 'sso.require_encryption' => true]);
        User::factory()->create(['email' => 'marketing@perusahaan.co.id']);

        // tanpa enkripsi ditolak
        $this->get($this->ssoUrl().'?token='.$this->token())->assertRedirect('/login');
        $this->assertGuest();

        $enc = app(SsoToken::class)->encrypt($this->token());
        $this->get($this->ssoUrl().'?token='.$enc)->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_nonaktif_menghasilkan_404(): void
    {
        config(['sso.enabled' => false]);

        $this->get($this->ssoUrl().'?token=x')->assertNotFound();
    }

    public function test_post_dari_superapp_tanpa_csrf(): void
    {
        User::factory()->create(['email' => 'marketing@perusahaan.co.id']);

        $this->post($this->ssoUrl(), ['token' => $this->token()])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_admin_disembunyikan_untuk_tamu_bila_diaktifkan(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        config(['sso.hide_admin' => true]);
        $this->get('/dashboard')->assertNotFound();
        $this->get('/login')->assertOk();
    }

    public function test_halaman_admin_tidak_disimpan_cache_browser(): void
    {
        $user = User::factory()->create();

        $r = $this->actingAs($user)->get('/dashboard');
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
    }

    public function test_login_dibatasi_per_email_walau_ip_berganti(): void
    {
        User::factory()->create(['email' => 'target@perusahaan.co.id']);

        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.($i + 1)])
                ->post('/login', ['email' => 'target@perusahaan.co.id', 'password' => 'salah']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.9.9'])
            ->post('/login', ['email' => 'target@perusahaan.co.id', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
    }
}
