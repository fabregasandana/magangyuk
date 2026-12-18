<?php

namespace Tests\Feature;

use App\Models\DataDiri;
use App\Models\User;
use Database\Seeders\AkunSeeder;
use Database\Seeders\MasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginIdentifierTest extends TestCase
{
    use RefreshDatabase;

    public function test_peserta_login_menggunakan_nik(): void
    {
        $peserta = $this->buatPengguna(User::ROLE_PESERTA, '1273000000000001');
        $nik = $peserta->dataDiri->nik;

        $this->post(route('login'), [
            'email' => $nik,
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($peserta);
    }

    public function test_peserta_tidak_bisa_login_menggunakan_email(): void
    {
        $peserta = $this->buatPengguna(User::ROLE_PESERTA, '1273000000000001');

        $this->from(route('login'))->post(route('login'), [
            'email' => $peserta->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pembimbing_login_menggunakan_email(): void
    {
        $pembimbing = $this->buatPengguna(User::ROLE_PEMBIMBING, '1272000000000001');

        $this->post(route('login'), [
            'email' => $pembimbing->email,
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboardpembimbing');

        $this->assertAuthenticatedAs($pembimbing);
    }

    public function test_penguji_login_menggunakan_email(): void
    {
        $penguji = $this->buatPengguna(User::ROLE_PENGUJI, '1274000000000001');

        $this->post(route('login'), [
            'email' => $penguji->email,
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboardpembimbing');

        $this->assertAuthenticatedAs($penguji);
    }

    public function test_admin_login_menggunakan_email(): void
    {
        $admin = $this->buatPengguna(User::ROLE_ADMIN, '1271000000000001');

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'rahasia123',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_non_peserta_tidak_bisa_login_menggunakan_nik(): void
    {
        $pembimbing = $this->buatPengguna(User::ROLE_PEMBIMBING, '1272000000000001');

        $this->from(route('login'))->post(route('login'), [
            'email' => $pembimbing->dataDiri->nik,
            'password' => 'rahasia123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_kredensial_salah_ditolak(): void
    {
        $peserta = $this->buatPengguna(User::ROLE_PESERTA, '1273000000000001');

        $this->from(route('login'))->post(route('login'), [
            'email' => $peserta->dataDiri->nik,
            'password' => 'password-salah',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email/NIK atau password salah.']);

        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        $pembimbing = $this->buatPengguna(User::ROLE_PEMBIMBING, '1272000000000001', 'nonaktif');

        $this->from(route('login'))->post(route('login'), [
            'email' => $pembimbing->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi administrator.']);

        $this->assertGuest();
    }

    public function test_logout_menghapus_sesi_login(): void
    {
        $admin = $this->buatPengguna(User::ROLE_ADMIN, '1271000000000002');
        $this->actingAs($admin);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('activity_log', [
            'user_id' => $admin->id,
            'aksi' => 'logout',
        ]);
    }

    public function test_peserta_hasil_seeder_bisa_login_dengan_nik(): void
    {
        $this->seed(MasterSeeder::class);
        $this->seed(AkunSeeder::class);

        $alip = User::where('email', 'alip@gmail.com')->firstOrFail();
        $this->assertSame('1273010101030001', (string) $alip->dataDiri->nik);

        $this->post(route('login'), [
            'email' => '1273010101030001',
            'password' => 'alip123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($alip);
    }

    private function buatPengguna(string $role, string $nik, string $status = 'aktif'): User
    {
        $user = User::factory()->create([
            'password' => 'rahasia123',
            'role' => $role,
            'status' => $status,
        ]);

        DataDiri::create([
            'user_id' => $user->id,
            'nik' => $nik,
            'nama_lengkap' => $user->nama_lengkap,
            'tempat_lahir' => 'Medan',
            'tanggal_lahir' => '2003-03-12',
            'alamat' => 'Jl. Dr. Mansyur No. 12, Medan',
            'jenis_kelamin' => 'L',
            'email' => $user->email,
            'no_hp' => '0813000'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
        ]);

        return $user->load('dataDiri');
    }
}
