<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\Institusi;
use App\Models\KriteriaPenilaian;
use App\Models\Penilaian;
use App\Models\Periode;
use App\Models\User;
use App\Support\KehadiranPenilaian;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Perubahan backend penilaian: satu nilai akhir, kriteria kehadiran
 * otomatis dari absensi, role penguji, dan akun peserta otomatis.
 */
class PenilaianAkhirTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-18 12:00:00'));
        $this->withoutVite();
    }

    public function test_pembimbing_tidak_mendapat_menu_penilaian(): void
    {
        $pembimbing = $this->user('Pembimbing Satu', User::ROLE_PEMBIMBING);
        $this->actingAs($pembimbing);

        $this->get(route('pembimbing.penilaianpeserta'))->assertForbidden();
    }

    public function test_penguji_memakai_dashboard_pembimbing_dan_halaman_penilaian(): void
    {
        $penguji = $this->user('Penguji Satu', User::ROLE_PENGUJI);
        DataDiri::create([
            'user_id' => $penguji->id, 'nik' => '1234567890123001', 'nama_lengkap' => $penguji->nama_lengkap,
            'tempat_lahir' => 'Medan', 'tanggal_lahir' => '1990-01-01', 'alamat' => 'Medan',
            'jenis_kelamin' => 'L', 'email' => $penguji->email, 'no_hp' => '081234560001',
            'nip' => '199001012010011001', 'jabatan' => 'Assessor', 'unit_kerja' => 'Bidang Aplikasi Informatika',
            'instansi' => 'Dinas Komunikasi dan Informatika Provinsi Sumatera Utara',
        ]);
        $this->actingAs($penguji);

        $this->get(route('pembimbing.dashboard'))->assertOk();
        $this->get(route('pembimbing.penilaianpeserta'))->assertNotFound(); // belum ada penugasan
    }

    public function test_nilai_akhir_hanya_dapat_diberi_sekali_oleh_penguji(): void
    {
        [$penguji, $peserta, $auto] = $this->skenarioPenilaian();
        $manual = KriteriaPenilaian::create([
            'kode' => 'KRM-9', 'nama' => 'Kompetensi', 'bobot' => 50, 'aktif' => true, 'urutan' => 2,
        ]);
        $this->actingAs($penguji);

        $this->post(route('pembimbing.penilaian.store'), [
            'peserta_id' => $peserta->id,
            'kriteria' => [$auto->id => 70, $manual->id => 80],
            'komentar' => 'Penilaian pertama untuk peserta.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $penilaian = Penilaian::sole();
        $this->assertSame(Penilaian::JENIS_AKHIR, $penilaian->jenis);
        $this->assertSame($penguji->id, (int) $penilaian->penilai_id);
        // Tanpa absensi, kriteria otomatis bernilai 0; manual 80; total (0+80)/2 = 40.
        $this->assertSame(40.0, (float) $penilaian->total_skor);
        $this->assertSame(80.0, (float) $penilaian->detail()->where('kriteria_penilaian_id', $manual->id)->sole()->nilai);
        $firstUpdated = $penilaian->updated_at->toDateTimeString();

        // Percobaan perubahan nilai oleh penguji ditolak: form terkunci, nilai tetap.
        $this->travel(5)->minutes();
        $this->post(route('pembimbing.penilaian.store'), [
            'peserta_id' => $peserta->id,
            'kriteria' => [$auto->id => 20, $manual->id => 100],
            'komentar' => 'Percobaan mengubah nilai akhir.',
        ])->assertRedirect()->assertSessionHas('error');

        $penilaian->refresh();
        $this->assertDatabaseCount('penilaian', 1);
        $this->assertSame(40.0, (float) $penilaian->total_skor);
        $this->assertSame('Penilaian pertama untuk peserta.', $penilaian->komentar);
        $this->assertSame(80.0, (float) $penilaian->detail()->where('kriteria_penilaian_id', $manual->id)->sole()->nilai);
        $this->assertSame($firstUpdated, $penilaian->updated_at->toDateTimeString());
    }

    public function test_kriteria_kehadiran_dinilai_otomatis_dari_absensi(): void
    {
        [$penguji, $peserta] = $this->skenarioPenilaian();

        $manual = KriteriaPenilaian::create([
            'kode' => 'KRM-9', 'nama' => 'Kompetensi', 'bobot' => 50, 'aktif' => true, 'urutan' => 2,
        ]);

        foreach (['2026-11-16' => 'hadir', '2026-11-17' => 'hadir', '2026-11-18' => 'terlambat'] as $tanggal => $status) {
            Absensi::create(['user_id' => $peserta->id, 'tanggal' => $tanggal, 'status' => $status]);
        }

        $this->actingAs($penguji);

        // Nilai untuk kriteria otomatis diabaikan server; selalu dihitung ulang.
        $this->post(route('pembimbing.penilaian.store'), [
            'peserta_id' => $peserta->id,
            'kriteria' => [1 => 5, $manual->id => 80],
            'komentar' => 'Nilai akhir dengan kehadiran otomatis.',
        ])->assertSessionHasNoErrors();

        $harapan = KehadiranPenilaian::ringkas($peserta, $peserta->dataMagang?->periodeRel)['nilai'];
        $auto = Penilaian::sole()->detail()->where('kriteria_penilaian_id', 1)->sole();
        $this->assertSame($harapan, (float) $auto->nilai);
        // Nilai slider (5) diabaikan server: 3/3 hari kerja tercatat
        // (2 hadir = 5 + 1 terlambat = 4) => 14/15 = 93,33 (skala 0–100).
        $this->assertSame(93.33, (float) $auto->nilai);

        $manualDetail = Penilaian::sole()->detail()->where('kriteria_penilaian_id', $manual->id)->sole();
        $this->assertSame(80.0, (float) $manualDetail->nilai);
    }

    public function test_admin_mengoreksi_nilai_per_kriteria_seperti_penguji(): void
    {
        [$penguji, $peserta, $auto] = $this->skenarioPenilaian();
        $manual = KriteriaPenilaian::create([
            'kode' => 'KRM-9', 'nama' => 'Kompetensi', 'bobot' => 50, 'aktif' => true, 'urutan' => 2,
        ]);
        $this->actingAs($penguji);
        $this->post(route('pembimbing.penilaian.store'), [
            'peserta_id' => $peserta->id,
            'kriteria' => [$auto->id => 70, $manual->id => 80],
            'komentar' => 'Penilaian pertama untuk peserta.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $admin = $this->user('Admin Uji', User::ROLE_ADMIN);
        $this->actingAs($admin);
        $id = sprintf('PNL-%03d', Penilaian::sole()->id);

        // Koreksi hanya kriteria manual: 80 (4.0) → 100 (5.0). Auto tak tersentuh.
        $this->post(route('admin.penilaian.override'), [
            'penilaian_id' => $id,
            'kriteria' => [$manual->id => 100],
            'alasan' => 'Penguji salah memasukkan nilai kompetensi.',
        ])->assertRedirect()->assertSessionHas('success');

        $penilaian = Penilaian::sole();
        $this->assertTrue((bool) $penilaian->di_override_admin);
        $this->assertSame(100.0, (float) $penilaian->detail()->where('kriteria_penilaian_id', $manual->id)->sole()->nilai);
        $this->assertSame(0.0, (float) $penilaian->detail()->where('kriteria_penilaian_id', $auto->id)->sole()->nilai);
        $this->assertSame(50.0, (float) $penilaian->total_skor);
        $this->assertStringContainsString('Koreksi admin', (string) $penilaian->komentar);

        // Kirim ulang dengan nilai identik → ditolak, komentar tidak bertumpuk.
        $komentarSebelum = $penilaian->komentar;
        $this->post(route('admin.penilaian.override'), [
            'penilaian_id' => $id,
            'kriteria' => [$manual->id => 100],
            'alasan' => 'Percobaan tanpa perubahan nilai.',
        ])->assertRedirect()->assertSessionHas('error');

        $penilaian->refresh();
        $this->assertSame($komentarSebelum, $penilaian->komentar);
    }

    public function test_nilai_kriteria_oleh_poin_harian_per_status_absensi(): void
    {
        $periode = $this->periode(); // 16-30 Nov 2026; batas hitung = hari ini (Rabu 18) => 3 hari kerja
        $peserta = $this->user('Peserta Poin');

        // 1 hadir (5) + 1 terlambat (4) + 1 izin (3) = 12 poin dari maks 15.
        foreach (['2026-11-16' => 'hadir', '2026-11-17' => 'terlambat', '2026-11-18' => 'izin'] as $tanggal => $status) {
            Absensi::create(['user_id' => $peserta->id, 'tanggal' => $tanggal, 'status' => $status]);
        }
        $ringkas = KehadiranPenilaian::ringkas($peserta, $periode);
        $this->assertSame(12.0, $ringkas['poin']);
        $this->assertSame(15, $ringkas['poin_maks']);
        $this->assertSame(80.0, $ringkas['skor']);
        $this->assertSame(80.0, $ringkas['nilai']);

        // Tanpa entri sama sekali: 0 poin, nilai 0 (hari kosong dihitung alpha).
        $kosong = $this->user('Peserta Kosong');
        $this->assertSame(0.0, KehadiranPenilaian::nilaiKriteria($kosong, $periode));

        // Alpha tidak menyumbang poin meski izin/sakit tetap 3.
        $alpha = $this->user('Peserta Alpha');
        foreach (['2026-11-16' => 'alpha', '2026-11-17' => 'sakit', '2026-11-18' => 'cuti'] as $tanggal => $status) {
            Absensi::create(['user_id' => $alpha->id, 'tanggal' => $tanggal, 'status' => $status]);
        }
        $this->assertSame(6.0, KehadiranPenilaian::ringkas($alpha, $periode)['poin']);

        // Entri ganda per hari mustahil: UNIQUE (user_id, tanggal) ditolak DB.
        $this->expectException(UniqueConstraintViolationException::class);
        Absensi::create(['user_id' => $alpha->id, 'tanggal' => '2026-11-16', 'status' => 'hadir']);
    }

    public function test_tambah_peserta_membuat_akun_dengan_sandi_awal(): void
    {
        $admin = $this->user('Admin Satu', User::ROLE_ADMIN);
        $penguji = $this->user('Penguji Dua', User::ROLE_PENGUJI);
        DataDiri::create([
            'user_id' => $penguji->id, 'nik' => '1234567890123009', 'nama_lengkap' => $penguji->nama_lengkap,
            'tempat_lahir' => 'Medan', 'tanggal_lahir' => '1985-02-02', 'alamat' => 'Medan',
            'jenis_kelamin' => 'L', 'email' => $penguji->email, 'no_hp' => '081234560009',
            'unit_kerja' => 'Bidang Aplikasi Informatika',
        ]);
        $institusi = Institusi::create(['kode' => 'USR', 'nama' => 'Universitas Riset', 'singkat' => 'UR']);

        $this->actingAs($admin);
        $this->post(route('admin.peserta.store'), [
            'nama' => 'Peserta Baru',
            'nim' => '210900001',
            'email' => 'peserta.baru@example.test',
            'hp' => '081233344455',
            'jenis_kelamin' => 'L',
            'institusi' => $institusi->kode,
            'prodi' => 'Informatika',
            'penempatan' => 'Dinas Kominfo Sumut',
            'bidang' => 'Aplikasi Informatika',
            'mulai' => '2026-11-16',
            'selesai' => '2026-12-30',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'peserta.baru@example.test')->sole();
        $this->assertSame(User::ROLE_PESERTA, $user->role);
        $this->assertTrue(Hash::check('magangyuk123', $user->password));
        // Penguji ditautkan otomatis dari bidang (kabid bidang tersebut).
        $this->assertSame($penguji->id, (int) $user->dataMagang->penguji_id);
    }

    public function test_dashboard_admin_dan_peserta_tetap_termuat_setelah_restruktur_penilaian(): void
    {
        [$penguji, $peserta, $auto] = $this->skenarioPenilaian();

        // Nilai akhir oleh penguji: dashboard peserta menampilkan penilai,
        // dashboard admin menampilkan feed aktivitas penilaian.
        $this->actingAs($penguji);
        $this->post(route('pembimbing.penilaian.store'), [
            'peserta_id' => $peserta->id,
            'kriteria' => [$auto->id => 80],
            'komentar' => 'Nilai akhir untuk uji dashboard.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($peserta);
        $this->get(route('peserta.dashboard'))->assertOk();

        $this->actingAs($this->user('Admin Dashboard', User::ROLE_ADMIN));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_sertifikat_terbit_saat_periode_selesai_meski_belum_dinilai(): void
    {
        [, $peserta] = $this->skenarioPenilaian();
        $peserta->dataMagang->update(['status' => 'selesai']);

        $this->actingAs($peserta);
        $this->get(route('peserta.sertifikat'))
            ->assertOk()
            ->assertSee('100%')
            ->assertSee('Menunggu penilaian akhir penguji');

        // Tetap bisa dicetak: skor 0, penguji tanda tangan = penguji yang ditugaskan.
        $this->get(route('peserta.sertifikat.cetak'))
            ->assertOk()
            ->assertSee($peserta->nama_lengkap)
            ->assertSee('SRT/DIKLAT', false)
            ->assertSee('Penguji Uji');
    }

    public function test_sertifikat_memuat_nilai_akhir_otomatis_setelah_penguji_menyimpan(): void
    {
        [$penguji, $peserta, $auto] = $this->skenarioPenilaian();
        $peserta->dataMagang->update(['status' => 'selesai']);

        foreach (['2026-11-16' => 'hadir', '2026-11-17' => 'hadir', '2026-11-18' => 'hadir'] as $tanggal => $status) {
            Absensi::create(['user_id' => $peserta->id, 'tanggal' => $tanggal, 'status' => $status]);
        }

        $this->actingAs($penguji);
        $this->post(route('pembimbing.penilaian.store'), [
            'peserta_id' => $peserta->id,
            'kriteria' => [$auto->id => 88],
            'komentar' => 'Kontribusi sangat baik selama magang.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($peserta);
        $this->get(route('peserta.sertifikat'))->assertOk()->assertSee('100%');

        $this->get(route('peserta.sertifikat.cetak'))
            ->assertOk()
            ->assertSee($peserta->nama_lengkap)
            ->assertSee('Sertifikat', false)
            // Nilai akhir dari penguji masuk otomatis ke sertifikat.
            ->assertSee('Nilai Akhir', false)
            ->assertSee('SRT', false)
            ->assertSee($penguji->nama_lengkap);
    }

    public function test_sertifikat_peserta_belum_selesai_ditolak_saat_dicetak(): void
    {
        [, $peserta] = $this->skenarioPenilaian();
        $this->actingAs($peserta);

        $this->get(route('peserta.sertifikat'))->assertOk()->assertSee('terkunci', false);
        $this->get(route('peserta.sertifikat.cetak'))->assertForbidden();
        $this->get(route('peserta.sertifikat.unduh'))->assertForbidden();
    }

    public function test_sertifikat_dapat_diunduh_sebagai_pdf_tanpa_dialog_cetak(): void
    {
        [$penguji, $peserta, $auto] = $this->skenarioPenilaian();
        $peserta->dataMagang->update(['status' => 'selesai']);

        $this->actingAs($penguji);
        $this->post(route('pembimbing.penilaian.store'), [
            'peserta_id' => $peserta->id,
            'kriteria' => [$auto->id => 88],
            'komentar' => 'Kontribusi baik.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($peserta);

        $this->get(route('peserta.sertifikat'))
            ->assertOk()
            ->assertSee(route('peserta.sertifikat.cetak'), false)
            ->assertDontSee('text-xs/30', false);

        $this->get(route('peserta.sertifikat.cetak'))
            ->assertOk()
            ->assertSee('Unduh PDF')
            ->assertSee(route('peserta.sertifikat.unduh'), false)
            ->assertDontSee('Cetak / Unduh PDF');

        $response = $this->get(route('peserta.sertifikat.unduh'));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));

        $pdf = $response->streamedContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->assertStringContainsString('SERTIFIKAT', $pdf);
        $this->assertStringContainsString('NILAI AKHIR', $pdf);
        $this->assertStringContainsString((string) $peserta->nama_lengkap, $pdf);
        $this->assertStringContainsString((string) $penguji->nama_lengkap, $pdf);
    }

    /**
     * Kriteria [1] = auto_absensi, peserta yang sudah punya DataMagang.
     *
     * @return array{0: User, 1: User, 2: KriteriaPenilaian}
     */
    private function skenarioPenilaian(): array
    {
        $penguji = $this->user('Penguji Uji', User::ROLE_PENGUJI);
        $peserta = $this->user('Peserta Uji');
        $periode = $this->periode();

        DataMagang::create([
            'user_id' => $peserta->id, 'pembimbing_id' => $penguji->id, 'penguji_id' => $penguji->id,
            'periode_id' => $periode->id, 'nis_nim' => (string) $peserta->id,
            'institusi' => 'Kampus Uji', 'prodi' => 'Informatika', 'penempatan' => 'Medan',
            'bidang' => 'TI', 'periode' => $periode->nama, 'status' => 'aktif',
        ]);

        $auto = KriteriaPenilaian::create([
            'kode' => 'KRT-1', 'nama' => 'Disiplin & Kehadiran', 'bobot' => 50,
            'aktif' => true, 'urutan' => 1, 'auto_absensi' => true,
        ]);

        return [$penguji, $peserta, $auto];
    }

    private function user(string $name, string $role = User::ROLE_PESERTA): User
    {
        return User::factory()->create(['nama_lengkap' => $name, 'role' => $role, 'status' => 'aktif']);
    }

    private function periode(): Periode
    {
        return Periode::create([
            'kode' => 'uji-2026', 'nama' => 'Periode Uji',
            'tanggal_mulai' => '2026-11-16', 'tanggal_selesai' => '2026-11-30', 'status' => 'aktif',
        ]);
    }
}
