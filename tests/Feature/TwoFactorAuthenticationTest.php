<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Security\TotpService;
use App\Services\Security\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_mengikuti_vektor_uji_rfc_6238(): void
    {
        $totp = app(TotpService::class);
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        expect($totp->code($secret, 59))->toBe('287082')
            ->and($totp->verify($secret, '287082', 0, 59))->toBeTrue()
            ->and($totp->verify($secret, '287082', 1, 89))->toBeTrue()
            ->and($totp->verify($secret, '287082', 1, 119))->toBeFalse();
    }

    public function test_admin_dapat_mengaktifkan_2fa_dan_mendapat_kode_pemulihan(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->actingAs($user)
            ->post(route('keamanan.2fa.enable'))
            ->assertRedirect(route('keamanan.index'));

        $user->refresh();

        expect($user->hasTwoFactorEnabled())->toBeFalse()
            ->and($user->two_factor_secret)->not->toBeEmpty();

        $code = app(TotpService::class)->code((string) $user->two_factor_secret);

        $this->actingAs($user)
            ->post(route('keamanan.2fa.confirm'), ['code' => $code])
            ->assertRedirect(route('keamanan.index'))
            ->assertSessionHas('kode_pemulihan');

        $user->refresh();

        expect($user->hasTwoFactorEnabled())->toBeTrue()
            ->and($user->recoveryCodes())->toHaveCount(8);
    }

    public function test_secret_dan_kode_pemulihan_tersimpan_terenkripsi(): void
    {
        $user = $this->buatUserDengan2fa();

        $rawSecret = DB::table('users')->where('id', $user->getKey())->value('two_factor_secret');
        $rawCodes = DB::table('users')->where('id', $user->getKey())->value('two_factor_recovery_codes');

        expect($rawSecret)->not->toBe($user->two_factor_secret)
            ->and($rawCodes)->not->toContain($user->recoveryCodes()[0])
            ->and($user->toArray())->not->toHaveKeys(['two_factor_secret', 'two_factor_recovery_codes']);
    }

    public function test_login_meminta_kode_2fa_setelah_kata_sandi_benar(): void
    {
        $user = $this->buatUserDengan2fa();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();

        $this->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertSee('Verifikasi Dua Faktor');
    }

    public function test_kode_2fa_yang_benar_menyelesaikan_login(): void
    {
        $user = $this->buatUserDengan2fa();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $code = app(TotpService::class)->code((string) $user->refresh()->two_factor_secret);

        $this->post(route('two-factor.challenge.store'), ['code' => $code])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_kode_2fa_yang_salah_tidak_meloloskan_login(): void
    {
        $user = $this->buatUserDengan2fa();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.challenge.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_kode_pemulihan_dapat_dipakai_satu_kali(): void
    {
        $user = $this->buatUserDengan2fa();
        $kodePemulihan = $user->recoveryCodes()[0];

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.challenge.store'), ['code' => $kodePemulihan])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        expect($user->refresh()->recoveryCodes())->toHaveCount(7);
    }

    public function test_2fa_dapat_dinonaktifkan_dengan_konfirmasi_kata_sandi(): void
    {
        $user = $this->buatUserDengan2fa();

        $this->actingAs($user)
            ->post(route('keamanan.2fa.disable'), ['password' => 'password'])
            ->assertRedirect(route('keamanan.index'))
            ->assertSessionHas('sukses');

        expect($user->refresh()->hasTwoFactorEnabled())->toBeFalse()
            ->and($user->two_factor_secret)->toBeNull()
            ->and($user->recoveryCodes())->toBe([]);
    }

    public function test_2fa_tidak_dapat_dinonaktifkan_dengan_kata_sandi_salah(): void
    {
        $user = $this->buatUserDengan2fa();

        $this->actingAs($user)
            ->post(route('keamanan.2fa.disable'), ['password' => 'kata-sandi-salah'])
            ->assertSessionHasErrors('password');

        expect($user->refresh()->hasTwoFactorEnabled())->toBeTrue();
    }

    public function test_halaman_keamanan_menampilkan_status_2fa(): void
    {
        $user = $this->buatUserDengan2fa();

        $this->actingAs($user)
            ->get(route('keamanan.index'))
            ->assertOk()
            ->assertSee('Autentikasi Dua Faktor')
            ->assertSee('2FA aktif')
            ->assertSee($user->email);
    }

    private function buatUserDengan2fa(): User
    {
        $user = User::factory()->create(['password' => 'password']);
        $service = app(TwoFactorService::class);
        $secret = $service->mulai($user);
        $code = app(TotpService::class)->code($secret);
        $service->konfirmasi($user, $code);

        return $user->refresh();
    }
}
