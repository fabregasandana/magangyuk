# Naskah Presentasi FRONTEND (gaya bahasa mahasiswa) — Magang Komdigi 2026

**Aturan main naskah ini:**

Teman-teman presenter **hanya menjelaskan sisi frontend**: apa yang terlihat, layout-nya, interaksi dan animasinya, keputusan desain, tampilan di HP, dan aksesibilitas. Setiap kali pembicaraan menyentuh **cara kerja fitur** (data dari mana, aturan main, alur bisnis), ucapkan kalimat serahan lalu lanjut — mekanismenya dijelaskan oleh ketua tim.

Kalimat serahan, pilih salah satu:
- *"Nah, buat cara kerja fiturnya, nanti saya serahkan ke ketua tim saya ya."*
- *"Yang bagian logikanya nanti dijelaskan sama [nama], dia yang ngerjain backend-nya."*

Kalau ditanya hal yang bukan wilayah frontend pas Tanya-Jawab:
> *"Wah, kalau yang itu kebetulan dikerjakan sama [nama] mas/pak, biar dia yang jawab supaya lebih akurat."*

---

## PEMBUKA — GAMBARAN FRONTEND (salah satu presenter, ±1 menit)

> "Oke, dari sisi frontend, website ini ada lima bagian tampilan: **landing page buat publik, halaman login, terus halaman peserta, halaman pembimbing sama penguji, dan halaman admin**. Yang empat belakang itu harus login dulu, dan tampilannya beda-beda sesuai perannya.
>
> Satu hal dulu: seluruh website ini pakai **Bahasa Indonesia** — menunya, tombolnya, pesan errornya, bahkan format tanggal dan angkanya.
>
> Ada empat hal yang akan sering teman-teman dan dewan penguji lihat di semua halaman:
>
> **Pertama, konsisten.** Semua halaman dari login ke atas polanya sama: **sidebar** di kiri yang bisa di-collapse, **header** di atas ada pencarian, sama profil. Kalau dibuka di HP, sidebar-nya berubah jadi **bottom navigation** kayak aplikasi mobile biasa.
>
> **Kedua, dark mode.** Hampir semua halaman ada tombol ganti tema di header. Gantinya halus, dan pilihan temanya disimpan di browser — pas balik lagi, temanya masih sama, dan halamannya nggak 'kedip' putih sebentar kayak website pada umumnya.
>
> **Ketiga, aksesibilitas.** Kita usahakan halamannya ramah buat screen reader: tiap bagian dikasih label, animasi otomatis berhenti kalau usernya aktifkan reduce motion, dan juga ada beberapa shortcut untuk mempermudah.
>
> **Keempat, ringan.** Tiap halaman cuma load CSS sama JS yang dibutuhkan aja.
>
> Untuk tech-nya singkatnya: Tailwind CSS dengan gaya kustom per area, Anime.js sama GSAP buat animasi, ApexCharts buat semua grafik, dan ikon dari Lucide."

`[DEMO singkat: klik toggle dark mode sekali, lalu collapse sidebar]`

---

## PRESENTER A — LANDING PAGE & LOGIN

### 1. Kesan keseluruhan landing

> "Yang pertama, **landing page**. Ini halaman publik, bisa dibuka siapa aja tanpa login, jadi kita desainnya bener-bener kayak halaman promosi produk.
>
> Kesannya: **bersih dan lega** — warna biru khas Komdigi jadi aksen, font-nya menggunakan Plus Jakarta Sans, kartunya rounded semua dengan efek glass yg halus. Halamannya panjang, tapi kita bagi jadi beberapa section, dan tiap section **munculnya pas di-scroll**.

`[DEMO: scroll dari atas ke bawah PELAN; biarkan animasinya jalan]`

### 2. Hero

> "Bagian paling atas, hero. Judul besarnya pakai **animasi split text** dari Anime.js.
>
> Di bawahnya ada **mockup dashboard mini** — contoh sebagian dari tampilan aplikasinya. Ini trik yang dipake produk-produk modern: orang disuruh lihat dulu kayak gimana isinya, baru disuruh login."

### 4. Kartu peran dan alur

> "Lanjut ke section 'Satu ruang, tiga peran'. Kartunya punya dua efek yang kerasa pas di-hover: **spotlight yang ngikutin kursor** sama **tilt 3D tipis** — kayak kartunya beneran fisik gitu.
>
> Terus bagian alur 'empat tahap', kita bikin bentuknya **timeline** yang tiap tahapnya muncul berurutan pas section-nya masuk viewport, lengkap dengan garis yang kayak 'digambar' — itu efeknya GSAP.
>
> Di belakang hero juga ada **background WebGL** — gradien yang di-render pakai GPU, gerak pelan ngikutin kursor. Kalau perangkatnya set ke reduce motion, background-nya otomatis ganti versi simpel.
>

`[DEMO: hover kartunya biar tilt & spotlight-nya kelihatan]`

### 5. Kegiatan, galeri, penutup

> "Dua section konten terakhir — kegiatan terbaru sama galeri dokumentasi — tampilannya **grid kartu dan mosaik foto** yang rapi, animasi masuknya fade-up bertingkat. Foto galerinya kalau di-hover zoom tipis.
>
> Dari sisi frontend yang bisa saya bilang: kartu-kartu ini **bukan yang kita tulis manual di kodenya** — HTML-nya dirender otomatis dari data di database. Jadi kalau ada kegiatan baru, tampilan landingnya ikut berubah tanpa kita sentuh frontend-nya sama sekali. Mekanismenya gimana, nanti dijelaskan ketua tim.
>
> Halaman ditutup section CTA sama footer. Di HP, semua section ini numpuk vertikal rapi — nggak ada yang kepotong atau harus geser-geser ke samping."

`[Handover: mekanisme konten CMS → landing]`

### 6. Login

> "Halaman login kita bagi dua panel: kiri form-nya, kanan area branding. Kalau di HP, panel kanannya turun ke bawah, form-nya yang naik ke atas.
>
> Ada beberapa detail UX yang kita pasang di sini:
> - Input password ada **tombol mata** buat show/hide, statusnya juga kebaca sama screen reader.
> - Pas tombol masuk ditekan, tombolnya masuk ke **loading state terus disable** — usernya langsung tahu prosesnya jalan, dan nggak bisa klik dobel.
> - Kalau login gagal, pesan error-nya muncul **di bawah field yang bersangkutan**, bukan alert popup.
> - Judul 'Selamat datang kembali' pakai split text lagi biar nyambung sama feel landing page.
>
> Habis login, usernya diarahkan ke halaman yang beda-beda tergantung role-nya — peserta ke mana, pembimbing ke mana, admin ke mana. Logika routing per role itu urusan backend, nanti dijawab ketua tim."

---

## PRESENTER B — AREA PESERTA

### 1. Kerangka halaman peserta

> "Semua halaman peserta itu dibungkus satu layout: **sidebar** yang bisa dikecilin jadi icon doang, header dengan search, terus di layar HP berubah jadi **bottom nav**. Ini penting karena anak magang itu kebanyakan lebih sering buka HP daripada laptop — jadi kita pastiin semuanya bisa dipakai full dari HP.
>
> Di dalam area ini stylernya konsisten: **glass card** dengan shadow lembut, radius seragam, satu warna aksen buat semua tombol utama. Intinya halaman peserta itu: **bersih, ramah, dan sama rasanya di halaman mana pun**.
>
> Oh iya, tiap halaman juga dikasih **title yang beda-beda** — jadi kalau ada belasan tab kebuka, tab-nya masih bisa dibedakan dari judulnya aja."

### 2. Dashboard peserta

`[DEMO: dashboard peserta, arahkan kursor pelan ke tiap kartu]`

> "Dashboard peserta itu 'ringkasan hari ini', kita susun ngikutin cara orang scan layar:
>
> Kiri atas, **kartu absensi hari ini** — itu aksi pertama yang harus paling kelihatan. Sebelahnya **checklist target harian** yang bisa dicentang. Itu jalan di Alpine.js — pas dicentang langsung coret dan berubah warnanya, nggak reload. Yang kita centang juga nyimpan ke localStorage, jadi kalau halaman di-refresh ceklisnya nggak ilang.
>
> Terus ada baris **kartu statistik** — hadir, skor, status, laporan — angkanya **naik dari nol ke nilai asli** pas pertama muncul. Kecil sih, tapi bikin halamannya kerasa hidup.
>
> Untuk grafik, ada **grafik area perkembangan mingguan** pakai ApexCharts — ada tooltip pas di-hover, legenda bisa diklik buat hide garisnya.
>
> Catatan frontend: semua grafik di website ini digambar pakai **satu helper yang sama**. Kalau kita mau ganti warna atau style grafik, cukup ubah di satu file, semua grafik di semua dashboard langsung ikut berubah."

### 3. Absensi

> "Halaman absensi, dua kartu gede di atas: **Absen Masuk** dan **Absen Pulang** — warna dan ikonnya beda biar nggak ketuker. Di bawahnya ada kartu info **area absensi sama radiusnya**, dan kartu **syarat absensi** — selfie dan lokasi — yang kita tulis terang-terangan di UI, biar user tahu dia bakal dimintain apa sebelum pencet tombol.
>
> Pas tombol ditekan, yang muncul **modal** buat konfirmasi, ada info lokasinya udah sesuai atau belum. Ini murni UX: biar nggak ada yang absen karena salah pencet. Riwayat minggu ini ada di bawah, daftar biasa tapi tiap status dikasih warna — ijo, kuning, biru.
>
> Gimana sistemnya mastiin lokasi dan selfie-nya bener — itu backend, nanti ketua tim yang jelasin."

`[Handover: mekanisme verifikasi lokasi/selfie]`

### 4. Laporan harian & mingguan

> "Laporan harian bentuknya **list kartu per tanggal**, ada badge statusnya. Di halaman ini kita pasang kartu 'kenapa cuma bisa lihat?' — soalnya peserta emang read-only di sini, dan daripada usernya bingung nanya 'kok nggak bisa edit', mending kita jawab langsung di halaman-nya.
>
> Laporan mingguan isinya checklist sama kartu laporan minggu terakhir. Dropdown periodenya **auto-submit pas diganti** — nggak usah pencet tombol 'terapkan' lagi.
>
> Alur isi laporan dan validasinya gimana, nanti dijelaskan ketua tim."

`[Handover: alur validasi laporan]`

### 5. Riwayat, grafik, penilaian

> "Tiga halaman pendukung peserta:
>
> **Riwayat kehadiran**: tabel dengan **button filter** — semua, hadir, telat, izin. Diklik, daftar datanya langsung nge-filter di tempat tanpa reload, ada animasi pas barisnya muncul.
>
> **Grafik**: satu grafik tren kehadiran gede, disamping kartu ringkasan dan tabel detail mingguan — datanya sama, kita kasih dua cara bacanya: visual buat gambaran, tabel buat angka pastinya.
>
> **Penilaian**: daftar nilai per kriteria sama komentar pembimbing, read-only. Kartunya dikasih **color badge nilai** — yang bagus sama yang perlu perbaikan langsung keliatan bedanya dari jauh.
>
> Nilainya dihitung gimana? Itu ranah backend."

`[Handover: perhitungan skor & penilaian]`

### 6. Sertifikat & cetak

> "Nah ini yang paling seru dari sisi desain. Halaman sertifikat nunjukin **checklist syarat** — mana yang udah centang ijo, mana yang belum — terus tabel nilai yang bakal tercetak, plus info sertifikatnya.
>
> Kalau sertifikatnya udah terbit, ada tombol cetak yang ngarahin ke **halaman sertifikat beneran**: kertasnya landscape, ada logo gede, nama, nilai, tanggal — formatnya kayak piagam beneran. Ini kita bikin pakai **print CSS**: pas user pencet Ctrl P, yang tercetak cuma sertifikatnya doang — sidebar, header, tombol semua kita sembunyiin di hasil cetaknya. Jadi yang keluar beneran dokumen, bukan screenshot website.
>
> Kapan sertifikatnya boleh terbit dan siapa yang generate, itu backend."

`[Handover: syarat & penerbitan sertifikat]`

### 7. Profil

> "Halaman profil: kartu identitas dengan foto dan nama gede di atas, terus dua kartu data — pribadi dan magang — formatnya dt/dd yang gampang di-read, paling bawah ada **ganti password**.
>
> Semua pesan sukses/gagal muncul sebagai **toast** — notifikasi ngambang yang ilang sendiri beberapa detik, jadi nggak nutupin konten."

---

## PRESENTER C — AREA PEMBIMBING, PENGUJI, ADMIN

### 1. Kerangka pembimbing/penguji dan dashboard

> "Area pembimbing sama penguji itu **pakai layout yang sama persis** — sidebar, header, kartu, warnanya identik, bedanya cuma menu di sidebar. Sebagai frontend ini keputusan yang enak banget: nggak ada view ganda, dan dua role dijamin tampil konsisten.
>
> Dashboard pembimbing isinya kartu pantau:
> - Paling atas: **empat kartu statistik** dengan counter animasi dan ikon berwarna.
> - Tengah: list **laporan harian terbaru** dari anak-anak bimbingannya, sama **grafik batang performa** peserta.
> - Ada daftar pendek peserta bermasalah yang kartunya kita kasih **border merah soft** — di sini warna dipakai buat sinyal, bukan dekorasi.
> - Bawah: **daftar peserta jadi kartu-kartu kecil**, ada search dan filter status yang jalan **live di tempat** — pas ngetik, kartunya langsung nyaring, nggak reload sama sekali.
>
> Sistem nentuin siapa yang 'perlu perhatian' gimana? Itu backend, nanti dijelasin ketua tim."

`[Handover: aturan penanda peserta perlu perhatian]`

### 2. Daftar, detail, dan halaman kerja pembimbing

`[DEMO: ketik di search, ubah filter, klik satu peserta]`

> "Halaman daftar peserta, peralatannya lengkap: search, filter status, filter periode, sama dropdown urutan — semuanya jalan langsung di tempat.
>
> Dari situ tinggal klik satu peserta buat masuk ke **halaman detail**: header identitas gede sama status, terus kartu kehadiran, laporan, dan nilai dia. Ini halaman buat 'bedah satu orang'.
>
> Halaman **absensi** isinya rekap per peserta dengan filter bulan. Halaman **laporan bimbingan** daftar riwayat bimbingan dengan filter periode dan status. Polanya kita ulang terus — cari, filter, detail — biar pembimbing nggak perlu belajar interaksi baru tiap pindah menu.
>
> Halaman profil pembimbing ya sama aja kayak profil peserta: form ubah data sama ganti password."

### 3. Halaman penguji: penilaian akhir

`[DEMO: login penguji — tunjukin sidebarnya dulu]`

> "Nah yang khusus penguji. Coba lihat sidebar: ada **satu menu nambah, 'Penilaian Peserta', yang cuma muncul buat penguji** — pembimbing login ke halaman yang sama persis tanpa menu itu. Dari frontend ini simpel aja — tinggal kondisi render — tapi hasilnya tiap role kerasa punya aplikasinya sendiri.
>
> Halaman penilaiannya: penguji **milih peserta dari dropdown**, terus muncul form kriteria penilaian — baris per kriteria, ada nama kriterianya, pilihan skor, sama kolom komentar. Di atasnya ada info peserta yang dipilih biar nggak salah isi.
>
> Satu hal yang menurut kita keren: daftar kriterianya itu **nggak ditulis di view-nya** — dia dirender dari data kriteria di database. Jadi kalau kriteria atau bobotnya diubah, form ini otomatis ikut berubah, kita nggak perlu sentuh halaman ini. Yang ngatur kriteria dan bobotnya gimana, nanti ketua tim yang jelasin.
>
> Skor total dan kategorinya juga langsung nongol pas form diisi, jadi penguji bisa lihat hasilnya sebelum nyimpen."

`[Handover: kriteria, bobot, dan perhitungan nilai akhir]`

### 4. Kerangka dan dashboard admin

> "Area admin, kerangkanya sama, tapi ada satu fitur keyboard favorit kita: **Ctrl+K atau Command+K, keluar command palette** — kayak di VS Code. Admin tinggal ketik nama halaman, langsung melompat ke sana. Buat halaman yang dipakai berjam-jam tiap hari, ini kerasa banget nolongnya.
>
> Dashboard admin didominasi dua grafik: **tren login 14 hari** jadi area chart, sama **sebaran akun per role** jadi donut — stylenya identik sama grafik di dashboard peserta karena memang satu helper.
>
> Di bawah ada kartu **aktivitas sistem terbaru** — daftar event sama ikon dan waktunya — sama kartu info platform. Halaman admin itu isinya tabel dan form semua, jadi kartu ringkasannya kita desain biar kebaca sekilas dari jauh."

### 5. Manajemen peserta & penilai

`[DEMO: cari peserta → tambah lewat modal → toggle nonaktif → hapus (batal) → tunjukin import]`

> "Halaman manajemen peserta ini 'ruang kerja tabel' dengan perkakas paling lengkap, kita kasih:
> - Tabel dengan **search dan pagination**.
> - **Aksi per baris** — edit, aktif/nonaktif, hapus — ikonnya muncul jelas pas di-hover.
> - **Tambah dan edit pakai modal**, nggak pindah halaman. Jadi admin nggak 'terlempar' ke form lain, konteks tabelnya tetep kelihatan.
> - **Hapus selalu dikasih modal confirm** yang nyebutin nama yang mau dihapus — nggak ada tombol hapus yang langsung dieksekusi.
> - Pas di-toggle, **badge statusnya langsung ganti warna** tanpa refresh.
> - Ada juga **modal assign pembimbing/penguji** per peserta — cari, pilih, selesai — plus **form import upload file** dan tombol **export**.
> - Untuk manajemen penilai, susunan tabelnya sama persis — baris dan pagination-nya kita bikin jadi **partial Blade yang di-include ulang**, jadi kalau kita mau ubah style tabel, sekali edit semua tabel di admin ikut.
>
> Setelah import apa, terus dampaknya ke sistem gimana — itu backend, nanti ketua tim."

`[Handover: mekanisme impor, penunjukan, dan dampaknya]`

### 6. Kelola penilaian, fitur pendukung

> "Halaman kelola penilaian: **tabel kriteria sama bobotnya**, bisa ditambah dan dihapus dari halaman itu juga lewat modal. Sama ada bagian **override nilai** kalau admin perlu koreksi manual. Karena kriteria form penguji tadi dibaca dari data ini, perubahan di halaman ini langsung keliatan bentuknya di halaman penguji — sekali ubah, dua tampilan ikut.
>
> Halaman fitur pendukung isinya **form pengaturan** — salah satunya radius absensi yang tampilannya saya sebut di halaman peserta tadi — terus ada **daftar log aktivitas** yang bisa di-export. Layoutnya ya tetap pola kartu form dan tabel kayak halaman admin lainnya."

`[Handover: efek perubahan kriteria/bobot/radius ke sistem]`

### 7. CMS dan penutup

> "Halaman terakhir, ini yang paling gede: **CMS**. Di sini frontend-nya kita ketemu lagi sama landing page yang Presenter A buka di awal tadi.
>
> Isinya dipecah jadi kartu per grup konten: **kegiatan publik, galeri dokumentasi, profil tim, halaman statis, sama pengumuman/banner**. Tiap grup punya form di sebelah daftar isinya — isi, submit, daftarnya nambah di tempat juga, tetap satu halaman. Buat upload foto atau banner ada **preview file sebelum dikirim**, jadi kelihatan gambarnya bener atau nggak.
>
> Dan sebagai penutup bagian frontend, boleh saya sambungin lagi: semua yang ada di halaman CMS ini yang jadi **muka landing page publik** tadi. Jadi halaman promosi di awal presentasi itu cerminan dari apa yang admin kelola di sini.
>
> Mekanismenya gimana, saya kasih ke ketua tim. Terima kasih, waktu saya kembalikan."

---

## BATAS JAWAB (tempel di catatan tiap presenter)

**Tetap jawab sendiri (wilayah frontend):**
- Kenapa desainnya begini, warnanya, font-nya, susunan halamannya.
- Kenapa pakai Blade + Alpine, bukan React/SPA.
- Cara dipakai di HP; dark mode; aksesibilitas; animasi; modal; toast; grafik sebagai komponen tampilan; fitur cetak sertifikat; command palette; konsistensi antar area; CSS dipisah biar ringan.

**Serahkan ke ketua tim (wilayah backend):**
- Cara kerja absensi (radius, selfie, telat/hadir).
- Perhitungan skor, bobot, rata-rata, predikat.
- Syarat terbit sertifikat dan proses penerbitannya.
- Alur laporan: siapa nulis, siapa validasi.
- Pemisahan role & routing habis login.
- Cara import peserta, log aktivitas, dan penyimpanan konten CMS.

---

## TANYA-JAWAB KHUSUS FRONTEND

**"Kenapa tidak memakai React/Vue atau template admin siap pakai?"**
> Karena kebutuhan interaktivitas kita sebenernya ringan — cuma filter, tab, modal, toast — dan itu udah kecukupin sama Alpine.js tanpa harus nambah framework gede yang bikin build-nya ribet. Template admin siap pakai juga bikin websitenya keliatan kayak website lain; kita pengen punya identitas visual sendiri.

**"Kenapa CSS-nya dipecah per area?"**
> Biar tiap halaman cuma ngirim yang dia butuhin. Orang yang cuma buka landing page nggak ikut nanggung CSS-nya dashboard admin, jadi halaman publiknya lebih cepet.

**"Kenapa pakai Blade biasa, bukan SPA?"**
> Karena datanya emang udah disediain server di tiap halaman. Kalau dipaksa SPA, kita harus nulis API untuk semua tampilan — padahal render Blade plus Alpine udah ngasih interaktivitas yang kita butuhin dengan biaya yang lebih kecil.

**"Bagaimana dark mode dibuat tanpa berkedip?"**
> Ada script kecil yang jalan duluan sebelum CSS-nya ke-paint — dia baca preferensi tema dari localStorage terus langsung masang atributnya di html. Makanya nggak ada kedip putih sama sekali pas reload, meskipun temanya dark.

**"Website ini bisa dipakai penyandang disabilitas?"**
> Dari sisi tampilan kita usahain: semua ber-Bahasa Indonesia, tiap section ada label dan heading buat screen reader, bisa full keyboard, focus ring-nya keliatan, kontrasnya dijaga, dan semua animasi ngehormati prefers-reduced-motion.

**"Kalau JavaScript dimatikan, tampilannya rusak?"**
> Nggak. Halamannya tetep kebentuk dan kebaca semua karena dikirim udah jadi dari server. Yang ilang cuma pelengkapnya: animasi, filter real-time, modal, sama grafik.

**"Berapa tampilan berbeda yang harus dirawat?"**
> Tiga kerangka — peserta, pembimbing/penguji (dua role satu kerangka), dan admin — plus landing sama login. Komponen kartu, modal, toast, tabel, dan grafiknya dipakai ulang di semuanya, jadi ganti style cukup sekali.

**"Kenapa grafik dibuat sendiri, bukan screenshot gambar?"**
> Karena datanya ganti tiap hari. Grafik digambar dari data yang nempel di halaman, jadi selalu up-to-date, bisa di-hover buat lihat angka pastinya, dan ukurannya ngikutin lebar layar.
