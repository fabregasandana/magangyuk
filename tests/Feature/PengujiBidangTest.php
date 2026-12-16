<?php

namespace Tests\Feature;

use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\Institusi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Penguji tidak lagi dipilih di form peserta — sistem menautkan penguji
 * (kabid) otomatis dari bidang tempat peserta ditempatkan.
 */
class PengujiBidangTest extends TestCase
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

    public function test_penguji_ditautkan_otomatis_dari_bidang_peserta(): void
    {
        $aplikasi = $this->penguji('Kabid Aplikasi', 'Bidang Aplikasi Informatika');
        $data = $this->penguji('Kabid Data', 'Bidang Statistik Sektoral');

        $this->actingAs($this->admin);
        $this->post(route('admin.peserta.store'), $this->payload(['email' => 'a@t.test', 'bidang' => 'Aplikasi Informatika']))
            ->assertSessionHasNoErrors();
        $this->post(route('admin.peserta.store'), $this->payload(['email' => 'b@t.test', 'nim' => '219900002', 'bidang' => 'Statistik Sektoral']))
            ->assertSessionHasNoErrors();

        $this->assertSame($aplikasi->id, (int) DataMagang::where('nis_nim', '219900001')->firstOrFail()->penguji_id);
        $this->assertSame($data->id, (int) DataMagang::where('nis_nim', '219900002')->firstOrFail()->penguji_id);
    }

    public function test_penguji_nonaktif_tidak_ditautkan(): void
    {
        $this->penguji('Kabid Cuti', 'Bidang Persandian dan Keamanan', 'nonaktif');

        $this->actingAs($this->admin);
        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'c@t.test',
            'bidang' => 'Persandian dan Keamanan',
        ]))->assertSessionHasNoErrors();

        $this->assertNull(DataMagang::where('nis_nim', '219900001')->firstOrFail()->penguji_id);
    }

    public function test_bidang_berubah_penguji_ikut_berubah(): void
    {
        $aplikasi = $this->penguji('Kabid Aplikasi', 'Bidang Aplikasi Informatika');
        $data = $this->penguji('Kabid Data', 'Bidang Statistik Sektoral');

        $this->actingAs($this->admin);
        $this->post(route('admin.peserta.store'), $this->payload(['email' => 'd@t.test', 'bidang' => 'Aplikasi Informatika']))
            ->assertSessionHasNoErrors();

        $magang = DataMagang::where('nis_nim', '219900001')->firstOrFail();
        $this->assertSame($aplikasi->id, (int) $magang->penguji_id);

        $this->post(route('admin.peserta.store'), $this->payload([
            'id' => $magang->id_kode,
            'email' => 'd@t.test',
            'bidang' => 'Statistik Sektoral',
        ]))->assertSessionHasNoErrors();

        $this->assertSame($data->id, (int) $magang->fresh()->penguji_id);
    }

    public function test_bidang_tanpa_kabid_mempertahankan_penugasan_manual(): void
    {
        $manual = $this->penguji('Kabid Serba Bisa', 'Bidang Arsip');

        $this->actingAs($this->admin);
        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'e@t.test',
            'bidang' => 'Informasi dan Komunikasi Publik',
        ]))->assertSessionHasNoErrors();

        $magang = DataMagang::where('nis_nim', '219900001')->firstOrFail();
        $this->assertNull($magang->penguji_id);

        // Simulasi penugasan manual via Manajemen Penilai, lalu edit biasa.
        $magang->update(['penguji_id' => $manual->id]);
        $this->post(route('admin.peserta.store'), $this->payload([
            'id' => $magang->id_kode,
            'email' => 'e@t.test',
            'bidang' => 'Informasi dan Komunikasi Publik',
            'nama' => 'Nama Diedit',
        ]))->assertSessionHasNoErrors();

        $this->assertSame($manual->id, (int) $magang->fresh()->penguji_id);
    }

    public function test_bidang_di_luar_empat_bidang_resmi_ditolak(): void
    {
        $this->actingAs($this->admin);

        // Nama lama pra-standarisasi tidak lagi diterima form peserta.
        $this->post(route('admin.peserta.store'), $this->payload([
            'email' => 'x@t.test',
            'bidang' => 'Pengembangan Aplikasi',
        ]))->assertSessionHasErrors('bidang');

        $this->assertDatabaseCount('data_magang', 0);
    }

    private function penguji(string $nama, string $unit, string $status = 'aktif'): User
    {
        $user = User::factory()->create([
            'nama_lengkap' => $nama, 'role' => User::ROLE_PENGUJI, 'status' => $status,
        ]);
        DataDiri::create([
            'user_id' => $user->id,
            'nik' => '1234'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
            'nama_lengkap' => $nama,
            'tempat_lahir' => 'Medan', 'tanggal_lahir' => '1980-01-01', 'alamat' => 'Medan',
            'jenis_kelamin' => 'L', 'email' => $user->email, 'no_hp' => '0812'.str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
            'unit_kerja' => $unit,
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(array $extra): array
    {
        return array_merge([
            'nama' => 'Peserta Bidang',
            'nim' => '219900001',
            'email' => 'peserta@t.test',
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
