# SIM Toko Kosmetik

Aplikasi web internal untuk mengelola inventori dan transaksi toko kosmetik.
Dibuat sebagai project mata kuliah PBD.

## Fitur
- Login dan hak akses berdasarkan role
- Data master: role, satuan, vendor, user, margin penjualan, barang
- Transaksi: pengadaan, penerimaan, retur vendor, penjualan
- Kartu stok

## Teknologi
- Laravel (PHP)
- MySQL (stored procedure dan trigger)

## Cara Menjalankan
1. Clone repository, lalu jalankan `composer install`.
2. Salin `.env.example` menjadi `.env`, lalu atur koneksi database.
3. Jalankan `php artisan key:generate`.
4. Jalankan file SQL di `database/sql` sesuai urutan.
5. Jalankan `php artisan serve`, atau buka lewat Herd.
