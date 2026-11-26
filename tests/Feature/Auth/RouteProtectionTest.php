<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class RouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'username' => 'admin_test',
            'nama_lengkap' => 'Admin Pengujian',
            'password' => 'AdminPassword@123',
            'role' => 'admin',
        ]);
    }

    private function buatKasir(): User
    {
        return User::create([
            'username' => 'kasir_test',
            'nama_lengkap' => 'Kasir Pengujian',
            'password' => 'KasirPassword@123',
            'role' => 'kasir',
        ]);
    }

    public function test_pengguna_belum_login_mengakses_dashboard_dialihkan_ke_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_pengguna_belum_login_mengakses_cashier_transaksi_dialihkan_ke_login(): void
    {
        $response = $this->get('/cashier/transaksi');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_admin_dapat_mengakses_dashboard_secara_langsung(): void
    {
        $admin = $this->buatAdmin();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Dashboard/Index')
        );
    }

    public function test_kasir_dapat_mengakses_cashier_transaksi_secara_langsung(): void
    {
        $kasir = $this->buatKasir();

        $response = $this->actingAs($kasir)->get('/cashier/transaksi');

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page->component('Cashier/Transactions/Index')
        );
    }

    public function test_kasir_mengakses_dashboard_dialihkan_ke_cashier_transaksi(): void
    {
        $kasir = $this->buatKasir();

        $response = $this->actingAs($kasir)->get('/dashboard');

        $response->assertStatus(302);
        $response->assertRedirect(route('cashier.transactions.index'));
    }

    public function test_admin_mengakses_cashier_transaksi_ditolak_dengan_status_403(): void
    {
        $admin = $this->buatAdmin();

        $response = $this->actingAs($admin)->get('/cashier/transaksi');

        $response->assertStatus(403);
    }

    public function test_setelah_logout_pengguna_tidak_dapat_mengakses_dashboard(): void
    {
        $admin = $this->buatAdmin();

        // Login dan eksekusi logout melalui endpoint resmi POST /logout
        $logoutResponse = $this->actingAs($admin)->post('/logout');

        $this->assertGuest();
        $logoutResponse->assertRedirect('/');

        // Mencoba mengakses kembali dashboard setelah logout
        $dashboardResponse = $this->get('/dashboard');

        $dashboardResponse->assertStatus(302);
        $dashboardResponse->assertRedirect('/login');
    }

    public function test_setelah_logout_pengguna_tidak_dapat_mengakses_cashier_transaksi(): void
    {
        $kasir = $this->buatKasir();

        // Login dan eksekusi logout melalui endpoint resmi POST /logout
        $logoutResponse = $this->actingAs($kasir)->post('/logout');

        $this->assertGuest();
        $logoutResponse->assertRedirect('/');

        // Mencoba mengakses kembali cashier/transaksi setelah logout
        $cashierResponse = $this->get('/cashier/transaksi');

        $cashierResponse->assertStatus(302);
        $cashierResponse->assertRedirect('/login');
    }

    public function test_pengguna_belum_login_dapat_mengakses_halaman_login(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page->component('Auth/Login')
        );
    }
}
