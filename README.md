# Toko Sports & Outdoor

Aplikasi e-commerce berbasis Laravel 13 untuk perlengkapan olahraga dan outdoor.

## Fitur

**Pembeli:** katalog dan filter, varian ukuran/warna, cart dan wishlist tersimpan, kupon, ongkir RajaOngkir, pembayaran Midtrans, pelacakan resi, email status pesanan, review produk.

**Admin:** produk dan varian, kategori, brand, pesanan, kupon, banner, riwayat stok, laporan penjualan (CSV), role admin dan staff.

**Otomatisasi:** pesanan yang tidak dibayar dibatalkan setelah 24 jam dan stok dikembalikan.

## Instalasi lokal

Kebutuhan: PHP 8.3+, Composer, Node.js, MySQL.

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# isi koneksi database di .env
php artisan migrate
php artisan storage:link
php artisan db:seed --class=DatabaseSeeder
php artisan serve
```

Password akun demo (`admin@demo.test`, `staff@demo.test`) ditampilkan saat seeding, atau tentukan lewat `DEMO_PASSWORD` di `.env`.

Jalankan di terminal terpisah:

```bash
php artisan queue:work
php artisan schedule:work
```

## Konfigurasi

| Variabel                                     | Kegunaan             |
| -------------------------------------------- | -------------------- |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY` | Pembayaran (sandbox) |
| `RAJAONGKIR_API_KEY`, `RAJAONGKIR_ORIGIN_ID` | Ongkos kirim         |
| `MAIL_*`                                     | Email notifikasi     |
| `QUEUE_CONNECTION=database`                  | Antrean email        |

## Test

```bash
php artisan test
```

## Deploy

1. Arahkan document root web server ke folder `public/`.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` ke domain HTTPS.
3. Jalankan:
    ```bash
    composer install --no-dev --optimize-autoloader
    npm ci && npm run build
    php artisan migrate --force
    php artisan storage:link
    php artisan optimize
    ```
4. Jalankan `queue:work` sebagai service (misalnya Supervisor), dan jalankan `queue:restart` setiap deploy.
5. Pasang cron: `* * * * * cd /path/project && php artisan schedule:run >> /dev/null 2>&1`
6. Isi URL notifikasi di dashboard Midtrans dengan alamat webhook aplikasi.
7. Pastikan `public/uploads/` dan `storage/` bisa ditulis serta ikut dibackup.

Midtrans masih memakai URL **sandbox**, sehingga deploy ini hanya untuk demo.
