<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\DataMagang;
use App\Models\Laporan;
use App\Models\Penilaian;
use App\Models\Sertifikat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SeederSertifikatBelumDinilaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_intan_selesai_tanpa_nilai_dan_sertifikatnya_terbit(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 09:00:00'));
        $this->withoutVite();
        $this->seed();

        $intan = User::where('email', 'intan.maharani@magangyuk.test')->firstOrFail();
        $kode = $intan->dataMagang->id_kode;

        // Absensi & laporan harian dummy terbentuk dengan penanda sumber.
        $this->assertGreaterThan(0, Absensi::where('user_id', $intan->id)->where('sumber', 'dummy')->count());
        $this->assertGreaterThan(0, Laporan::where('user_id', $intan->id)->harian()->count());
        $this->assertSame(
            0,
            Laporan::where('user_id', $intan->id)->harian()->where('sumber', '!=', 'dummy')->count()
        );

        // Seed ulang tidak boleh menabrak unique constraint id_kode walau urutan
        // spec berubah (kasus peserta baru disisipkan di tengah daftar).
        $before = DataMagang::count();
        $this->seed();
        $this->assertSame($kode, $intan->fresh()->dataMagang->id_kode);
        $this->assertSame($before, DataMagang::count());
        $this->assertNotNull($intan->dataMagang?->penguji_id, 'penguji harus tetap ditugaskan');
        $this->assertSame(0, Penilaian::where('peserta_id', $intan->id)->count());

        $sertifikat = Sertifikat::where('user_id', $intan->id)->firstOrFail();
        $this->assertSame('terbit', $sertifikat->status);
        $this->assertSame(100, (int) $sertifikat->progress);

        $this->actingAs($intan);
        $this->get(route('peserta.sertifikat'))->assertOk()->assertSee('100%');
        $this->get(route('peserta.sertifikat.cetak'))
            ->assertOk()
            ->assertSee('Intan Maharani')
            ->assertSee('0<small>/100</small>', false);
    }
}
