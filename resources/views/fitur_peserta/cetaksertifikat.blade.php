<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat Magang — {{ $nama }}</title>
    @include('layouts.favicon')
    <style>
        /* Sertifikat cetak: ukuran A4 landscape, warna solid agar stabil di PDF. */
        :root {
            --navy: #12295a;
            --navy-soft: #1e3a7a;
            --gold: #c19a2e;
            --gold-soft: #e6cf8b;
            --paper: #fffdf6;
            --ink: #22304a;
            --muted: #5b6a85;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        @page { size: A4 landscape; margin: 0; }

        body {
            background: #e8ebf2;
            font-family: Georgia, 'Times New Roman', serif;
            color: var(--ink);
            padding: 24px 12px 48px;
        }

        .toolbar {
            max-width: 1000px;
            margin: 0 auto 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .toolbar p { font-size: 13px; color: var(--muted); }

        .toolbar-actions { display: flex; gap: 10px; }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 0;
            border-radius: 10px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary { background: var(--navy); color: #fff; }
        .btn-primary:hover { background: var(--navy-soft); }
        .btn-ghost { background: #fff; color: var(--navy); border: 1px solid #d4dae8; }

        .sheet {
            width: 1000px;
            max-width: 100%;
            margin: 0 auto;
            background: var(--paper);
            box-shadow: 0 24px 60px rgba(18, 41, 90, 0.25);
        }

        .frame-outer {
            padding: 14px;
            border: 3px solid var(--navy);
            margin: 22px;
            background:
                linear-gradient(var(--paper), var(--paper)) padding-box;
            position: relative;
        }

        .frame-inner {
            border: 1px solid var(--gold);
            outline: 6px solid var(--gold-soft);
            outline-offset: 3px;
            padding: 44px 56px 36px;
            min-height: 620px;
            display: flex;
            flex-direction: column;
        }

        .corner {
            position: absolute;
            width: 34px;
            height: 34px;
            border: 3px solid var(--gold);
        }

        .corner-tl { top: 6px; left: 6px; border-right: 0; border-bottom: 0; }
        .corner-tr { top: 6px; right: 6px; border-left: 0; border-bottom: 0; }
        .corner-bl { bottom: 6px; left: 6px; border-right: 0; border-top: 0; }
        .corner-br { bottom: 6px; right: 6px; border-left: 0; border-top: 0; }

        .cert-header { text-align: center; margin-bottom: 26px; }

        .emblem {
            width: 84px;
            height: 84px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: #fff;
            color: var(--gold-soft);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            font-weight: bold;
            border: 3px solid var(--gold);
            box-shadow: 0 0 0 5px #fff, 0 0 0 7px var(--gold-soft);
        }

        .emblem img {
            width: 58px;
            height: 58px;
            object-fit: contain;
        }

        .issuer {
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 12px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--muted);
        }

        .issuer strong { display: block; font-size: 15px; letter-spacing: 2px; color: var(--navy); margin-top: 2px; }

        h1 {
            font-size: 46px;
            letter-spacing: 12px;
            color: var(--navy);
            text-transform: uppercase;
            margin: 18px 0 2px;
        }

        .cert-sub {
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 13px;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--gold);
            font-weight: 700;
        }

        .rule {
            width: 220px;
            height: 2px;
            margin: 14px auto 0;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .cert-body { flex: 1; }

        .statement {
            text-align: center;
            font-size: 15px;
            color: var(--muted);
            margin-bottom: 18px;
        }

        .recipient { text-align: center; margin-bottom: 20px; }

        .recipient .name {
            font-size: 38px;
            color: var(--navy);
            border-bottom: 2px solid var(--gold);
            display: inline-block;
            padding: 0 40px 8px;
            letter-spacing: 1px;
        }

        .recipient .ident {
            margin-top: 10px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 13px;
            color: var(--muted);
        }

        .recipient .ident b { color: var(--ink); font-weight: 600; }

        .description {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 24px;
            font-size: 15px;
            line-height: 1.7;
        }

        .achievement {
            display: flex;
            gap: 14px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .ach-card {
            min-width: 150px;
            border: 1px solid var(--gold-soft);
            background: #fff;
            border-radius: 10px;
            padding: 12px 18px;
            text-align: center;
        }

        .ach-card .value { font-size: 26px; font-weight: bold; color: var(--navy); }
        .ach-card .value small { font-size: 13px; color: var(--muted); font-weight: normal; }
        .ach-card .label {
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--muted);
            margin-top: 2px;
        }

        .criteria {
            width: 100%;
            max-width: 640px;
            margin: 0 auto 26px;
            border-collapse: collapse;
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 12px;
        }

        .criteria caption {
            caption-side: top;
            text-align: center;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--muted);
            padding-bottom: 6px;
        }

        .criteria th, .criteria td {
            border: 1px solid #e3d9bd;
            padding: 6px 12px;
        }

        .criteria th {
            background: var(--navy);
            color: #fff;
            font-weight: 600;
            text-align: left;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-size: 10px;
        }

        .criteria td:last-child, .criteria th:last-child { text-align: center; width: 90px; }
        .criteria tbody tr:nth-child(even) td { background: #faf6e9; }

        .sign-area {
            display: flex;
            justify-content: space-between;
            gap: 30px;
            margin-top: auto;
        }

        .sign-place {
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 60px;
        }

        .sign-block { text-align: center; min-width: 250px; }

        .sign-role {
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 4px;
        }

        .sign-space { height: 58px; }

        .sign-name { font-weight: bold; color: var(--navy); font-size: 15px; border-top: 1.5px solid var(--ink); padding-top: 6px; }
        .sign-name small { display: block; font-weight: normal; font-family: 'Segoe UI', system-ui, sans-serif; font-size: 11px; color: var(--muted); }

        .cert-footer {
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px dashed var(--gold-soft);
            display: flex;
            justify-content: space-between;
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 10px;
            color: var(--muted);
            letter-spacing: 0.5px;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { width: 100%; box-shadow: none; margin: 0; }
            .frame-outer { margin: 10mm; }
        }

        @media (max-width: 1040px) {
            .frame-inner { padding: 28px 22px; }
            h1 { font-size: 32px; letter-spacing: 6px; }
            .recipient .name { font-size: 26px; }
            .sign-area { flex-direction: column; }
        }

        @if (! empty($templateSertifikat))
        /* Template kustom dari admin: ornamen bawaan disembunyikan dan gambar dipakai sebagai latar. */
        .frame-outer { border: 0; padding: 0; margin: 22px; }
        .corner { display: none; }
        .frame-inner {
            border: 0;
            outline: 0;
            outline-offset: 0;
            background: url('{{ Storage::disk('public')->url($templateSertifikat) }}') center / cover no-repeat;
        }
        @endif
    </style>
</head>
<body>
    <div class="toolbar">
        <p>Pratinjau sertifikat — gunakan tombol Cetak untuk mencetak atau Unduh PDF untuk menyimpan berkas.</p>
        <div class="toolbar-actions">
            <a class="btn btn-ghost" href="{{ route('peserta.sertifikat') }}">Kembali</a>
            <button type="button" class="btn btn-ghost" onclick="window.print()">Cetak</button>
            <a class="btn btn-primary" href="{{ route('peserta.sertifikat.unduh') }}">Unduh PDF</a>
        </div>
    </div>

    <div class="sheet">
        <div class="frame-outer">
            <span class="corner corner-tl"></span>
            <span class="corner corner-tr"></span>
            <span class="corner corner-bl"></span>
            <span class="corner corner-br"></span>

            <div class="frame-inner">
                <header class="cert-header">
                    <div class="emblem" aria-hidden="true"><img src="{{ asset('images/kominfo-mark.png') }}" alt=""></div>
                    <p class="issuer">Kementerian Komunikasi dan Digital<strong id="issuer-line">MagangYuk - Pemerintah Provinsi Sumatera Utara</strong></p>
                    <h1>Sertifikat</h1>
                    <p class="cert-sub">Program Magang {{ $periodeNama }}</p>
                    <div class="rule"></div>
                </header>

                <div class="cert-body">
                    <p class="statement">Nomor: <b>{{ $nomor }}</b></p>

                    <p class="statement">Yang bertanda tangan di bawah menyatakan bahwa</p>

                    <div class="recipient">
                        <div class="name">{{ $nama }}</div>
                        <p class="ident">NIM <b>{{ $nim }}</b> &nbsp;•&nbsp; Program Studi <b>{{ $prodi }}</b> &nbsp;•&nbsp; <b>{{ $institusi }}</b></p>
                    </div>

                    <p class="description">
                        Telah menyelesaikan <b>Program Magang</b> pada bidang <b>{{ $bidang }}</b> di
                        <b>{{ $penempatan }}</b> selama periode <b>{{ $periodeRentang }}</b>,
                        serta memenuhi seluruh persyaratan pembelajaran program magang.
                    </p>

                    <div class="achievement">
                        <div class="ach-card">
                            <div class="value">{{ $skor }}<small>/100</small></div>
                            <div class="label">Nilai Akhir</div>
                        </div>
                        <div class="ach-card">
                            <div class="value">{{ $grade }}</div>
                            <div class="label">Predikat</div>
                        </div>
                        <div class="ach-card">
                            <div class="value">{{ $rataKriteria }}<small>/100</small></div>
                            <div class="label">Rata-rata Kriteria</div>
                        </div>
                        <div class="ach-card">
                            <div class="value">{{ $hadirPersen }}<small>%</small></div>
                            <div class="label">Kehadiran ({{ $hariHadir }} hari)</div>
                        </div>
                    </div>

                    @if ($rincian !== [])
                        <table class="criteria">
                            <caption>Rincian Penilaian Akhir (skala 0–100)</caption>
                            <thead>
                                <tr><th>Kriteria</th><th>Nilai</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($rincian as $r)
                                    <tr><td>{{ $r['nama'] }}</td><td>{{ $r['nilai'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <div class="sign-area">
                        <div class="sign-block">
                            <p class="sign-place">Medan, {{ $terbitPada->translatedFormat('j F Y') }}</p>
                            <p class="sign-role">Penguji</p>
                            <div class="sign-space"></div>
                            <p class="sign-name">{{ $penguji }}<small>NIP. {{ $pengujiNip }}</small></p>
                        </div>
                        <div class="sign-block">
                            <p class="sign-place" aria-hidden="true">&nbsp;</p>
                            <p class="sign-role">{{ $pejabatJabatan }}</p>
                            <div class="sign-space"></div>
                            <p class="sign-name">{{ $pejabat }}<small>NIP. {{ $pejabatNip }}</small></p>
                        </div>
                    </div>
                </div>

                <footer class="cert-footer">
                    <span>Dokumen ini diterbitkan otomatis oleh sistem MagangYuk.</span>
                    <span>Verifikasi keaslian: {{ $nomor }}</span>
                </footer>
            </div>
        </div>
    </div>
</body>
</html>
