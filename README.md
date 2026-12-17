# Tracer Study UBT

Sistem Tracer Study Universitas Bunda Thamrin. Dibangun dengan pola yang sama dengan **SIA UBT**
(Laravel 10 + Vue 3 + Ant Design Vue + Tailwind, login SSO SI-DARA), mengikuti
**Pedoman Tracer Study UBT 2025** (tahapan survei, kuesioner bagian A–F, indikator BAB V, laporan BAB VI,
survei kepuasan pengguna lulusan, dan format pelaporan Kemdiktisaintek).

Tema: kuning–oranye hangat dengan aksen teal, ungu, rose, dan biru langit. Tersedia mode gelap di panel admin.

---

## 1. Kebutuhan

| Perangkat | Versi |
|---|---|
| PHP | 8.1 atau lebih baru (ekstensi: pdo_mysql, mbstring, gd, zip, xml, intl disarankan) |
| Composer | 2.x |
| MySQL / MariaDB | MySQL 5.7+ / MariaDB 10.4+ |
| Node.js | 18+ (hanya bila ingin mengubah tampilan; hasil build sudah ada di `public/build`) |

## 2. Instalasi lokal (uji coba)

```bash
# 1. ekstrak, lalu masuk ke folder
cd ubt_tracer

# 2. dependensi PHP
composer install

# 3. konfigurasi
cp .env.example .env
php artisan key:generate
#    lalu sesuaikan DB_DATABASE / DB_USERNAME / DB_PASSWORD di .env
#    (buat dulu database kosong, mis. ubt_tracer)

# 4. tabel + data awal (unit SI-DARA, role, menu, kuesioner sesuai pedoman, template pesan, periode)
#    UnitSeeder mengambil {SIDARA_URL}/api/units; bila SI-DARA tidak terjangkau, dipakai fakultas/prodi contoh
php artisan migrate --seed

# 5. (opsional) data contoh: ±550 alumni, 190+ respons, undangan, instansi
php artisan db:seed --class=DemoDataSeeder

# 6. jalankan
php artisan serve
```

Buka **http://localhost:8000** lalu klik **Masuk**; login memakai akun SI-DARA (lihat bagian 3).
Pastikan `APP_DOMAIN` di `.env` cocok dengan domain cookie SSO agar token terbaca.

* **http://localhost:8000/pengguna-lulusan/umum** : formulir umum survei pengguna lulusan (tanpa login)

Bila ingin mengubah tampilan (file `.vue` / `.scss`):

```bash
npm install
npm run dev     # mode pengembangan
npm run build   # build produksi ke public/build
```

## 3. Login SSO SI-DARA (pola SIA / SIAKAD)

Tidak ada halaman login sendiri.

* Tombol **Masuk** hanya mengarahkan ke
  `{SIDARA_URL}/sso/login?redirect_uri={APP_URL}&state=...`.
* Setelah login, SI-DARA mengembalikan ke halaman depan. Middleware `check-access` membaca cookie `si-dara-token`
  (domain `APP_DOMAIN`, mis. `.ubtsu.ac.id`), memverifikasi ke `{SIDARA_URL}/api/me`, lalu **otomatis memasukkan**:
  * akun yang **didaftarkan admin** di menu Manajemen User (sso_id cocok) → panel pengelola (dashboard);
  * akun **alumni** → portal alumni. Akunnya juga dicatat di tabel `users` (role `alumni`, foto dari SI-DARA),
    sedangkan data tracer-nya (prodi, tahun lulus, jawaban survei) ada di tabel `alumni` yang tertaut lewat `alumni.user_id`.
    Role `alumni` hanya membuka portal alumni, tidak membuka panel pengelola. Alumni = tipe akun SI-DARA pada `SSO_ALUMNI_TYPES` (default `4`)
    atau NIM-nya (identifier) sudah ada di Data Alumni. Alumni yang belum ada di Data Alumni dibuat otomatis:
    prodi diambil dari `unit_id` pada `/api/me` (unit SI-DARA yang tertaut ke Program Studi), biodata dari `profile`
    (gender, birth_date, birth_place, nik, npwp, alamat, kota, provinsi), angkatan dari `profile.angkatan`.
    Bila unit belum dikenal, aplikasi mencoba sinkron unit sekali (paling sering tiap 10 menit); bila tetap tidak
    dikenali, alumni diminta menghubungi admin. Untuk alumni yang sudah ada, kolom yang masih kosong dilengkapi
    dari SI-DARA (data yang sudah diisi tidak ditimpa);
  * akun lain yang belum didaftarkan → tetap di halaman depan dengan pesan "tidak memiliki akses".
* Bila sudah login di SI-DARA, membuka aplikasi langsung masuk tanpa klik apa pun.
* Keluar (`/logout` atau `/alumni-portal/keluar`) juga keluar dari SSO SI-DARA.
* Tautan undangan survei di email/WhatsApp (`/survei/{token}`, `/pengguna-lulusan/{token}`) tetap bisa dibuka langsung
  tanpa login, agar response rate tidak turun.
* Superadmin bawaan mengikuti SIA (sso_id 1, 646, 651). Pengguna pengelola lain didaftarkan di menu Manajemen User
  (cari dari SI-DARA, pilih role, dan cakupan fakultas/prodi).

Di server production: `APP_ENV=production`, `APP_DEBUG=false`, aplikasi berada di subdomain
`*.ubtsu.ac.id` agar cookie SSO terbaca, dan `APP_URL` diisi alamat aplikasi (dipakai sebagai `redirect_uri`).
Pastikan alamat tersebut diizinkan sebagai redirect di SI-DARA.

## 4. Unit SI-DARA (sama seperti SIAKAD)

* Tabel `units` diisi dari `{SIDARA_URL}/api/units` (id mengikuti id unit SI-DARA, kolom sama dengan SIAKAD:
  parent, code, name, type, nim_label, level, is_active, is_satker, is_fakultas, is_prodi).
* Unit `is_fakultas` menjadi **Fakultas**, unit `is_prodi` menjadi **Program Studi** (fakultas induk dicari lewat
  `parent`; prodi di bawah unit non-fakultas, mis. Pascasarjana, memakai unit induknya). Kode unit 5 digit diisi
  sebagai Kode PDDikti. Data yang diisi di Tracer (akreditasi, kaprodi, warna, kode PDDikti) tidak ditimpa.
* Sinkron: menu **Master Data → Unit SI-DARA → Sinkron dari SI-DARA**, perintah `php artisan sidara:sync-units`,
  atau otomatis tiap malam pukul 02.00 lewat scheduler. Seeder: `php artisan db:seed --class=UnitSeeder`.
* Fakultas/prodi yang dibuat manual bisa ditautkan ke unit lewat isian **Unit SI-DARA** di form masing-masing.
* User pengelola menyimpan `unit_id` dari SI-DARA setiap login.
* Bila sebelumnya terpasang data contoh (SI-DARA tidak terjangkau saat seeding), setelah sinkron hapus atau
  nonaktifkan fakultas/prodi contoh yang tidak tertaut unit (kolom Unit SI-DARA bertanda "manual").

Pedoman penggunaan untuk pengelola, alumni, dan pengguna lulusan: `docs/Pedoman Penggunaan Sistem Tracer Study UBT.pdf`.

Bila memperbarui instalasi lama, jalankan `php artisan migrate`, lalu
`php artisan db:seed --class=ApplicationMenuSeeder` (ikon menu baru) dan `npm run build` bila mengubah tampilan.

## 5. Fitur

**Portal publik & alumni**
* Halaman depan: statistik alumni, periode survei yang dibuka, alur pengisian, lowongan, FAQ.
* Login alumni otomatis lewat SSO SI-DARA, atau lewat tautan undangan unik dari email/WhatsApp.
* Portal alumni: daftar survei sesuai angkatan, lanjutkan draf, riwayat pengisian, perbarui kontak, lowongan kerja.
* Pengisian kuesioner bertahap per bagian: progres, logika lompat (skip logic), isi otomatis dari data alumni,
  simpan draf otomatis, validasi wajib/format, isian "lainnya", skala, matriks dan matriks ganda (penguasaan vs kebutuhan).
* Survei pengguna lulusan lewat tautan undangan per instansi atau formulir umum.

**Panel pengelola**
* Dashboard: response rate vs target, status kerja, masa tunggu, kesesuaian bidang, gaji, tren, kepuasan pengguna.
* Master data: unit SI-DARA (sinkron), fakultas, program studi (kode PDDikti), alumni (tarik/sinkron dari SI-DARA, ekspor Excel, profil, riwayat), instansi pengguna.
* Kuesioner: penyusun visual (bagian, 12 tipe pertanyaan, opsi + skor, logika tampil, indikator analisis, kode Dikti,
  pratinjau langsung), duplikasi versi, pratinjau penuh.
* Periode survei: exit survey, pre-tracer, tracer 1 tahun, tracer 2 tahun, survei pengguna; kohort tahun lulus,
  jadwal, target response rate, interval pengingat.
* Undangan & pengingat: buat undangan massal sesuai kohort, kirim email massal, tautan WhatsApp siap kirim,
  status (belum dikirim / terkirim / dibuka / mengisi / selesai / gagal), pengingat otomatis harian.
* Data respons: filter lengkap, detail jawaban, tandai valid/tidak valid, buka kembali, entri manual dari kuesioner
  cetak / wawancara, ekspor data mentah.
* Monitoring response rate per fakultas & prodi (warna merah/kuning/hijau terhadap target 30% & minimal Dikti 20%).
* Analisis: pekerjaan & masa tunggu, relevansi & pendapatan, kepuasan pendidikan (D1–D12), gap kompetensi (E1–E18),
  perbandingan prodi, masukan alumni.
* Kepuasan pengguna lulusan: 7 aspek, radar, sebaran, skor per prodi, saran.
* Laporan: PDF (sistematika BAB VI), rekap indikator Excel multi-sheet, data mentah, **format Dikti** (XLSX/CSV).
* Rencana Tindak Lanjut (RTL): masalah, rencana, PIC, tenggat, progres, bukti.
* Lowongan kerja, template pesan email/WhatsApp dengan placeholder.
* Administrasi (pola SIA): pengguna + cakupan fakultas/prodi (kaprodi hanya melihat prodinya), role & hak akses,
  menu aplikasi, konfigurasi.

## 6. Email & pengingat otomatis

Atur SMTP di `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, ...).
Untuk uji lokal biarkan `MAIL_MAILER=log`; isi email tercatat di `storage/logs/laravel.log`.

Pengingat otomatis berjalan setiap hari pukul 08.00 melalui scheduler Laravel. Tambahkan cron di server:

```
* * * * * cd /path/ke/ubt_tracer && php artisan schedule:run >> /dev/null 2>&1
```

Manual: `php artisan tracer:send-reminders` (tambahkan `--initial` untuk ikut mengirim undangan pertama).

## 7. Hal yang perlu disesuaikan sebelum dipakai

1. **Fakultas & prodi** berasal dari unit SI-DARA (bagian 4). Periksa **Kode PDDikti** tiap prodi
   (dipakai kolom `kdpstmsmh` ekspor Dikti), jenjang, dan masa studi normal.
2. Isi `PT_CODE` (kode perguruan tinggi PDDikti) di `.env` untuk kolom `kdptimsmh`.
3. Menu **Konfigurasi**: nama institusi, unit pengelola, email & WhatsApp kontak, target response rate, judul portal.
4. Format kolom Dikti mengikuti kuesioner wajib Kemdiktisaintek yang umum dipakai. Periksa kembali template unggah
   terbaru di laman tracer Kemdiktisaintek; kolom provinsi/kota (`f5a1`, `f5a2`) berisi nama dan bisa perlu dipetakan
   ke kode wilayah bila diwajibkan.
5. Data alumni ditarik dari SI-DARA lewat menu **Data Alumni**: tombol **Tarik Semua Alumni dari Pusat Data** membuat
   alumni baru dan memperbarui yang sudah ada, tombol **Sinkronisasi ke Pusat Data** hanya memperbarui alumni yang sudah
   ada. Hanya akun bertipe alumni (type 4, atur lewat `SSO_ALUMNI_TYPES`) yang diambil dari
   `{SIDARA_URL}/api/users_with_profiles`. Jalankan sinkron **Unit SI-DARA** dulu supaya prodi alumni dikenali. Alumni
   yang unit/prodinya belum dikenali dilewati dan dihitung di pesan hasil.

## 8. Struktur singkat

```
app/Http/Controllers/
  MasterData/  Tracer/  Reports/  Portal/  Administrator/
app/Services/
  SurveyLogic.php          logika tampil pertanyaan (sama dengan surveyLogic.js)
  ResponseService.php      simpan jawaban, validasi, hitung indikator
  TracerAnalyticsService.php  seluruh perhitungan indikator
  DiktiExportService.php   pemetaan ke kolom Dikti
  InvitationService.php    undangan email / WhatsApp
  UnitSyncService.php      sinkron unit SI-DARA -> fakultas & prodi
resources/js/src/
  AppEntry.vue  PortalEntry.vue
  components/survey/       SurveyRenderer, QuestionInput, AnswerViewer, surveyLogic.js
  pages/                   halaman admin & portal
resources/views/reports/tracer_report.blade.php   template laporan PDF
database/seeders/          kuesioner alumni (A–G) & pengguna lulusan sesuai pedoman
```

Ikon memakai Iconify (dimuat dari internet), sama seperti SIA.
