# KosKita — Sistem Informasi Manajemen & Pemesanan Kos

Stack: HTML, CSS, JavaScript, PHP 8+ (PDO pgsql), PostgreSQL 12+.

## Menjalankan
1. Buat database dan impor skema + data contoh:
   ```bash
   createdb koskita_db
   psql -d koskita_db -f database/schema.sql
   psql -d koskita_db -f database/seed.sql
   ```
   (skema memakai ekstensi `pgcrypto`; pada Postgres terkelola jalankan `CREATE EXTENSION pgcrypto;` sebagai superuser lebih dulu.)
2. Sesuaikan kredensial di `config/config.php` (atau variabel env `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
3. Jalankan `composer install`; pastikan ekstensi PHP `pdo_pgsql` dan `fileinfo` aktif, serta folder `uploads/*` dapat ditulis web server.
4. Jalankan:
   ```bash
   php -S localhost:8000 router.php
   ```
   Atau letakkan folder `koskita/` di htdocs/www Apache (BASE_URL terdeteksi otomatis). Pada Nginx, tolak akses langsung ke `/uploads/documents|payments|tickets/`.

## Akun contoh (password: `password123`)
| Peran | Email |
|---|---|
| Superadmin | superadmin@koskita.test |
| Admin Site (KosKita Melati) | admin@koskita.test |
| Penghuni | tenant@koskita.test |

## Alur calon penghuni → penghuni
1. Landing page dapat dilihat tanpa login (nav hanya **Masuk** & **Daftar**). Kamar ditahan/terisi tampil abu-abu dan tidak bisa dipesan.
2. Klik **Pesan** → wajib login/daftar. Setelah daftar, otomatis masuk dan kembali ke landing page (nav berubah: Kamar, Fasilitas, nama, Keluar).
3. Pilih kamar → konfirmasi → kamar `ON_HOLD` → `onboarding.php` untuk unggah KTP/KK/Buku Nikah/lainnya (boleh lebih dari satu).
4. Admin menyetujui/menolak di **Verifikasi**. Ditolak → email alasan + unggah ulang. Disetujui → email berisi QRIS pembayaran (gambar `kosan.qris_path`), nominal tagihan, dan tombol ke `first_payment.php`.
5. Pembayaran pertama memakai komponen yang sama dengan pembayaran bulanan (QRIS + bukti, atau Tunai dengan popup + OK).
6. Admin memverifikasi di **Pembayaran** → status `GUEST` menjadi `TENANT`, kamar `OCCUPIED`, email konfirmasi; kredensial yang sama kini membuka dashboard penghuni.

## Catatan
- **Email**: PHPMailer mengirim email melalui SMTP Gmail (`smtp.gmail.com:587`, STARTTLS). Isi variabel lingkungan `SMTP_PASS` dengan App Password Gmail 16 karakter untuk akun `mail.koskita@gmail.com`; jangan simpan App Password di repository. Kredensial lain dapat diatur melalui `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_FROM_NAME`, dan `OWNER_FALLBACK_EMAIL`. Atur `APP_URL` ke URL publik aplikasi agar tautan pada email cron dapat dibuka penghuni. Email ke pengguna tetap dicatat di `email_outbox`; dengan `APP_DEBUG = true`, pesan tersebut terlihat di menu **Email** (`mailbox.php`).
- **Pengingat tagihan**: jalankan `php cron/billing_reminder.php` sekali sehari. Skrip mengirim pengingat H-3 dan Hari H kepada penghuni berstatus `TENANT`; tabel `email_reminders` dibuat otomatis dan mencegah pengiriman ganda.
- **Auto-expire hold kamar**: saat calon penghuni memesan, kamar berstatus `ON_HOLD` dengan `rooms.hold_expires_at` = 12 jam sejak booking. Jalankan `php cron/hold_expiry.php` **setiap 5 menit** (Task Scheduler/cron terpisah). Skrip mengirim email pengingat 3 jam sebelum kedaluwarsa, lalu melepas hold otomatis bila berkas belum diunggah. Hold hanya berlaku untuk calon berstatus `GUEST`; setelah berkas diunggah (`PENDING_VERIFICATION`) timer dihentikan dan admin hanya memverifikasi/menolak. Admin juga dapat melepas hold manual lewat tombol **Lepas Hold** di menu **Kamar > Kelola Kamar** selama calon belum mengunggah berkas. Semua email tercatat di `email_outbox`.
- **Menyiapkan App Password Gmail**: aktifkan Verifikasi 2 Langkah pada akun Google, lalu buat App Password dari Google Account → Security → App passwords. Simpan 16 karakter App Password sebagai variabel lingkungan Windows `SMTP_PASS` (tanpa spasi), bukan di file kode. Setelah mengubah variabel lingkungan, mulai ulang Apache/Laragon agar proses PHP membacanya.
- **Windows Task Scheduler (Laragon)**: buat Basic Task dengan trigger harian (misalnya pukul 08.00). Atur Program/script ke `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe`, Add arguments ke `"C:\laragon\www\koskitav2\cron\billing_reminder.php"`, dan Start in ke `C:\laragon\www\koskitav2`. Atur `APP_URL` ke URL publik aplikasi, lalu jalankan task dengan akun Windows yang memiliki akses database dan variabel lingkungan `SMTP_PASS`; uji manual dengan perintah `php cron/billing_reminder.php`. Buat task terpisah untuk `cron\hold_expiry.php` dengan pengulangan (repetition) setiap 5 menit.
- **QRIS** diunggah admin per kosan (kolom `kosan.qris_path`) di menu Pembayaran.
- **Berkas privat** (identitas, bukti bayar, foto tiket) disajikan lewat `file.php` dengan pemeriksaan hak akses; admin hanya bisa melihat data kosan yang ditugaskan.
- **Jatuh tempo bulanan** dihitung dari periode pembayaran terakhir + 1 bulan. Pengingat email H-3 dan Hari H dikirim oleh cron; tanggal tagihan juga tampil di dashboard dan halaman Pembayaran.
- **Checkout** mengembalikan akun penghuni ke status `GUEST` dan melepas kamarnya ke `AVAILABLE`. Penghuni bisa login serta memesan kamar kembali; riwayat pembayaran dan tiket tetap tersimpan. Akun `INACTIVE` lama otomatis dipulihkan ke `GUEST` saat login.
- Tambahan di luar PRD awal: kolom `qris_path`, `catatan`, `id_kosan`/`nomor_kamar` pada `payments`, `id_kosan` pada `tickets`, tabel `email_outbox`, halaman `first_payment.php`, `file.php`, `mailbox.php`, `tenant/receipt.php`, `superadmin/manage_facilities.php`.
