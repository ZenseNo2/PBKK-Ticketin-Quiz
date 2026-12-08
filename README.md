# TIKETIN

Aplikasi pemesanan dan pengelolaan tiket acara. CodeIgniter 4, MySQL/MariaDB, Bootstrap 5.

## Menjalankan

Kebutuhan: PHP 8.2+ (ekstensi intl, mbstring, mysqli, zip), Composer, MySQL/MariaDB (XAMPP cukup).

1. Nyalakan MySQL, lalu buat database `tiketin`.
2. `composer install`
3. Salin `.env.example` menjadi `.env`, sesuaikan koneksi database, lalu `php spark key:generate`.
4. `php spark migrate`
5. `php spark db:seed DatabaseSeeder`
6. `php spark serve`, lalu buka http://localhost:8080

## Akun demo

| Peran | Email |
|---|---|
| Admin | admin@tiketin.test |
| Organizer | organizer@tiketin.test, organizer2@tiketin.test |
| Petugas | officer@tiketin.test, officer2@tiketin.test |
| Pelanggan | customer@tiketin.test |

Kata sandinya ada di konstanta `DEMO_PASSWORD` pada `app/Database/Seeds/DatabaseSeeder.php`. Ganti atau hapus akun ini sebelum dipakai sungguhan.

Mengembalikan data demo (menghapus semua isi database): `php spark migrate:refresh`, lalu `php spark db:seed DatabaseSeeder`.

## Perintah rutin

- `php spark bookings:expire` melepas stok pesanan yang lewat batas bayar. Jalankan tiap menit lewat cron. Aplikasi juga mengeceknya saat halaman terkait dibuka.
- `php spark db:backup [lokasi mysqldump]` mencadangkan database ke `writable/backups`.

## Yang perlu disiapkan sebelum produksi

- **Pembayaran** masih simulasi (`App\Services\Gateway\SandboxGateway`). Untuk gateway asli, buat kelas baru yang mengikuti `PaymentGatewayInterface`, daftarkan di `PaymentService::gateway()`, dan isi secret webhook di `.env`.
- **Email**: tanpa SMTP, email disimpan sebagai berkas di `writable/mails`. Isi `email.SMTPHost` dan kawan-kawan di `.env` untuk mengirim sungguhan.
- **Kamera** untuk memindai QR hanya aktif di HTTPS atau localhost.
- Set `CI_ENVIRONMENT = production` dan arahkan web server ke folder `public`.

## Tes

Buat database kosong `tiketin_test`, lalu `vendor/bin/phpunit --no-coverage`.

## Tangkapan layar

`screenshots/light` dan `screenshots/dark`, masing-masing berisi `desktop` dan `mobile`. Contoh PDF ada langsung di `screenshots`.
