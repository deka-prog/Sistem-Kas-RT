# Sistem Kas RT

Aplikasi pencatatan kas RT berbasis Laravel 12 dan PHP 8.2+ dengan halaman publik, dashboard admin, dan dashboard warga.

## Ringkasan fitur

### Halaman publik

- Ringkasan kas dan saldo bulan berjalan.
- Aktivitas kas bulan berjalan dengan slider 8 transaksi, tombol sebelumnya/berikutnya, dan tanpa transaksi bulan lalu.
- Pengumuman/agenda terbaru beserta foto.
- Ekspor Excel transaksi bulan berjalan.

### Admin

- Dashboard kas, transaksi, dan aktivitas bulan berjalan.
- **Transaksi** untuk membuat tagihan warga atau mencatat pengeluaran.
- **Pengeluaran Kas** dengan filter tanggal, riwayat slider 8 data, bukti/pratinjau, ubah, dan hapus.
- **Konfirmasi Pembayaran** untuk:
  - pembayaran Transfer dengan bukti foto;
  - pembayaran Cash dengan nominal yang dikirim warga;
  - konfirmasi Lunas atau Tolak;
  - pencatatan pemasukan kas hanya setelah admin memilih Lunas.
- **Daftar Iuran** untuk iuran bulanan atau sekali bayar.
- **Daftar Tagihan** dengan pencarian warga, filter status, dan slider 8 data.
- **Daftar Warga** dengan pencarian nama/email/NIK/telepon, filter Aktif/Nonaktif, lihat, dan ubah data.
- **Persetujuan Akun** untuk pendaftaran warga baru.
- **Pengumuman & Agenda** dengan unggah, ganti, atau hapus foto.
- **Arus Kas** dengan filter tanggal, tombol Reset, cetak browser, dan teks periode yang konsisten.
- **Rekap Tunggakan**, **Saran & Pengaduan**, serta profil admin.
- Ekspor Excel transaksi dan pembayaran sesuai kebutuhan.

### Warga

- Dashboard ringkasan kas dan aktivitas bulan berjalan.
- **Arus Kas** dengan filter tanggal dan cetak browser.
- **Iuran & Pembayaran**:
  - memilih Transfer atau Cash;
  - Transfer wajib mengunggah foto bukti;
  - Cash memasukkan nominal yang harus tepat;
  - status tetap belum lunas sampai admin mengonfirmasi;
  - invoice PDF setelah lunas.
- Pengumuman/agenda beserta foto.
- Rekap iuran tahunan.
- Saran/pengaduan dan profil.

## Alur pembayaran

1. Warga membuka tagihan dan memilih **Konfirmasi pembayaran**.
2. Warga memilih metode:
   - **Transfer**: unggah foto bukti transfer.
   - **Cash**: masukkan nominal yang harus sama persis dengan tagihan.
3. Pembayaran masuk ke menu admin **Konfirmasi Pembayaran**.
4. Admin membuka dialog konfirmasi:
   - melihat bukti transfer bila ada;
   - memeriksa nominal;
   - memilih **Lunas** atau **Tolak**.
5. Jika **Lunas**, pembayaran menjadi lunas dan dicatat sebagai pemasukan kas.
6. Jika **Tolak**, pembayaran tetap belum lunas dan warga dapat mengirim ulang.

Untuk Sumbangan/Donasi, nominal tagihan bersifat bebas. Untuk pembayaran **Cash**, warga memasukkan nominal pilihan mereka dan admin memeriksa nominal tersebut pada halaman konfirmasi. Untuk pembayaran **Transfer**, warga hanya mengunggah bukti transfer; admin mengetik nominal berdasarkan bukti pada halaman konfirmasi.

## Kategori dan tipe tagihan

Kategori tagihan:

- Iuran bulanan
- Kegiatan RT
- Sumbangan/Donasi
- Perbaikan

Kategori Kegiatan RT, Sumbangan/Donasi, dan Perbaikan dibuat sebagai tagihan sekali bayar. Iuran bulanan tetap dapat memilih Bulanan atau Sekali bayar.

## Menjalankan di Laragon (Windows)

1. Jalankan Laragon (**Start All**) agar MySQL aktif.
2. Salin `.env.example` menjadi `.env` jika belum ada:

   ```powershell
   Copy-Item .env.example .env
   ```

3. Buat database MySQL, misalnya `kas_rt_app`, lalu sesuaikan `.env`:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kas_rt_app
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Buat app key dan jalankan migrasi/seeder:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   ```

   Akun admin bawaan: `admin@kasrt.test` dengan kata sandi `password`. Ubah `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` sebelum seeder pada instalasi non-demo.

5. Jalankan aplikasi:

   ```powershell
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`.

## Menjalankan test

```powershell
php artisan test
```

## Struktur data penting

- Nilai uang disimpan sebagai bilangan bulat Rupiah.
- Foto profil, bukti transfer, dan foto pengumuman disimpan ke disk `public`.
- Migrasi terbaru menambahkan:
  - `payment_method` dan `proof_path` pada `bill_payments`;
  - `photo_path` pada `announcements`.

## Catatan

- Jika muncul `could not find driver`, aktifkan ekstensi `pdo_mysql` pada PHP yang digunakan Laragon.
- Setelah menarik perubahan baru, jalankan `php artisan migrate`.
- Jika file publik tidak terbaca, jalankan `php artisan storage:link`.
