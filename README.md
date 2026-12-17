# Sistem Kas RT

Aplikasi pencatatan kas RT berbasis Laravel 12 dan PHP 8.2+. Fitur meliputi:

- Panduan langkah penggunaan admin dan warga tersedia di [Buku Panduan Kas RT](MANUAL_BOOK_KAS_RT.md).
- Login admin dan pendaftaran mandiri akun warga (termasuk unggah foto profil opsional) yang menunggu persetujuan admin.
- Hak akses terpisah: admin mengelola kas dan tagihan; warga melihat ringkasan, membayar tagihan, serta mengelola profil.
- Halaman profil admin dan warga untuk mengubah nama, email, foto profil, serta kata sandi; warga juga dapat mengubah nomor telepon. Foto dapat diunggah saat pendaftaran atau dari profil; batas ukuran mengikuti konfigurasi PHP/Laragon.
- Ringkasan saldo saat ini, pemasukan/pengeluaran bulan berjalan, dan warga aktif.
- Data warga dan status aktif/nonaktif.
- Menu admin **Data Master** untuk mencari dan mengelola data warga serta meninjau persetujuan akun.
- Pencatatan transaksi pemasukan/pengeluaran serta laporan kas.
- Admin dapat membuat iuran bulanan atau sekali bayar; tagihan dibuat untuk warga aktif dan muncul pada halaman pembayaran warga.
- Warga dapat melihat semua iuran/tagihan, menyaring yang belum lunas atau sudah lunas, lalu mengonfirmasi pembayaran. Status yang sama tampil pada menu **Daftar Tagihan** admin dan pembayaran terkonfirmasi langsung menambah pemasukan kas.
- Laporan arus kas (pemasukan, pengeluaran, saldo awal/akhir per kategori dan periode) tersedia untuk admin dan warga. Neraca tetap hanya untuk admin.
- Daftar transaksi dan ringkasan laporan dalam satu halaman, dengan filter tanggal lintas bulan dan ekspor Excel.
- Tagihan warga dengan konfirmasi pembayaran manual, pemantauan status per warga, invoice PDF, dan ekspor Excel pembayaran.
- Database dimulai kosong tanpa data warga atau transaksi contoh; seeder hanya menyiapkan akun admin.

## Menjalankan di Laragon (Windows)

1. Jalankan Laragon (**Start All**) agar MySQL aktif. Pastikan PHP 8.2+ dan Composer tersedia, lalu buka terminal di folder project.
2. Salin `.env.example` menjadi `.env` jika belum ada:

   ```powershell
   Copy-Item .env.example .env
   ```

3. Buat database MySQL baru bernama `kas_rt_app` melalui HeidiSQL/phpMyAdmin Laragon. Gunakan database khusus ini agar tidak bertabrakan dengan tabel aplikasi lain. Pastikan konfigurasi `.env` mengarah ke MySQL Laragon:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kas_rt_app
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Nilai di atas mengikuti kredensial bawaan Laragon. Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` jika MySQL Anda memakai kredensial lain. Buat app key:

   ```powershell
   php artisan key:generate
   ```

4. Jalankan migrasi dan buat akun admin lokal:

   ```powershell
   php artisan migrate --seed
   php artisan storage:link
   ```

   Akun admin lokal bawaan: `admin@kasrt.test` dengan kata sandi `password`. Ubah `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` sebelum menjalankan seeder pada instalasi non-demo atau sebelum aplikasi dibuka ke jaringan. Akun admin yang sudah ada tidak diubah saat seeder dijalankan ulang.

   Login dapat menggunakan email atau nama lengkap. Jika beberapa akun memiliki nama lengkap yang sama, gunakan email untuk masuk.

   Jalankan `php artisan db:seed` untuk menyiapkan akun admin. Data warga dan transaksi tidak diisi otomatis. Warga mendaftar sendiri dari halaman login dengan nama, alamat, dan kontak; pendaftaran masuk ke menu **Persetujuan akun**. Setelah admin menyetujuinya, akun dapat digunakan dan data warga otomatis muncul di **Data warga**. Selama menunggu, warga belum dapat masuk.

   Di halaman **Transaksi & laporan**, admin dapat memilih **Buat tagihan** untuk membuat tagihan bagi seluruh warga aktif (jatuh tempo 2 hari) atau **Catat pengeluaran** untuk mengurangi saldo kas secara langsung. Menu **Daftar Iuran** digunakan untuk membuat iuran bulanan atau sekali bayar. Iuran bulanan dibuat per bulan kalender dan jatuh tempo pada akhir bulan; iuran sekali bayar tidak dibuat ulang pada bulan berikutnya. Tagihan iuran tampil di halaman **Iuran & Pembayaran** warga dan di menu admin **Daftar Tagihan**. Jika bulan berganti, tagihan bulanan periode baru dibuat saat admin membuka daftar iuran/tagihan atau warga membuka halaman pembayaran.

   Warga membayar di luar aplikasi (misalnya tunai atau transfer), lalu memilih **Saya sudah membayar** dan memasukkan nominal pembayaran. Nominal harus tepat sama dengan sisa tagihan; jika kurang atau lebih, pembayaran ditolak dengan peringatan. Konfirmasi yang valid langsung dicatat sebagai pemasukan tanpa menunggu admin atau memerlukan payment gateway. Peringatan untuk tagihan yang belum lunas muncul segera setelah tagihan dibuat dan tetap tampil sampai lunas. Karena aplikasi tidak memverifikasi transfer secara otomatis, warga harus mengonfirmasi hanya setelah pembayaran benar-benar dilakukan. Warga dapat mengunduh invoice PDF dan mengekspor seluruh pembayaran terkonfirmasi dari semua warga, termasuk nama pembayar, dalam format Excel; isi ekspor warga sama dengan ekspor admin pada halaman **Data warga**. Admin juga dapat melihat status dan riwayat pembayaran setiap warga.

   Laporan **Arus Kas** yang berisi total pemasukan, pengeluaran, saldo awal dan akhir per kategori/periode dapat dibuka admin maupun warga. **Neraca** hanya tersedia untuk admin.

   Pilihan kategori transaksi adalah **Iuran bulanan**, **Kegiatan RT**, **Sumbangan/Donasi**, dan **Perbaikan**. Tagihan membuat kewajiban untuk setiap warga aktif; setiap konfirmasi pembayaran warga langsung dicatat sebagai pemasukan kas.

   Halaman **Transaksi & laporan** menampilkan seluruh riwayat jika tanggal filter dikosongkan. Tombol **Ekspor Excel** mengunduh semua transaksi (atau sesuai filter tanggal/jenis) sebagai file Excel XML `.xls` yang dapat dibuka di Microsoft Excel.

   Untuk mengganti kata sandi akun yang sudah dibuat, jalankan `php artisan tinker`, lalu:

   ```php
   $user = App\Models\User::where('email', 'admin@kasrt.test')->firstOrFail();
   $user->update(['password' => 'Gunakan-KataSandi-Baru-Yang-Kuat']);
   ```

5. Jalankan aplikasi:

   ```powershell
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`.

## Menjalankan test

```powershell
php artisan test
```

Nilai uang disimpan sebagai bilangan bulat Rupiah. Menghapus warga tidak menghapus riwayat transaksi; transaksi terkait tetap tersimpan tanpa tautan ke warga.

## Jika muncul `could not find driver`

PHP yang menjalankan web server harus memiliki ekstensi `pdo_mysql` aktif dan layanan MySQL Laragon harus berjalan. Periksa versi dan konfigurasi PHP dari terminal yang sama dengan yang dipakai untuk menjalankan `php artisan serve`:

```powershell
php -v
php --ini
php -m | findstr /I mysql
```

Di Laragon, pilih versi PHP yang sama untuk web server dan terminal, lalu aktifkan `pdo_mysql` melalui **Menu > PHP > Extensions**. Jika mengaktifkannya lewat `php.ini`, gunakan file yang ditunjukkan oleh `php --ini`. Pastikan database `kas_rt_app` sudah dibuat, mulai ulang server, lalu jalankan:

```powershell
php artisan optimize:clear
php artisan migrate --seed
```

