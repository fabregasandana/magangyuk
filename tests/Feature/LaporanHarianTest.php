<?php

namespace Tests\Feature;

use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\Laporan;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Laporan harian read-only (data masuk dari website terpisah) dan
 * penghapusan fitur absensi manual dari website peserta.
 */
class LaporanHarianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-18 12:00:00'));
        $this->withoutVite();
    }

    public function test_halaman_laporan_harian_hanya_menampilkan_laporan_milik_sendiri(): void
    {
        $me = $this->peserta('Saya Peserta');
        $lain = $this->peserta('Peserta Lain');

        $this->harian($me, '2026-11-17', 'Kegiatan saya sendiri: monitoring jaringan.');
        $this->harian($lain, '2026-11-17', 'RAHASIA-PESERTA-LAIN');

        $this->actingAs($me);
        $this->get(route('peserta.laporan-harian'))
            ->assertOk()
            ->assertSee('Laporan Harian — 17 November 2026')
            ->assertSee('Kegiatan saya sendiri')
            ->assertDontSee('RAHASIA-PESERTA-LAIN')
            ->assertSee('Data contoh');
    }

    public function test_halaman_laporan_harian_bertahan_tanpa_data(): void
    {
        $me = $this->peserta('Peserta Kosong');

        $this->actingAs($me);
        $this->get(route('peserta.laporan-harian'))
            ->assertOk()
            ->assertSee('Belum ada laporan harian');
    }

    public function test_halaman_absensi_lama_hilang(): void
    {
        $me = $this->peserta('Peserta Absen');

        $this->actingAs($me);
        $this->get('/absen')->assertNotFound();
        $this->post('/absen', ['jenis' => 'masuk'])->assertNotFound();
    }

    public function test_detail_pembimbing_hanya_menampilkan_laporan_harian(): void
    {
        $pembimbing = User::factory()->create(['nama_lengkap' => 'Pak Pembimbing', 'role' => User::ROLE_PEMBIMBING]);
        DataDiri::create([
            'user_id' => $pembimbing->id, 'nik' => '1234567890123111', 'nama_lengkap' => 'Pak Pembimbing',
            'tempat_lahir' => 'Medan', 'tanggal_lahir' => '1985-05-05', 'alamat' => 'Medan',
            'jenis_kelamin' => 'L', 'email' => $pembimbing->email, 'no_hp' => '081234560111',
            'instansi' => 'Dinas Komunikasi dan Informatika',
        ]);
        $peserta = $this->peserta('Peserta Ditelaah');

        $periode = Periode::create([
            'kode' => 'uji-harian', 'nama' => 'Periode Uji Harian',
            'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-12-19', 'status' => 'aktif',
        ]);
        DataMagang::create([
            'user_id' => $peserta->id, 'pembimbing_id' => $pembimbing->id, 'periode_id' => $periode->id,
            'nis_nim' => '2199001', 'institusi' => 'Kampus Uji', 'prodi' => 'Informatika',
            'penempatan' => 'Medan', 'bidang' => 'TI', 'periode' => $periode->nama, 'status' => 'aktif',
        ]);

        Laporan::create([
            'user_id' => $peserta->id, 'tipe' => Laporan::TIPE_MINGGUAN, 'minggu_ke' => 1,
            'judul' => 'Laporan Mingguan — Minggu ke-1', 'isi' => 'Rekap mingguan.', 'status' => 'menunggu',
            'sumber' => Laporan::SUMBER_DUMMY,
        ]);
        $this->harian($peserta, '2026-11-17', 'Aktivitas harian yang tidak perlu direview.');

        $this->actingAs($pembimbing);
        $this->get(route('pembimbing.detailpeserta', $peserta))
            ->assertOk()
            ->assertSee('Laporan Harian — 17 November 2026')
            ->assertSee('Aktivitas harian yang tidak perlu direview.')
            ->assertDontSee('Laporan Mingguan')
            ->assertDontSee('Pengajuan Izin')
            ->assertDontSee('Setujui')
            ->assertDontSee('Perlu Revisi');
    }

    private function peserta(string $nama): User
    {
        return User::factory()->create(['nama_lengkap' => $nama, 'role' => User::ROLE_PESERTA, 'status' => 'aktif']);
    }

    private function harian(User $user, string $tanggal, string $isi): Laporan
    {
        return Laporan::create([
            'user_id' => $user->id,
            'tipe' => Laporan::TIPE_HARIAN,
            'tanggal' => $tanggal,
            'judul' => 'Laporan Harian — '.Carbon::parse($tanggal)->translatedFormat('d F Y'),
            'isi' => $isi,
            'status' => 'disetujui',
            'sumber' => Laporan::SUMBER_DUMMY,
        ]);
    }
}
