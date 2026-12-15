<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_menyimpan_kata_sandi_sebagai_hash(): void
    {
        config()->set('catat_bebek.admin.email', 'admin@example.com');
        config()->set('catat_bebek.admin.password', 'KataSandiKuat123!');

        app(AdminSeeder::class)->run();

        $user = User::query()->where('email', 'admin@example.com')->firstOrFail();

        expect($user->password)->not->toBe('KataSandiKuat123!')
            ->and(Hash::check('KataSandiKuat123!', $user->password))->toBeTrue()
            ->and(Hash::needsRehash($user->password))->toBeFalse()
            ->and($user->toArray())->not->toHaveKey('password');
    }

    public function test_login_berhasil_dengan_kata_sandi_benar(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_gagal_dengan_kata_sandi_salah(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_kata_sandi_dapat_diubah_dan_hash_baru_dapat_digunakan_login(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $hashLama = $user->password;

        $this->actingAs($user)
            ->post(route('keamanan.password'), [
                'current_password' => 'password',
                'password' => 'KataSandiBaru123!',
                'password_confirmation' => 'KataSandiBaru123!',
            ])
            ->assertRedirect(route('keamanan.index'))
            ->assertSessionHas('sukses');

        $user->refresh();

        expect(Hash::check('KataSandiBaru123!', $user->password))->toBeTrue()
            ->and(Hash::check('password', $user->password))->toBeFalse()
            ->and($user->password)->not->toBe($hashLama);

        $this->get(route('keamanan.index'))->assertOk();

        auth()->logout();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'KataSandiBaru123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_kata_sandi_baru_yang_lemah_ditolak(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->actingAs($user)
            ->post(route('keamanan.password'), [
                'current_password' => 'password',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors('password');

        expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
    }
}
