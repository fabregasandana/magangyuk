# Briefing Presentasi Frontend — Magang Komdigi 2026

Dokumen ini membagi penjelasan frontend per halaman, agar tiap anggota tim tahu persis apa yang akan dipresentasikan. Backend dipresentasikan oleh ketua tim; dokumen ini khusus sisi frontend ( Blade, CSS, JS, interaksi UI ).

---

## 0. Konteks Bersama (dibaca semua presenter)

Sebelum masuk ke halaman masing-masing, satu orang membuka dengan gambaran stack frontend secara umum:

- **Templating:** Blade Laravel. Setiap halaman server-rendered, data dikirim controller langsung ke view (bukan SPA, bukan fetch API untuk data utama).
- **Styling:** Tailwind CSS v4 (`@tailwindcss/vite`) + CSS kustom per area: `app.css`, `landing.css`, `login.css`, `peserta.css`, `pembimbing.css`, `admin.css`. Dibangun dengan **Vite** via `laravel-vite-plugin`, tiap area punya entry CSS+JS sendiri.
- **Interaktivitas:** **Alpine.js v3** (+ plugin collapse) untuk state UI: command palette, dropdown, tab dashboard, filter, checklist, toast/notifikasi. Aturan proyek: tidak ada inline handler — semua lewat `addEventListener` + delegasi event + atribut `data-action` (lihat `resources/js/peserta.js`, `pembimbing.js`, `admin.js`).
- **Animasi:** **Anime.js v4** dan **GSAP v3** — split text, stagger reveal, scroll trigger, parallax, draw line. Ada `prefers-reduced-motion` untuk mematikan animasi bagi pengguna yang membutuhkannya.
- **Grafik:** **ApexCharts** — semua grafik dashboard dibuat lewat `resources/js/charts.js` yang membaca konfigurasi JSON dari atribut `data-chart` di Blade. Ada penanganan "data belum ada", format angka Indonesia (`Intl.NumberFormat id-ID`), dan warna status konsisten (hijau=selesai, kuning=cukup, merah=perlu perbaikan).
- **Ikon:** **Lucide** (`data-lucide`), dirender saat halaman dimuat.
- **Tema gelap/terang:** `layouts/theme-init.blade.php` — skrip kecil yang berjalan *sebelum* CSS di-paint, membaca `localStorage` (`komdigi-theme`), sehingga tidak ada "kedip" putih saat reload (no FOUC). Toggle tersedia di header semua halaman.
- **Aksesibilitas (a11y):** semua halaman berbahasa Indonesia (`lang="id"`), skip-link ke konten/form, `aria-label`/`aria-labelledby` pada section, `aria-live` pada status dinamis (countdown, toast), `role="progressbar"` dengan `aria-valuenow` yang di-update JS, tombol dengan `aria-pressed` (contoh: show/hide password).
- **Layout sistem:** tiap role punya layout sendiri — `layouts/dashboardUser.blade.php` (peserta), `layouts/pembimbing.blade.php` (pembimbing & penguji), `layouts/admin.blade.php` (admin). Ketiganya berbagi pola yang sama: sidebar (bisa di-collapse, preferensi disimpan di localStorage) + topbar header + bottom navigation khusus mobile (`layouts/*/bottomnav.blade.php`).

**Istilah yang sering ditanya penguji:**
- *Kenapa tidak React/Vue?* → Aplikasi ini server-driven; Blade + Alpine memberi interaktivitas cukup tanpa biaya build SPA dan tetap SEO-friendly untuk halaman publik.
- *Kenapa CSS terpisah per role?* → Code-splitting via Vite: peserta tidak mengunduh CSS/JS admin, halaman lebih ringan.

---

## 1. Landing Page (publik) — `resources/views/index.blade.php`

**Controller:** `LandingController@index` (route `/`, tanpa login).

### Struktur sections (urutan scroll)
1. **Hero** (`landing-hero`) — headline "Belajar hari ini. Berkontribusi untuk esok." dengan efek **split-text** (huruf/kata muncul berurutan, Anime.js). Ilustrasi dashboard mini ("Selamat pagi, Rani.") sebagai preview produk.
2. **Periode magang** (`landing-period`) — **countdown live** hari/jam/menit/detik + bar progres periode. Logikanya di `resources/js/landing.js`: tanggal awal/akhir hardcoded WIB (`2026-10-01` s/d `2026-12-19`) memakai offset `+07:00` sehingga konsisten di semua timezone pengunjung. Status "sedang berlangsung / akan dimulai / selesai" memakai `aria-live="polite"`.
3. **Tentang / "Satu ruang. Tiga peran."** (`#tentang`) — kartu fitur dengan efek **spotlight + tilt** (`data-spotlight`, `data-tilt`): kartu mengikuti posisi kursor.
4. **Alur "Empat tahap berarti"** (`#alur`) — timeline alur magang, animasi **draw/stagger saat masuk viewport** (scroll trigger).
5. **Kegiatan terbaru** (`#kegiatan`) — diisi dari **CMS admin** (postingan kegiatan), bukan teks statis. Ini poin penting: konten landing dikelola dari dashboard admin.
6. **Galeri dokumentasi** (`#dokumentasi`) — grid momen/foto, juga dari CMS, dengan reveal animation.
7. **CTA penutup** — ajakan "Sudah mencatat kegiatan hari ini?" + tombol login.

### Yang bisa ditunjukkan/di-demo
- Scroll pelan sambil jelaskan tiap section muncul dengan animasi (GSAP/Anime scroll trigger + parallax).
- Countdown yang berdetak real-time.
- Background WebGL/canvas (`animations/webgl.js`, `canvas.js`) — gradien/partikel yang di-render GPU, otomatis nonaktif jika `prefers-reduced-motion`.
- Responsif: desktop → mobile, tekankan bottom-nav tidak dipakai di landing (murni konten).

### Kemungkinan pertanyaan penguji
- *Data kegiatan dari mana?* → Tabel CMS (`CmsSeeder`/modul CMS admin), jadi tim bisa update tanpa sentuh kode.
- *Kalau JavaScript dimatikan?* → Konten tetap terbaca (progressive enhancement); hanya countdown & animasi yang hilang.

---

## 2. Halaman Login — `resources/views/auth/login.blade.php`

- **Dua panel:** kiri form (gaya WeStud: field pill, CTA gradient), kanan visual branding.
- **Validasi role saat login:** satu form untuk semua akun; backend mengarahkan sesuai role (peserta → `/dashboard`, pembimbing/penguji → `/dashboardpembimbing`, admin → `/admin`). Frontend menampilkan error validasi Laravel di bawah field.
- **Fitur micro-UX** (`resources/js/login.js`):
  - Toggle show/hide password dengan `aria-pressed` dan penggantian ikon mata.
  - **Submit feedback:** tombol berubah loading + `aria-busy` + disabled saat form dikirim (mencegah double-submit), dan dipulihkan jika pengguna kembali via tombol back browser (`pageshow` + bfcache).
  - Skip-link "Lewati ke formulir masuk" untuk keyboard/screen-reader.
- Animasi headline split-text, konsisten dengan landing.

---

## 3. Halaman Peserta — layout `dashboardUser.blade.php`, folder `fitur_peserta/`

Satu orang bisa mengambil area ini penuh karena paling banyak halamannya (7 halaman + dashboard).

### 3.1 Dashboard (`dashboard/user.blade.php`)
- **Absensi Hari Ini:** kartu status (Hadir/Terlambat/Belum) + tombol absen; panel **Area Absensi** menampilkan radius (mis. 2.000 m) — verifikasi lokasi & selfie diproses server-side.
- **Target Hari Ini:** checklist interaktif berbasis Alpine (`x-data="checklist(...)"`), tersimpan di localStorage (`komdigi-peserta-target`).
- **Statistik counter** (`data-counter`): kehadiran, skor kinerja, status magang, total laporan — angka "naik" saat muncul via animasi.
- **Grafik Perkembangan:** ApexCharts area/line mingguan; data di-embed Blade sebagai JSON di `data-chart`.
- **Kartu Penilaian Pembimbing, Sertifikat, Detail Magang.**

### 3.2 Absensi (`fitur_peserta/absensi.blade.php`)
- Dua kartu besar: **Absen Masuk** & **Absen Pulang** — syarat: selfie + lokasi dalam radius (info radius & syarat ditampilkan UI).
- **Modal konfirmasi** (`#modal-title`) dengan state "Lokasi terverifikasi · Dalam radius X".
- Riwayat absensi minggu ini di bawahnya.

### 3.3 Laporan Harian (`laporanharian.blade.php`) + Laporan Mingguan (`laporan.blade.php`)
- Harian: daftar laporan per tanggal bersifat **read-only** untuk peserta (ada kartu penjelasan "Mengapa hanya bisa melihat?" — input harian lewat sistem lain/otomatis).
- Mingguan: checklist + laporan mingguan terakhir.
- `peserta.js`: filter, auto-submit select periode/tanggal, flash message auto-dismiss.

### 3.4 Riwayat (`riwayat.blade.php`)
- Daftar kehadiran dengan **filter** (semua/hadir/izin/terlambat) sisi-klien via `initRiwayatFilter()`.

### 3.5 Grafik (`grafik.blade.php`)
- Tren kehadiran mingguan (ApexCharts) + ringkasan + tabel detail mingguan.

### 3.6 Penilaian (`penilaian.blade.php`)
- **Read-only:** komentar pembimbing + riwayat penilaian. Peserta melihat, tidak mengubah.

### 3.7 Sertifikat (`sertifikat.blade.php`) + Cetak (`cetaksertifikat.blade.php`)
- Halaman status: **syarat penerbitan** (checklist terpenuhi/belum), nilai yang tercetak, info sertifikat.
- **Cetak:** halaman khusus bergaya print — layout sertifikat A4 landscape, tombol cetak memanggil `window.print()`, CSS `@media print` menyembunyikan UI lain.

### 3.8 Profil (`profil.blade.php`)
- Data pribadi, data magang, **keamanan akun** (ganti password via `POST /profil/password`).
- Mobile: navigasi bawah (`bottomnav`) memudahkan pindah menu.

---

## 4. Halaman Pembimbing — layout `pembimbing.blade.php`, folder `fitur_pembimbing/`

Penting dipahami presenter: **pembimbing & penguji memakai dashboard & layout yang sama**; yang berbeda hanya **isi sidebar menu** berdasarkan role (penguji dapat menu Penilaian, pembimbing tidak). Ini didesain agar tidak duplikasi view.

### 4.1 Dashboard (`dashboard/pembimbing.blade.php`)
- 4 kartu statistik ber-animasi counter: jumlah peserta bimbingan, laporan harian, peserta perlu perhatian, rata-rata skor.
- **Laporan Harian Terbaru** (stream dari peserta asuh).
- **Grafik Ringkasan Performa** — nilai akhir per peserta (ApexCharts).
- **Peserta Perlu Perhatian** — daftar dipanggil otomatis oleh backend (status memunculkan kartu merah).
- **Fokus Bimbingan** — pengingat tugas mentor.
- **Daftar Peserta Bimbingan** dengan pencarian + filter status **live sisi-klien** (Alpine, `x-data` di view): ketik langsung tersaring tanpa reload.

### 4.2 Peserta & Detail Peserta (`peserta.blade.php`, `detailpeserta.blade.php`)
- Halaman daftar: filter cari/status/periode/urut (`initFilterPeserta()` di `pembimbing.js`).
- Detail per peserta (`/detailpeserta/{id}`): profil, kehadiran, laporan, nilai — dipakai pembimbing untuk drill-down.

### 4.3 Absensi (`absensi.blade.php`)
- Monitoring kehadiran peserta bimbingan, filter per bulan (`initFilterAbsensi()`).

### 4.4 Laporan Bimbingan (`laporanbimbingan.blade.php`)
- Log aktivitas bimbingan; pembimbing bisa mencatat. Filter periode/status (`initFilterLaporan()`).

### 4.5 Profile (`profile.blade.php`)
- Edit profil + ganti password (form `POST /profile`, `POST /profile/password`).

---

## 5. Halaman Penguji — view `fitur_pembimbing/penilaianpeserta.blade.php`

**Route khusus:** `/penilaianpeserta` dengan middleware `role:penguji` — pembimbing login tidak akan melihat menu ini.

Yang dijelaskan presenter:
- **Pemilih peserta** (`initPesertaSelector()` di `pembimbing.js`): dropdown/pilih peserta → form penilaian ikut berganti (metode change event, tetap server-rendered per peserta).
- **Form Penilaian Akhir:** kriteria penilaian (diambil dari konfigurasi yang dikelola admin di menu Kelola Penilaian) + skor per kriteria + komentar → `POST /penilaianpeserta`.
- UX: total skor & kategori muncul otomatis; validasi input skor di sisi browser + server.
- Kaitkan dengan demo backend: bobot kriteria bisa diubah admin, form penguji otomatis menyesuaikan — bukti sistem penilaian dinamis.

---

## 6. Halaman Admin — layout `admin.blade.php`, folder `fitur_admin/`

Area terbesar; cocok untuk 1 presenter yang kuat. Layout admin memakai `app-shell` dengan **command palette (Ctrl/Cmd+K)** berbasis Alpine + sidebar collapsible (state `data-sidebar-collapse*` tersimpan di localStorage), flash/toast, dan modal generik (`modal-delete.blade.php`, `row-actions.blade.php`).

### 6.1 Dashboard (`dashboard/admin.blade.php`)
- 4 stat: akun terdaftar, login hari ini, total aktivitas, konten aktif.
- **Grafik Aktivitas Login 14 Hari** + **Grafik Akun per Role** (ApexCharts, data JSON dari controller).
- **Aktivitas Sistem Terbaru** (activity log) + **Info Platform**.

### 6.2 Manajemen Peserta (`manajemenpeserta.blade.php`)
- Tabel peserta: cari, pagination, aksi baris (edit/aktif-nonaktifkan/hapus via modal konfirmasi `data-modal-form`).
- **Tambah/edit lewat modal** (`POST admin/peserta/store|update`).
- **Assign pembimbing/penguji** (`assign` + partial `penilai-rows` live update).
- **Import (upload file, `enctype multipart`)** & **Export** (`admin/peserta/import|export`) — tampilkan form-nya, jelaskan round-trip data.

### 6.3 Manajemen Penilai (`manajemenpenilai.blade.php` + partials)
- Kelola akun pembimbing & penguji: tambah/edit/toggle/hapus, assign/unassign ke peserta (`pembimbing.assign/unassign`, `penguji.assign/unassign`).
- Partial `penilai-rows` + `penilai-pagination`: teknik **partial response** agar update tabel tidak reload penuh.

### 6.4 Kelola Penilaian (`kelolapenilaian.blade.php`)
- **Kriteria penilaian dinamis:** tambah/hapus kriteria + bobot (`kriteria/store`, `kriteria/delete`) — sumber data form penguji.
- **Override nilai** oleh admin (`penilaian/override`) untuk koreksi manual.

### 6.5 CMS (`cms.blade.php` — view terbesar, ±1300 baris)
- Lima grup konten yang **langsung tampil di landing page**: Kegiatan Publik, Galeri Dokumentasi, Profil Tim & Anggota, Halaman Statis, Pengumuman & Banner.
- Tiap grup: form tambah + daftar + hapus. Ini "jembatan" presentasi frontend: ubah konten di admin → refresh landing → konten berubah.

### 6.6 Fitur Pendukung (`featurependukung.blade.php`)
- Pengaturan sistem (`pengaturan/store`) mis. radius absensi, dan **log aktivitas** + **export log** (`feature/export-log`).

---

## 7. Pembagian Presenter yang Disarankan (3 orang)

| Presenter | Membawakan | Perkiraan durasi |
|---|---|---|
| **A** | Stack frontend singkat (§0) → Landing page (§1) → Login (§2) → Admin CMS (§6.5) sebagai cerita "konten landing dikelola admin" | ± 1/3 waktu |
| **B** | Dashboard + seluruh halaman Peserta (§3) → Penilaian sisi peserta (§3.6) → Sertifikat & cetak (§3.7) | ± 1/3 waktu |
| **C** | Dashboard & halaman Pembimbing (§4) → Penguji + form penilaian akhir (§5) → Admin: dashboard, manajemen peserta/penilai, kelola penilaian, fitur pendukung (§6) | ± 1/3 waktu |

Alternatif lebih seimbang: pindahkan seluruh §6 (Admin) ke presenter A setelah landing+login, dan presenter C hanya pembimbing+penguji+penutup. Pilih sesuai kekuatan masing-masing.

## 8. Tips Demo

1. Siapkan 3 akun login (peserta, penguji/pembimbing, admin) dan buka di tab berbeda sebelum presentasi — jangan login ulang di depan penguji.
2. Urutan demo alur cerita: Landing → Login peserta → absensi & laporan → Login pembimbing pantau → Login penguji nilai → Login admin override & CMS → kembali ke Landing (konten berubah).
3. Tunjukkan **dark mode toggle** sekali di awal — cepat, terlihat, dan menjawab soal konsistensi UI.
4. Tunjukkan **Ctrl+K command palette** di admin sebagai aksen "polish".
5. Untuk animasi, scroll pelan di landing; jangan lewatkan countdown (biasanya ditanya "datanya dari mana" → jawab: konstanta tanggal + JS, status dari waktu server WIB).
6. Jika ditanya kenapa beberapa halaman read-only (laporan harian, penilaian peserta) → jawab: keputusan desain peran (peserta memantau, pembimbing/penguji menilai).
