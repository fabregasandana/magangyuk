<?php

namespace Tests\Feature;

use App\Models\DataMagang;
use App\Models\Institusi;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Periode magang per peserta kini ditetapkan lewat tanggal mulai/selesai di
 * form tambah peserta — tanpa select master periode dan tanpa select status
 * (peserta baru otomatis aktif). Institusi diterima sebagai teks bebas.
 */
class PeriodePesertaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-18 12:00:00'));
        $this->withoutVite();

        Institusi::create(['kode' => 'USU', 'nama' => 'Universitas Sumatera Utara', 'singkat' => 'USU', 'jenis' => 'Universitas', 'kota' => 'Medan', 'status' => 'aktif']);

        $this->admin = User::factory()->create(['nama_lengkap' => 'Admin Utama', 'role' => User::ROLE_ADMIN]);
    }

    public function test_tambah_peserta_menyimpan_tanggal_sendiri_tanpa_periode_master(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'khusus@magangyuk.test',
            'mulai' => '2026-10-12',
            'selesai' => '2027-01-08',
        ]))->assertSessionHasNoErrors();

        $magang = DataMagang::where('nis_nim', '219900001')->firstOrFail();
        $this->assertNull($magang->periode_id, 'Form tidak lagi menautkan master periode.');
        $this->assertSame('2026-10-12', $magang->tanggal_mulai->toDateString());
        $this->assertSame('2027-01-08', $magang->tanggal_selesai->toDateString());
        $this->assertSame('Okt 2026 – Jan 2027', $magang->periode);
        $this->assertSame(User::ROLE_PESERTA, $magang->user->role);
        $this->assertSame('aktif', $magang->user->status);
        $this->assertSame('aktif', $magang->status);
    }

    public function test_institusi_teks_bebas_tetap_tersimpan_meski_tidak_ada_di_master(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'bebas@magangyuk.test',
            'institusi' => 'Universitas Royal Jakarta',
        ]))->assertSessionHasNoErrors();

        $magang = DataMagang::where('nis_nim', '219900001')->firstOrFail();
        $this->assertNull($magang->institusi_id);
        $this->assertSame('Universitas Royal Jakarta', $magang->institusi);
        $this->assertSame('Universitas Royal Jakarta', $magang->institusi_label);
    }

    public function test_institusi_yang_cocok_dengan_master_otomatis_ditautkan(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'kuliah@magangyuk.test',
            'institusi' => 'Universitas Sumatera Utara',
        ]))->assertSessionHasNoErrors();

        $magang = DataMagang::where('nis_nim', '219900001')->firstOrFail();
        $this->assertNotNull($magang->institusi_id);
    }

    public function test_tanpa_periode_master_tanggal_tetap_mengalir_ke_sertifikat(): void
    {
        // Master periode tetap ada (kohort lama); peserta baru tidak menautkannya.
        Periode::create([
            'kode' => 'okt-des-2026', 'nama' => 'Okt – Des 2026',
            'tanggal_mulai' => '2026-10-01', 'tanggal_selesai' => '2026-12-19', 'status' => 'aktif',
        ]);

        $this->actingAs($this->admin);
        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'cepet@magangyuk.test',
            'mulai' => '2026-10-05',
            'selesai' => '2026-11-10',
        ]))->assertSessionHasNoErrors();

        $peserta = User::where('email', 'cepet@magangyuk.test')->firstOrFail();

        // Selesai 10 Nov (sudah lewat) meski master periode berakhir 19 Des.
        $this->actingAs($peserta);
        $this->get(route('peserta.sertifikat'))->assertOk()->assertSee('100%');
        $this->get(route('peserta.sertifikat.cetak'))->assertOk();
    }

    public function test_sertifikat_terkunci_bila_tanggal_selesai_masih_berjalan(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'panjang@magangyuk.test',
            'mulai' => '2026-10-01',
            'selesai' => '2027-01-31',
        ]))->assertSessionHasNoErrors();

        $peserta = User::where('email', 'panjang@magangyuk.test')->firstOrFail();

        $this->actingAs($peserta);
        $this->get(route('peserta.sertifikat'))->assertOk()->assertSee('terkunci', false);
        $this->get(route('peserta.sertifikat.cetak'))->assertForbidden();
    }

    public function test_validasi_tanggal_dan_institusi_dipaksakan(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'balik@magangyuk.test',
            'mulai' => '2026-12-01',
            'selesai' => '2026-11-01',
        ]))->assertSessionHasErrors('selesai');

        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'tanpatanggal@magangyuk.test',
            'mulai' => '',
            'selesai' => '',
        ]))->assertSessionHasErrors(['mulai', 'selesai']);

        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'tanpainstitusi@magangyuk.test',
            'institusi' => '',
        ]))->assertSessionHasErrors('institusi');
    }

    public function test_edit_peserta_tidak_mengubah_status_yang_berbeda_dari_aktif(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.peserta.store'), $this->payload(['email' => 'kunci@magangyuk.test']))
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'kunci@magangyuk.test')->firstOrFail();
        $kode = $user->dataMagang->id_kode;
        $user->update(['status' => 'nonaktif']);

        // Form edit tidak mengirim status lagi; status harus bertahan.
        $this->post(route('admin.peserta.store'), $this->payload([
            'id' => $kode,
            'email' => 'kunci@magangyuk.test',
            'nama' => 'Nama Diperbarui',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('nonaktif', $user->fresh()->status);
        $this->assertSame('Nama Diperbarui', $user->fresh()->nama_lengkap);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'nama' => 'Peserta Tanggal',
            'nim' => '219900001',
            'email' => 'peserta@magangyuk.test',
            'jenis_kelamin' => 'L',
            'institusi' => 'USU',
            'prodi' => 'Informatika',
            'penempatan' => 'Dinas Kominfo Provinsi Sumut',
            'bidang' => 'Aplikasi Informatika',
            'mulai' => '2026-10-01',
            'selesai' => '2026-12-19',
        ], $extra);
    }
}
