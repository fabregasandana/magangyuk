<?php

namespace Tests\Feature;

use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aksi CRUD admin yang belum tercakup test lain: penilai, penugasan
 * pembimbing/penguji, pembaruan peserta, dan normalisasi nomor HP.
 */
class AdminCrudFiturTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create([
            'nama_lengkap' => 'Admin Uji',
            'role' => User::ROLE_ADMIN,
            'status' => 'aktif',
        ]);
        $this->actingAs($this->admin);
    }

    public function test_admin_bisa_menambah_memperbarui_dan_menonaktifkan_penilai(): void
    {
        $this->post(route('admin.penilai.store'), [
            'role' => User::ROLE_PEMBIMBING,
            'nama' => 'Pembimbing Baru',
            'nip' => '198501012010011001',
            'email' => 'pembimbing.baru@example.com',
            'hp' => '0812-3456-7890',
            'unit' => DataMagang::daftarUnitKerja()[0],
            'jabatan' => 'Analis Kebijakan',
            'status' => 'aktif',
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $penilai = User::where('email', 'pembimbing.baru@example.com')->sole();
        $this->assertSame(User::ROLE_PEMBIMBING, $penilai->role);
        $this->assertSame('aktif', $penilai->status);
        $this->assertStringEndsWith('81234567890', (string) $penilai->dataDiri?->no_hp);

        $kode = sprintf('PMB-%03d', $penilai->id);

        $this->post(route('admin.penilai.update'), [
            'id' => $kode,
            'role' => User::ROLE_PEMBIMBING,
            'nama' => 'Pembimbing Diperbarui',
            'nip' => '198501012010011002',
            'email' => 'pembimbing.diperbarui@example.com',
            'hp' => '0812 1111 2222',
            'unit' => DataMagang::daftarUnitKerja()[1],
            'jabatan' => 'Koordinator',
            'status' => 'aktif',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $penilai->refresh();
        $this->assertSame('Pembimbing Diperbarui', $penilai->nama_lengkap);
        $this->assertSame('pembimbing.diperbarui@example.com', $penilai->email);
        $this->assertStringEndsWith('81211112222', (string) $penilai->dataDiri?->no_hp);
        $this->assertSame('Koordinator', $penilai->dataDiri?->jabatan);

        $this->post(route('admin.penilai.toggle'), ['id' => $kode])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('nonaktif', $penilai->fresh()->status);
    }

    public function test_nomor_hp_berformat_tidak_bisa_diduplikasi_penilai(): void
    {
        $lain = User::factory()->create([
            'nama_lengkap' => 'Penilai Lama',
            'role' => User::ROLE_PEMBIMBING,
            'status' => 'aktif',
        ]);
        $this->buatDiri($lain, ['no_hp' => '081234567890']);

        $this->post(route('admin.penilai.store'), [
            'role' => User::ROLE_PEMBIMBING,
            'nama' => 'Penilai Duplikat',
            'nip' => '198701012010011003',
            'email' => 'penilai.duplikat@example.com',
            'hp' => '0812-3456-7890',
            'unit' => DataMagang::daftarUnitKerja()[0],
            'jabatan' => 'Analis',
            'status' => 'aktif',
        ])->assertRedirect()->assertSessionHasErrors('hp');

        $this->assertDatabaseMissing('users', ['email' => 'penilai.duplikat@example.com']);
    }

    public function test_admin_bisa_assign_dan_unassign_pembimbing_serta_penguji(): void
    {
        $pembimbing = User::factory()->create([
            'nama_lengkap' => 'Pembimbing Uji',
            'role' => User::ROLE_PEMBIMBING,
            'status' => 'aktif',
        ]);
        $penguji = User::factory()->create([
            'nama_lengkap' => 'Penguji Uji',
            'role' => User::ROLE_PENGUJI,
            'status' => 'aktif',
        ]);
        $peserta = User::factory()->create([
            'nama_lengkap' => 'Peserta Uji',
            'role' => User::ROLE_PESERTA,
            'status' => 'aktif',
        ]);
        $magang = $this->buatMagang($peserta, ['id_kode' => 'MKD-2026-0001']);

        $this->post(route('admin.pembimbing.assign'), [
            'pembimbing_id' => sprintf('PMB-%03d', $pembimbing->id),
            'peserta_id' => $magang->id_kode,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($pembimbing->id, $magang->fresh()->pembimbing_id);

        $this->post(route('admin.pembimbing.unassign'), [
            'pembimbing_id' => sprintf('PMB-%03d', $pembimbing->id),
            'peserta_id' => $magang->id_kode,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNull($magang->fresh()->pembimbing_id);

        $this->post(route('admin.penguji.assign'), [
            'penguji_id' => sprintf('PGJ-%03d', $penguji->id),
            'peserta_id' => $magang->id_kode,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($penguji->id, $magang->fresh()->penguji_id);

        $this->post(route('admin.penguji.unassign'), [
            'penguji_id' => sprintf('PGJ-%03d', $penguji->id),
            'peserta_id' => $magang->id_kode,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNull($magang->fresh()->penguji_id);
    }

    public function test_assign_pembimbing_menolak_saat_kapasitas_penuh(): void
    {
        Pengaturan::simpan('maks_peserta_per_pembimbing', 1, 'pembimbing', 'Maks. peserta');

        $pembimbing = User::factory()->create([
            'nama_lengkap' => 'Pembimbing Penuh',
            'role' => User::ROLE_PEMBIMBING,
            'status' => 'aktif',
        ]);
        $pesertaSatu = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $pesertaDua = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $magangSatu = $this->buatMagang($pesertaSatu, ['id_kode' => 'MKD-2026-0101']);
        $magangDua = $this->buatMagang($pesertaDua, ['id_kode' => 'MKD-2026-0102']);

        $this->post(route('admin.pembimbing.assign'), [
            'pembimbing_id' => sprintf('PMB-%03d', $pembimbing->id),
            'peserta_id' => $magangSatu->id_kode,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('admin.pembimbing.assign'), [
            'pembimbing_id' => sprintf('PMB-%03d', $pembimbing->id),
            'peserta_id' => $magangDua->id_kode,
        ])->assertRedirect()->assertSessionHasErrors('pembimbing');

        $this->assertSame($pembimbing->id, $magangSatu->fresh()->pembimbing_id);
        $this->assertNull($magangDua->fresh()->pembimbing_id);
    }

    public function test_admin_bisa_memperbarui_status_dan_menugaskan_peserta(): void
    {
        $pembimbing = User::factory()->create([
            'nama_lengkap' => 'Pembimbing Peserta',
            'role' => User::ROLE_PEMBIMBING,
            'status' => 'aktif',
        ]);
        $peserta = User::factory()->create([
            'nama_lengkap' => 'Peserta Lama',
            'email' => 'peserta.lama@example.com',
            'role' => User::ROLE_PESERTA,
            'status' => 'aktif',
        ]);
        $this->buatDiri($peserta, [
            'nik' => '1271000000000001',
            'no_hp' => '081200000001',
            'email' => 'peserta.lama@example.com',
        ]);
        $magang = $this->buatMagang($peserta, ['id_kode' => 'MKD-2026-0201']);

        $this->post(route('admin.peserta.update'), [
            'id' => $magang->id_kode,
            'nama' => 'Peserta Diperbarui',
            'nim' => '2211002',
            'email' => 'peserta.baru@example.com',
            'hp' => '0812-9999-0000',
            'nik' => '1271000000000009',
            'tempat_lahir' => 'Medan',
            'tanggal_lahir' => '2001-02-03',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Uji No. 1',
            'institusi' => 'Universitas Uji',
            'prodi' => 'Sistem Informasi',
            'penempatan' => 'Dinas Kominfo Sumut',
            'bidang' => DataMagang::daftarBidang()[0],
            'mulai' => '2026-11-01',
            'selesai' => '2026-12-31',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $peserta->refresh();
        $magang->refresh();
        $this->assertSame('Peserta Diperbarui', $peserta->nama_lengkap);
        $this->assertSame('peserta.baru@example.com', $peserta->email);
        $this->assertStringEndsWith('81299990000', (string) $peserta->dataDiri?->no_hp);
        $this->assertSame('1271000000000009', (string) $peserta->dataDiri?->nik);
        $this->assertSame('2211002', $magang->nis_nim);
        $this->assertSame('Sistem Informasi', $magang->prodi);

        $this->post(route('admin.peserta.toggle'), ['id' => $magang->id_kode])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('nonaktif', $peserta->fresh()->status);
        $this->assertSame('nonaktif', $magang->fresh()->status);

        $this->post(route('admin.peserta.assign'), [
            'peserta_id' => $magang->id_kode,
            'pembimbing' => sprintf('PMB-%03d', $pembimbing->id),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($pembimbing->id, $magang->fresh()->pembimbing_id);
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

    private function buatMagang(User $peserta, array $atribut = []): DataMagang
    {
        return DataMagang::create(array_merge([
            'user_id' => $peserta->id,
            'id_kode' => 'MKD-2026-'.str_pad((string) $peserta->id, 4, '0', STR_PAD_LEFT),
            'nis_nim' => 'NIM'.$peserta->id,
            'institusi' => 'Universitas Uji',
            'prodi' => 'Informatika',
            'penempatan' => 'Dinas Kominfo Sumut',
            'bidang' => DataMagang::daftarBidang()[0],
            'periode' => 'Periode Uji',
            'status' => 'aktif',
        ], $atribut));
    }
}
