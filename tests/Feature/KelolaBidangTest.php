<?php

namespace Tests\Feature;

use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaBidangTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'aktif']);
    }

    public function test_admin_bisa_menambah_bidang_baru(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.bidang.store'), ['mode' => 'tambah', 'nama' => 'Teknologi Informasi'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Teknologi Informasi', Pengaturan::ambil(DataMagang::KUNCI_BIDANG)[4]);
        $this->assertContains('Bidang Teknologi Informasi', DataMagang::daftarUnitKerja());

        // Tidak ada peserta yang berpindah bidang.
        $this->assertSame(0, DataMagang::where('bidang', 'Teknologi Informasi')->count());
    }

    public function test_ubah_nama_bidang_mengalirkan_ke_peserta_dan_penilai(): void
    {
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $penguji = User::factory()->create(['role' => User::ROLE_PENGUJI, 'status' => 'aktif']);
        DataDiri::create([
            'user_id' => $penguji->id, 'nik' => '1234567890123456', 'nama_lengkap' => $penguji->name,
            'tempat_lahir' => 'Medan', 'tanggal_lahir' => '1990-01-01', 'alamat' => 'Medan',
            'jenis_kelamin' => 'L', 'email' => $penguji->email, 'no_hp' => '081234560001',
            'instansi' => 'Bidang Aplikasi Informatika', 'unit_kerja' => 'Bidang Aplikasi Informatika',
        ]);

        $periode = Periode::create([
            'kode' => 'uji-bidang', 'nama' => 'Periode Uji Bidang',
            'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-12-19', 'status' => 'aktif',
        ]);
        DataMagang::create([
            'user_id' => $peserta->id, 'penguji_id' => $penguji->id, 'periode_id' => $periode->id,
            'nis_nim' => '2199001', 'institusi' => 'Kampus Uji', 'prodi' => 'Informatika',
            'penempatan' => 'Medan', 'bidang' => 'Aplikasi Informatika', 'periode' => $periode->nama,
            'status' => 'aktif',
        ]);

        $this->actingAs($this->admin);
        $this->post(route('admin.bidang.store'), [
            'mode' => 'ubah', 'lama' => 'Aplikasi Informatika', 'nama' => 'Informatika Terapan',
        ])->assertRedirect()->assertSessionHas('success');

        // Daftar di pengaturan ikut berganti.
        $this->assertContains('Informatika Terapan', DataMagang::daftarBidang());
        $this->assertNotContains('Aplikasi Informatika', DataMagang::daftarBidang());
        // Nama lama tidak tersisa di data peserta & penilai.
        $this->assertSame('Informatika Terapan', $peserta->dataMagang()->first()->bidang);
        $this->assertSame('Bidang Informatika Terapan', $penguji->dataDiri->unit_kerja);
        $this->assertSame('Bidang Informatika Terapan', $penguji->dataDiri->instansi);

        // Peserta dengan bidang lama kini lolos validasi daftar dinamis.
        $this->assertContains('Informatika Terapan', DataMagang::daftarBidang());
    }

    public function test_bidang_duplikat_dan_lama_tak_dikenal_ditolak(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.bidang.store'), ['mode' => 'tambah', 'nama' => 'aplikasi informatika'])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Mode ubah dengan bidang lama yang tidak ada di daftar.
        $this->post(route('admin.bidang.store'), ['mode' => 'ubah', 'lama' => 'Tidak Ada', 'nama' => 'Baru'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(DataMagang::BIDANG, DataMagang::daftarBidang());
    }

    public function test_tanpa_pengaturan_daftar_bidang_kembali_ke_bawaan(): void
    {
        Pengaturan::simpan(DataMagang::KUNCI_BIDANG, ['Hanya Satu'], 'umum', 'Daftar bidang penempatan');
        $this->assertSame(['Hanya Satu'], DataMagang::daftarBidang());

        // Nilai kosong/null pada pengaturan → fallback ke konstanta bawaan.
        Pengaturan::simpan(DataMagang::KUNCI_BIDANG, null, 'umum', 'Daftar bidang penempatan');
        $this->assertSame(DataMagang::BIDANG, DataMagang::daftarBidang());
    }
}
