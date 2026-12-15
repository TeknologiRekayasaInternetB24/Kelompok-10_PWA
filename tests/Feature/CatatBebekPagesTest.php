<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatBebekPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_dashboard_pages(): void
    {
        $paths = [
            '/dashboard',
            '/order',
            '/nota',
            '/nota/review',
            '/stok',
            '/menu',
            '/laporan',
            '/prediksi',
            '/pengaturan',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_login_page_renders_and_authenticates_user(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Dashboard');

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'admin@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_access_all_dashboard_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rekomendasi masak besok')
            ->assertSee('Order Terbaru')
            ->assertSee('Pre-order Mendatang');

        $this->actingAs($user)->get('/order')
            ->assertOk()
            ->assertSee('Tambah Order');

        $this->actingAs($user)->get('/nota')
            ->assertOk()
            ->assertSee('Upload Nota (OCR)');

        $this->actingAs($user)->get('/nota/review')
            ->assertOk()
            ->assertSee('Simpan jadi order');

        $this->actingAs($user)->get('/stok')
            ->assertOk()
            ->assertSee('Stok Harian')
            ->assertSee('Peringatan Stok Menipis');

        $this->actingAs($user)->get('/menu')
            ->assertOk()
            ->assertSee('Menu Landing Page')
            ->assertSee('Tambah Menu');

        $this->actingAs($user)->get('/laporan')
            ->assertOk()
            ->assertSee('Laporan Harian')
            ->assertSee('Ekspor CSV');

        $this->actingAs($user)->get('/prediksi')
            ->assertOk()
            ->assertSee('Faktor Penyebab')
            ->assertSee('Grafik Prediksi vs Aktual');

        $this->actingAs($user)->get('/pengaturan')
            ->assertOk()
            ->assertSee('Profil Usaha')
            ->assertSee('Hari Libur');
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
