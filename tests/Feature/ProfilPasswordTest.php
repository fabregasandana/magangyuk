<?php

namespace Tests\Feature;

use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Ganti password (admin/pembimbing/peserta) dan pembaruan profil pembimbing,
 * termasuk normalisasi/keunikan nomor HP dan pembuatan DataDiri baru.
 */
class ProfilPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_semua_role_bisa_mengganti_password(): void
    {
        $kasus = [
            [User::ROLE_ADMIN, 'admin.profil.password', 'admin.profil'],
            [User::ROLE_PEMBIMBING, 'pembimbing.password.update', 'pembimbing.profile'],
            [User::ROLE_PESERTA, 'peserta.password.update', 'peserta.profil'],
        ];

        foreach ($kasus as [$role, $route, $halaman]) {
            $user = User::factory()->create([
                'role' => $role,
                'status' => 'aktif',
            ]);

            $this->actingAs($user);

            $this->from(route($halaman))
                ->post(route($route), [
                    'password_lama' => 'password',
                    'password_baru' => 'baru12345',
                    'password_baru_confirmation' => 'baru12345',
                ])
                ->assertRedirect(route($halaman))
                ->assertSessionHasNoErrors()
                ->assertSessionHas('success');

            $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
            auth()->logout();
        }
    }

    public function test_password_lama_salah_ditolak(): void
    {
        $peserta = User::factory()->create([
            'role' => User::ROLE_PESERTA,
            'status' => 'aktif',
        ]);
        $this->actingAs($peserta);

        $this->from(route('peserta.profil'))
            ->post(route('peserta.password.update'), [
                'password_lama' => 'salah-sekali',
                'password_baru' => 'baru12345',
                'password_baru_confirmation' => 'baru12345',
            ])
            ->assertRedirect(route('peserta.profil'))
            ->assertSessionHasErrors('password_lama');

        $this->assertTrue(Hash::check('password', $peserta->fresh()->password));
    }

    public function test_konfirmasi_password_tidak_cocok_ditolak(): void
    {
        $peserta = User::factory()->create([
            'role' => User::ROLE_PESERTA,
            'status' => 'aktif',
        ]);
        $this->actingAs($peserta);

        $this->from(route('peserta.profil'))
            ->post(route('peserta.password.update'), [
                'password_lama' => 'password',
                'password_baru' => 'baru12345',
                'password_baru_confirmation' => 'beda12345',
            ])
            ->assertRedirect(route('peserta.profil'))
            ->assertSessionHasErrors('password_baru');

        $this->assertTrue(Hash::check('password', $peserta->fresh()->password));
    }

    public function test_password_baru_minimal_delapan_dan_tidak_sama_dengan_lama(): void
    {
        $peserta = User::factory()->create([
            'role' => User::ROLE_PESERTA,
            'status' => 'aktif',
        ]);
        $this->actingAs($peserta);

        $this->from(route('peserta.profil'))
            ->post(route('peserta.password.update'), [
                'password_lama' => 'password',
                'password_baru' => '1234567',
                'password_baru_confirmation' => '1234567',
            ])
            ->assertSessionHasErrors('password_baru');

        $this->from(route('peserta.profil'))
            ->post(route('peserta.password.update'), [
                'password_lama' => 'password',
                'password_baru' => 'password',
                'password_baru_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password_baru');

        $this->assertTrue(Hash::check('password', $peserta->fresh()->password));
    }

    public function test_pembimbing_bisa_memperbarui_profil_dan_hp_dinormalisasi(): void
    {
        $user = User::factory()->create([
            'nama_lengkap' => 'Pembimbing Lama',
            'email' => 'pembimbing.lama@example.com',
            'role' => User::ROLE_PEMBIMBING,
            'status' => 'aktif',
        ]);
        $this->buatDiri($user, [
            'nik' => '1271000000000301',
            'no_hp' => '081200000301',
            'email' => 'pembimbing.lama@example.com',
        ]);
        $this->actingAs($user);

        $unitKerja = DataMagang::daftarUnitKerja()[1];

        $this->post(route('pembimbing.profile.update'), [
            'nama' => 'Pembimbing Baru',
            'nip' => '199001012020011001',
            'email' => 'pembimbing.baru@example.com',
            'telepon' => '0812-0000-0302',
            'jabatan' => 'Koordinator Magang',
            'unit_kerja' => $unitKerja,
            'instansi' => 'Dinas Kominfo Sumut',
        ])->assertRedirect(route('pembimbing.profile'))->assertSessionHasNoErrors()->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Pembimbing Baru', $user->nama_lengkap);
        $this->assertSame('pembimbing.baru@example.com', $user->email);

        $diri = $user->dataDiri;
        $this->assertSame('Pembimbing Baru', $diri->nama_lengkap);
        $this->assertSame('pembimbing.baru@example.com', $diri->email);
        $this->assertSame('199001012020011001', $diri->nip);
        $this->assertSame('Koordinator Magang', $diri->jabatan);
        $this->assertSame($unitKerja, $diri->unit_kerja);
        $this->assertSame('Dinas Kominfo Sumut', $diri->instansi);
        $this->assertStringEndsWith('81200000302', (string) $diri->no_hp);
    }

    public function test_update_profil_menolak_email_dan_hp_yang_dipakai_akun_lain(): void
    {
        $target = User::factory()->create([
            'nama_lengkap' => 'Pembimbing Target',
            'email' => 'target@example.com',
            'role' => User::ROLE_PEMBIMBING,
            'status' => 'aktif',
        ]);
        $this->buatDiri($target, [
            'nik' => '1271000000000401',
            'no_hp' => '081200000401',
            'email' => 'target@example.com',
        ]);

        $lain = User::factory()->create([
            'nama_lengkap' => 'Pembimbing Lain',
            'email' => 'lain@example.com',
            'role' => User::ROLE_PEMBIMBING,
            'status' => 'aktif',
        ]);
        $this->buatDiri($lain, [
            'nik' => '1271000000000402',
            'no_hp' => '081200000402',
            'email' => 'lain@example.com',
        ]);

        $this->actingAs($target);
        $unitKerja = DataMagang::daftarUnitKerja()[0];

        $dasar = [
            'nama' => 'Pembimbing Target',
            'nip' => '199001012020011002',
            'telepon' => '0812-0000-0401',
            'jabatan' => 'Analis',
            'unit_kerja' => $unitKerja,
            'instansi' => 'Dinas Kominfo Sumut',
        ];

        $this->from(route('pembimbing.profile'))
            ->post(route('pembimbing.profile.update'), $dasar + ['email' => 'lain@example.com'])
            ->assertRedirect(route('pembimbing.profile'))
            ->assertSessionHasErrors('email');

        $this->from(route('pembimbing.profile'))
            ->post(route('pembimbing.profile.update'), array_merge($dasar, [
                'email' => 'target@example.com',
                'telepon' => '0812-0000-0402',
            ]))
            ->assertRedirect(route('pembimbing.profile'))
            ->assertSessionHasErrors('telepon');

        $target->refresh();
        $this->assertSame('target@example.com', $target->email);
        $this->assertStringEndsWith('81200000401', (string) $target->dataDiri->no_hp);
    }

    public function test_update_profil_membuat_data_diri_dengan_nilai_bawaan_aman(): void
    {
        $user = User::factory()->create([
            'nama_lengkap' => 'Pembimbing Tanpa Diri',
            'email' => 'tanpadiri@example.com',
            'role' => User::ROLE_PEMBIMBING,
            'status' => 'aktif',
        ]);
        $this->assertNull($user->dataDiri);

        $this->actingAs($user);

        $this->post(route('pembimbing.profile.update'), [
            'nama' => 'Pembimbing Lengkap',
            'nip' => '199001012020011003',
            'email' => 'lengkap@example.com',
            'telepon' => '0812-7777-8888',
            'jabatan' => 'Mentor',
            'unit_kerja' => DataMagang::daftarUnitKerja()[0],
            'instansi' => 'Dinas Kominfo Sumut',
        ])->assertRedirect(route('pembimbing.profile'))->assertSessionHasNoErrors();

        $diri = $user->fresh()->dataDiri;
        $this->assertNotNull($diri);
        $this->assertSame('Pembimbing Lengkap', $diri->nama_lengkap);
        $this->assertSame('lengkap@example.com', $diri->email);
        $this->assertSame('199001012020011003', $diri->nip);
        $this->assertStringEndsWith('81277778888', (string) $diri->no_hp);
        $this->assertSame('1272'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT), (string) $diri->nik);
        $this->assertSame('-', $diri->tempat_lahir);
        $this->assertSame('-', $diri->alamat);
        $this->assertSame('L', $diri->jenis_kelamin);
        $this->assertSame('1990-01-01', $diri->tanggal_lahir?->format('Y-m-d'));
    }

    private function buatDiri(User $user, array $atribut = []): DataDiri
    {
        return DataDiri::create(array_merge([
            'user_id' => $user->id,
            'nik' => '1271'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
            'nama_lengkap' => $user->nama_lengkap,
            'tempat_lahir' => 'Medan',
            'tanggal_lahir' => '1990-01-01',
            'alamat' => 'Medan',
            'jenis_kelamin' => 'L',
            'email' => $user->email,
            'no_hp' => '0812'.str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
        ], $atribut));
    }
}
