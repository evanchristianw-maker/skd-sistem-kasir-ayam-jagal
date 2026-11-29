<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PasswordSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function buatUserKasir(): User
    {
        return User::create([
            'username' => 'kasir_uji',
            'nama_lengkap' => 'Kasir Uji Keamanan',
            'password' => 'KasirPassword@123',
            'role' => 'kasir',
        ]);
    }

    private function buatUserAdmin(): User
    {
        return User::create([
            'username' => 'admin_uji',
            'nama_lengkap' => 'Admin Uji Keamanan',
            'password' => 'AdminPassword@123',
            'role' => 'admin',
        ]);
    }

    public function test_password_kurang_dari_8_karakter_ditolak(): void
    {
        $user = $this->buatUserKasir();

        $response = $this->actingAs($user)->put('/password', [
            'current_password' => 'KasirPassword@123',
            'password' => 'A1!a',
            'password_confirmation' => 'A1!a',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_password_tanpa_huruf_besar_ditolak(): void
    {
        $user = $this->buatUserKasir();

        $response = $this->actingAs($user)->put('/password', [
            'current_password' => 'KasirPassword@123',
            'password' => 'ayamjagal123!',
            'password_confirmation' => 'ayamjagal123!',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_password_tanpa_huruf_kecil_ditolak(): void
    {
        $user = $this->buatUserKasir();

        $response = $this->actingAs($user)->put('/password', [
            'current_password' => 'KasirPassword@123',
            'password' => 'AYAMJAGAL123!',
            'password_confirmation' => 'AYAMJAGAL123!',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_password_tanpa_angka_ditolak(): void
    {
        $user = $this->buatUserKasir();

        $response = $this->actingAs($user)->put('/password', [
            'current_password' => 'KasirPassword@123',
            'password' => 'AyamJagalSimbol!',
            'password_confirmation' => 'AyamJagalSimbol!',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_password_tanpa_simbol_ditolak(): void
    {
        $user = $this->buatUserKasir();

        $response = $this->actingAs($user)->put('/password', [
            'current_password' => 'KasirPassword@123',
            'password' => 'AyamJagal12345',
            'password_confirmation' => 'AyamJagal12345',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_password_confirmation_tidak_cocok_ditolak(): void
    {
        $user = $this->buatUserKasir();

        $response = $this->actingAs($user)->put('/password', [
            'current_password' => 'KasirPassword@123',
            'password' => 'AyamJagal@2026!',
            'password_confirmation' => 'Berbeda@2026!',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_password_valid_berhasil_diperbarui_dan_tersimpan_sebagai_hash(): void
    {
        $user = $this->buatUserKasir();
        $passwordBaru = 'AyamJagal@2026!';

        $response = $this->actingAs($user)->put('/password', [
            'current_password' => 'KasirPassword@123',
            'password' => $passwordBaru,
            'password_confirmation' => $passwordBaru,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $userSegar = $user->refresh();

        // Memastikan password tidak disimpan sebagai plaintext
        $this->assertNotEquals($passwordBaru, $userSegar->password);

        // Memastikan format hash Bcrypt valid (panjang 60 karakter, prefix $2y$)
        $this->assertSame(60, strlen($userSegar->password));
        $this->assertStringStartsWith('$2y$', $userSegar->password);

        // Memastikan password dapat diverifikasi menggunakan Hash::check()
        $this->assertTrue(Hash::check($passwordBaru, $userSegar->password));
        $this->assertFalse(Hash::check('PasswordSalah@123', $userSegar->password));
    }

    public function test_password_tidak_muncul_dalam_serialisasi_model_user(): void
    {
        $user = $this->buatUserKasir();

        // Model toArray tidak boleh mengekspos atribut password
        $arrayData = $user->toArray();
        $this->assertArrayNotHasKey('password', $arrayData);
        $this->assertArrayNotHasKey('remember_token', $arrayData);

        // Model toJson tidak boleh mengandung kunci "password"
        $jsonData = $user->toJson();
        $this->assertStringNotContainsString('"password"', $jsonData);
    }

    public function test_password_tidak_muncul_dalam_payload_inertia(): void
    {
        $admin = $this->buatUserAdmin();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page->has('auth.user.username')
            ->where('auth.user.username', 'admin_uji')
            ->missing('auth.user.password')
            ->missing('auth.user.remember_token')
        );
    }

    public function test_seeder_menyimpan_password_sebagai_hash_valid(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $kasir = User::where('username', 'kasir')->firstOrFail();

        // Pastikan tidak tersimpan sebagai plaintext
        $this->assertNotEquals('Admin12345!', $admin->password);
        $this->assertNotEquals('Kasir12345!', $kasir->password);

        // Pastikan format hash valid
        $this->assertSame(60, strlen($admin->password));
        $this->assertSame(60, strlen($kasir->password));
        $this->assertStringStartsWith('$2y$', $admin->password);
        $this->assertStringStartsWith('$2y$', $kasir->password);

        // Pastikan verifikasi hash berhasil
        $this->assertTrue(Hash::check('Admin12345!', $admin->password));
        $this->assertTrue(Hash::check('Kasir12345!', $kasir->password));
    }
}
