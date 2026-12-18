<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\Institusi;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Import peserta (CSV/XLSX) dan ekspor CSV (peserta & log aktivitas).
 */
class ImportExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Institusi $institusi;

    private Periode $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create([
            'nama_lengkap' => 'Admin Impor',
            'role' => User::ROLE_ADMIN,
            'status' => 'aktif',
        ]);
        $this->institusi = Institusi::create([
            'kode' => 'ITU',
            'nama' => 'Universitas Uji',
            'singkat' => 'UU',
            'jenis' => 'Universitas',
            'kota' => 'Medan',
            'status' => 'aktif',
        ]);
        $this->periode = Periode::create([
            'kode' => 'PRD-1',
            'nama' => 'Periode Uji',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'aktif',
        ]);
        $this->actingAs($this->admin);
    }

    public function test_import_csv_menambahkan_peserta_valid_dan_mencatat_baris_gagal(): void
    {
        $header = ['nama', 'nim', 'email', 'hp', 'institusi', 'prodi', 'periode', 'status', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat'];
        $csv = $this->csv([
            $header,
            ['Peserta CSV Satu', '2201', 'CSV.Satu@Example.com', '0812-1234-5678', 'Universitas Uji', 'Teknik Informatika', 'PRD-1', 'aktif', '1271000000000123', 'Medan', '2002-03-04', 'P', 'Jl. Uji No. 1'],
            ['Peserta Gagal', '2202', 'bukan-email', '081212345000', 'Universitas Uji', 'Informatika', 'PRD-1', 'aktif', '1271000000000124', 'Medan', '2002-03-04', 'L', 'Jl. Gagal'],
            ['Peserta CSV Dua', '2203', 'csv.dua@example.com', '0812-1234-5679', 'Universitas Uji', 'Sistem Informasi', 'PRD-1', 'selesai', '1271000000000125', 'Binjai', '2001-05-06', 'L', 'Jl. Uji No. 2'],
        ]);

        $response = $this->post(route('admin.peserta.import'), [
            'file' => UploadedFile::fake()->createWithContent('peserta.csv', $csv),
        ]);

        $response->assertRedirect()->assertSessionHas('warning');
        $pesan = (string) session('warning');
        $this->assertStringContainsString('2 peserta ditambahkan', $pesan);
        $this->assertStringContainsString('baris 3', $pesan);

        $this->assertSame(2, User::where('role', User::ROLE_PESERTA)->count());
        $this->assertDatabaseMissing('users', ['email' => 'bukan-email']);

        $satu = User::where('email', 'csv.satu@example.com')->sole();
        $this->assertSame('Peserta CSV Satu', $satu->nama_lengkap);
        $this->assertSame('aktif', $satu->status);
        $this->assertTrue(Hash::check('magangyuk123', $satu->password));

        $diri = $satu->dataDiri;
        $this->assertNotNull($diri);
        $this->assertSame('1271000000000123', (string) $diri->nik);
        $this->assertStringEndsWith('81212345678', (string) $diri->no_hp);
        $this->assertSame('Medan', $diri->tempat_lahir);
        $this->assertSame('2002-03-04', $diri->tanggal_lahir?->format('Y-m-d'));
        $this->assertSame('P', $diri->jenis_kelamin);

        $magang = $satu->dataMagang;
        $this->assertNotNull($magang);
        $this->assertStringStartsWith('MKD-', (string) $magang->id_kode);
        $this->assertSame('2201', $magang->nis_nim);
        $this->assertSame('Universitas Uji', $magang->institusi);
        $this->assertSame('Teknik Informatika', $magang->prodi);
        $this->assertSame('Periode Uji', $magang->periode);

        $dua = User::where('email', 'csv.dua@example.com')->sole();
        $this->assertSame('selesai', $dua->status);
        $this->assertSame('selesai', $dua->dataMagang?->status);
    }

    public function test_import_txt_diterima_sebagai_csv(): void
    {
        $csv = $this->csv([
            ['nama', 'email', 'nim', 'institusi', 'periode'],
            ['Peserta TXT', 'peserta.txt@example.com', '2301', 'Universitas Uji', 'PRD-1'],
        ]);

        $this->post(route('admin.peserta.import'), [
            'file' => UploadedFile::fake()->createWithContent('peserta.txt', $csv),
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $user = User::where('email', 'peserta.txt@example.com')->sole();
        $this->assertSame('Peserta TXT', $user->nama_lengkap);
        $this->assertNotNull($user->dataDiri);
        $this->assertNotNull($user->dataMagang);
    }

    public function test_import_xlsx_mendukung_zip_stored_dan_deflate(): void
    {
        $header = ['nama', 'nim', 'email', 'hp', 'institusi', 'prodi', 'periode'];

        foreach ([0, 8] as $metode) {
            $email = $metode === 0 ? 'xlsx.stored@example.com' : 'xlsx.deflate@example.com';
            $rows = [
                $header,
                ['Peserta XLSX '.$metode, '230'.$metode, $email, '0812-5555-000'.$metode, 'Universitas Uji', 'Informatika', 'PRD-1'],
            ];

            $this->post(route('admin.peserta.import'), [
                'file' => UploadedFile::fake()->createWithContent('peserta-'.$metode.'.xlsx', $this->xlsx($rows, $metode)),
            ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

            $user = User::where('email', $email)->first();
            $this->assertNotNull($user, "Impor XLSX metode {$metode} gagal.");
            $this->assertSame('Peserta XLSX '.$metode, $user->nama_lengkap);
            $this->assertSame('230'.$metode, $user->dataMagang?->nis_nim);
            $this->assertNotNull($user->dataDiri);
        }
    }

    public function test_import_menolak_header_tanpa_nama_atau_email(): void
    {
        foreach ([
            [['foo', 'bar'], ['1', '2']],
            [['nama', 'nim'], ['Peserta Tanpa Email', '2401']],
        ] as $i => $rows) {
            $this->post(route('admin.peserta.import'), [
                'file' => UploadedFile::fake()->createWithContent("header-{$i}.csv", $this->csv($rows)),
            ])->assertRedirect()->assertSessionHas('error');
        }

        $this->assertSame(0, User::where('role', User::ROLE_PESERTA)->count());
    }

    public function test_import_menolak_xlsx_rusak_tanpa_error_server(): void
    {
        $this->post(route('admin.peserta.import'), [
            'file' => UploadedFile::fake()->createWithContent('rusak.xlsx', 'ini bukan berkas zip'),
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(0, User::where('role', User::ROLE_PESERTA)->count());
    }

    public function test_import_menolak_xls_dan_file_lebih_dari_lima_megabyte(): void
    {
        $this->post(route('admin.peserta.import'), [
            'file' => UploadedFile::fake()->createWithContent('data.xls', $this->csv([['nama', 'email'], ['A', 'a@example.com']])),
        ])->assertRedirect()->assertSessionHasErrors('file');

        $this->post(route('admin.peserta.import'), [
            'file' => UploadedFile::fake()->create('besar.csv', 6000, 'text/csv'),
        ])->assertRedirect()->assertSessionHasErrors('file');

        $this->assertSame(0, User::where('role', User::ROLE_PESERTA)->count());
    }

    public function test_export_peserta_menghasilkan_csv_dengan_bom_dan_header(): void
    {
        $peserta = User::factory()->create([
            'nama_lengkap' => 'Peserta Ekspor',
            'email' => 'ekspor@example.com',
            'role' => User::ROLE_PESERTA,
            'status' => 'aktif',
        ]);
        DataDiri::create([
            'user_id' => $peserta->id,
            'nik' => '1271000000000200',
            'nama_lengkap' => 'Peserta Ekspor',
            'tempat_lahir' => 'Medan',
            'tanggal_lahir' => '2001-01-01',
            'alamat' => 'Jl. Ekspor',
            'jenis_kelamin' => 'L',
            'email' => 'ekspor@example.com',
            'no_hp' => '081200000200',
        ]);
        DataMagang::create([
            'user_id' => $peserta->id,
            'id_kode' => 'MKD-2026-0200',
            'nis_nim' => '2200200',
            'institusi' => $this->institusi->nama,
            'institusi_id' => $this->institusi->id,
            'prodi' => 'Informatika',
            'penempatan' => 'Dinas Kominfo Sumut',
            'bidang' => DataMagang::daftarBidang()[0],
            'periode' => $this->periode->nama,
            'periode_id' => $this->periode->id,
            'status' => 'aktif',
        ]);

        $response = $this->post(route('admin.peserta.export'));
        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $isi = substr($csv, 3);
        $this->assertStringContainsString('ID Peserta', $isi);
        $this->assertStringContainsString('Nama', $isi);
        $this->assertStringContainsString('Kehadiran', $isi);
        $this->assertStringContainsString('Status', $isi);
        $this->assertStringContainsString('MKD-2026-0200', $isi);
        $this->assertStringContainsString('Peserta Ekspor', $isi);
        $this->assertStringContainsString('ekspor@example.com', $isi);
        $this->assertDatabaseHas('activity_log', ['aksi' => 'export_peserta']);
    }

    public function test_export_log_menghasilkan_csv_log_aktivitas(): void
    {
        ActivityLog::create([
            'user_id' => $this->admin->id,
            'role' => User::ROLE_ADMIN,
            'aksi' => 'login',
            'deskripsi' => 'Login uji coba dari test',
            'ip' => '127.0.0.1',
        ]);

        $response = $this->post(route('admin.feature.export-log'));
        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $isi = substr($csv, 3);
        $this->assertStringContainsString('Waktu,User,Role', $isi);
        $this->assertStringContainsString('Label Aksi', $isi);
        $this->assertStringContainsString('Aksi (mentah)', $isi);
        $this->assertStringContainsString('Admin Impor', $isi);
        $this->assertStringContainsString('Login uji coba dari test', $isi);
        $this->assertStringContainsString('export_log', $isi);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function csv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }
        rewind($handle);
        $isi = stream_get_contents($handle);
        fclose($handle);

        return is_string($isi) ? $isi : '';
    }

    /**
     * Bangun XLSX minimal (sharedStrings + sheet1) di dalam ZIP buatan sendiri.
     *
     * @param  list<list<string>>  $rows
     */
    private function xlsx(array $rows, int $method = 8): string
    {
        $shared = [];
        $indeks = [];
        $sheetRows = '';

        foreach ($rows as $r => $row) {
            $cells = '';
            foreach ($row as $c => $nilai) {
                $nilai = (string) $nilai;
                if (! isset($indeks[$nilai])) {
                    $indeks[$nilai] = count($shared);
                    $shared[] = $nilai;
                }
                $ref = chr(65 + $c).($r + 1);
                $cells .= '<c r="'.$ref.'" t="s"><v>'.$indeks[$nilai].'</v></c>';
            }
            $sheetRows .= '<row r="'.($r + 1).'">'.$cells.'</row>';
        }

        $sst = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($shared).'" uniqueCount="'.count($shared).'">';
        foreach ($shared as $teks) {
            $sst .= '<si><t>'.htmlspecialchars($teks, ENT_XML1).'</t></si>';
        }
        $sst .= '</sst>';

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .$sheetRows
            .'</sheetData></worksheet>';

        return $this->zip([
            '[Content_Types].xml' => '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>',
            'xl/sharedStrings.xml' => $sst,
            'xl/worksheets/sheet1.xml' => $sheet,
        ], $method);
    }

    /**
     * Penulis ZIP pure-PHP (metode 0 = stored, 8 = deflate).
     *
     * @param  array<string, string>  $entri
     */
    private function zip(array $entri, int $method = 8): string
    {
        $data = '';
        $central = '';
        $jumlah = count($entri);
        $offset = 0;

        foreach ($entri as $nama => $isi) {
            $terkompresi = $method === 8 ? gzdeflate($isi) : $isi;
            $metodeEntri = $method;
            if (! is_string($terkompresi)) {
                $terkompresi = $isi;
                $metodeEntri = 0;
            }

            $crc = crc32($isi);
            $ukuran = strlen($terkompresi);
            $asli = strlen($isi);
            $namaLen = strlen($nama);

            $local = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                $metodeEntri,
                0,
                0,
                $crc,
                $ukuran,
                $asli,
                $namaLen,
                0,
            ).$nama.$terkompresi;

            $central .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                $metodeEntri,
                0,
                0,
                $crc,
                $ukuran,
                $asli,
                $namaLen,
                0,
                0,
                0,
                0,
                0,
                $offset,
            ).$nama;

            $data .= $local;
            $offset += strlen($local);
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $jumlah,
            $jumlah,
            strlen($central),
            strlen($data),
            0,
        );

        return $data.$central.$eocd;
    }
}
