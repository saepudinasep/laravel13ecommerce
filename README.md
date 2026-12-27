# Toko Sports & Outdoor (1.0.0)

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white)
![Database](https://img.shields.io/badge/database-MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)

Toko Sports & Outdoor adalah aplikasi e-commerce perlengkapan olahraga, sepeda, fitness, dan camping. Aplikasi ini mencakup alur belanja lengkap dari katalog hingga pelacakan pesanan, serta panel untuk admin dan staff dalam mengelola produk, stok, pesanan, dan penjualan.

> Proyek ini dibuat untuk portofolio. Ini bukan toko sungguhan, dan pembayaran memakai Midtrans **sandbox**.

## Preview

### Desktop

![Preview desktop halaman utama](public/reviews/preview-desktop.jpeg)

<details>
<summary>Lihat tampilan toko dan panel admin</summary>

<p>
  <img src="public/reviews/preview-desktop-2.png" alt="Katalog produk dan filter" width="49%">
  <img src="public/reviews/preview-desktop-3.png" alt="Detail produk dengan pilihan varian" width="49%">
</p>
<p>
  <img src="public/reviews/preview-desktop-4.png" alt="Pengelolaan produk di panel admin" width="49%">
  <img src="public/reviews/preview-desktop-5.png" alt="Laporan penjualan" width="49%">
</p>
</details>

### Mobile

<img src="public/reviews/preview-mobile-1.png" alt="Halaman utama pada tampilan mobile" width="220">

<details>
<summary>Lihat alur belanja mobile</summary>

<p>
  <img src="public/reviews/preview-mobile-2.png" alt="Detail produk" width="30%">
  <img src="public/reviews/preview-mobile-3.png" alt="Keranjang belanja" width="30%">
  <img src="public/reviews/preview-mobile-4.png" alt="Status pesanan dan resi" width="30%">
</p>
</details>

_Cuplikan tampilan pembeli dan panel admin._

Demo lokal tersedia di [http://127.0.0.1:8000](http://127.0.0.1:8000) setelah aplikasi dijalankan. URL live demo belum dicantumkan.

## Fitur utama

**Pembeli**

- Katalog dengan filter kategori, brand, warna, dan harga, tampilan grid atau list, serta perbesar gambar.
- Varian ukuran dan warna, dengan galeri foto produk berbentuk slide.
- Cart dan wishlist tersimpan per akun.
- Kupon dengan jadwal, batas pemakaian, dan maksimal diskon.
- Ongkos kirim RajaOngkir (JNE) dan pembayaran Midtrans.
- Riwayat pesanan, nomor resi, dan email status pesanan.
- Review dengan rating dan foto untuk pesanan yang sudah diterima.

**Admin dan staff**

- Pengelolaan produk, varian, kategori, brand, pesanan (termasuk order manual), dan review.
- Riwayat pergerakan stok dan riwayat pembayaran.
- Pencarian global dan notifikasi pesanan, stok menipis, pesan, serta review.
- Khusus admin: kupon, banner, pelanggan, laporan penjualan (CSV), dan pengaturan toko.

**Otomatisasi**

- Pesanan yang tidak dibayar dibatalkan setelah 24 jam dan stoknya dikembalikan.
- Email status pesanan dan pesan kontak dikirim lewat antrean.

**Antarmuka**

- Tampilan responsif, konfirmasi logout, indikator loading, dan notifikasi toast.

## Halaman dan route

| Route                                                   | Fitur                                                | Akses           |
| ------------------------------------------------------- | ---------------------------------------------------- | --------------- |
| `/`                                                     | Banner, kategori, dan produk pilihan.                | Publik          |
| `/shop`                                                 | Katalog dan filter.                                  | Publik          |
| `/shop/{slug}`                                          | Detail produk, varian, dan review.                   | Publik          |
| `/cart`                                                 | Keranjang, kupon, dan ongkir.                        | Publik          |
| `/wishlist`                                             | Produk favorit.                                      | Publik          |
| `/contact`                                              | Formulir kontak.                                     | Publik          |
| `/about`, `/how-to-shop`, `/faq`                        | Halaman informasi.                                   | Publik          |
| `/dashboard`                                            | Mengarahkan sesuai role setelah login.               | Login           |
| `/checkout`                                             | Alamat dan pembuatan pesanan.                        | Login           |
| `/orders`, `/orders/{order}`                            | Riwayat, pembayaran, dan resi.                       | Pemilik pesanan |
| `/users`                                                | Akun dan alamat.                                     | Login           |
| `/admin`                                                | Dashboard.                                           | Admin           |
| `/admin/search`                                         | Pencarian global (data pelanggan hanya untuk admin). | Admin, staff    |
| `/admin/products`, `/admin/categories`, `/admin/brands` | Katalog.                                             | Admin, staff    |
| `/admin/orders`                                         | Pesanan dan pengiriman.                              | Admin, staff    |
| `/admin/stock-movements`                                | Riwayat stok.                                        | Admin, staff    |
| `/admin/reviews`, `/admin/contact-messages`             | Review dan pesan masuk.                              | Admin, staff    |
| `/admin/coupons`, `/admin/banners`                      | Promosi.                                             | Admin           |
| `/admin/customers`                                      | Pelanggan.                                           | Admin           |
| `/admin/reports`                                        | Laporan penjualan.                                   | Admin           |
| `/admin/setting`                                        | Profil (admin, staff) dan pengaturan toko (admin).   | Admin, staff    |

## Teknologi

| Lapisan           | Teknologi                                                   |
| ----------------- | ----------------------------------------------------------- |
| Backend           | Laravel 13, PHP 8.3                                         |
| Frontend          | Blade, Tailwind CSS, Alpine.js, Vite, SweetAlert2, Chart.js |
| Database          | MySQL atau MariaDB (SQLite untuk test)                      |
| Autentikasi       | Laravel Breeze                                              |
| Gambar dan ekspor | Intervention Image, Laravel Excel                           |
| Layanan           | Midtrans, RajaOngkir (Komerce), SMTP                        |
| Pengujian         | PHPUnit                                                     |

## Persyaratan

- PHP **8.3 atau lebih baru** dengan ekstensi GD.
- Composer.
- Node.js **20.19 atau lebih baru** dan npm.
- MySQL atau MariaDB.

## Instalasi dan menjalankan aplikasi

### 1. Dapatkan proyek dan instal dependensi

```bash
git clone https://github.com/saepudinasep/laravel13ecommerce.git
cd laravel13ecommerce
composer install
npm ci
```

### 2. Konfigurasi environment

Salin [`.env.example`](.env.example) menjadi `.env`, lalu buat application key.

Windows PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

macOS/Linux:

```bash
cp .env.example .env
php artisan key:generate
```

| Variabel                                                          | Keterangan                                               |
| ----------------------------------------------------------------- | -------------------------------------------------------- |
| `APP_NAME`, `APP_URL`                                             | Nama toko dan alamat aplikasi (dipakai pada link email). |
| `DB_CONNECTION`                                                   | `mysql` atau `mariadb`.                                  |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi database.                                        |
| `QUEUE_CONNECTION`                                                | `database`.                                              |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`                      | Key sandbox Midtrans.                                    |
| `RAJAONGKIR_API_KEY`, `RAJAONGKIR_ORIGIN_ID`                      | Ongkos kirim dan lokasi asal.                            |
| `MAIL_*`                                                          | SMTP. Gunakan `MAIL_MAILER=log` untuk pengujian lokal.   |
| `DEMO_PASSWORD`                                                   | Opsional, password akun demo.                            |

Alamat, nomor telepon, email toko, dan batas waktu pembayaran diatur di [`config/shop.php`](config/shop.php). Email toko juga menerima pemberitahuan pesan kontak.

Jangan commit file `.env`.

### 3. Siapkan database

```bash
php artisan migrate
php artisan db:seed --class=DemoSeeder
```

Seeder membuat brand, kategori, produk contoh, serta akun `admin@demo.test` dan `staff@demo.test`. Jika `DEMO_PASSWORD` kosong, password acak ditampilkan di terminal saat akun dibuat. Foto produk dan banner diunggah lewat panel admin.

### 4. Jalankan aplikasi

```bash
npm run build
php artisan serve
```

Di terminal terpisah:

```bash
php artisan queue:work
php artisan schedule:work
```

## Alur pemesanan

1. Pembeli memilih produk dan varian, memasukkannya ke cart, lalu memilih ongkir dan kupon.
2. Saat checkout, pesanan berstatus **pending** dan stok langsung dipotong.
3. Pembeli membayar lewat Midtrans. Notifikasi yang terverifikasi mengubah pembayaran menjadi **paid** dan dicatat di riwayat pembayaran.
4. Admin atau staff mengubah status menjadi **processing**, lalu **shipped** beserta nomor resi, kemudian **delivered**.
5. Setelah diterima, pembeli bisa menulis review.

Pesanan yang belum dibayar dibatalkan otomatis setelah 24 jam. Jika pembayaran sudah dimulai, status di Midtrans diperiksa dahulu.

## Panel admin dan hak akses

| Role    | Kode  | Akses                                                             |
| ------- | ----- | ----------------------------------------------------------------- |
| Admin   | `ADM` | Seluruh menu.                                                     |
| Staff   | `STF` | Katalog, pesanan, stok, review, pesan kontak, dan profil sendiri. |
| Pembeli | `USR` | Belanja dan akun sendiri.                                         |

Ubah role lewat terminal:

```bash
php artisan user:role email@contoh.com STF
```

## Struktur proyek

```text
app/          Controller, model, service, command, dan notifikasi
config/       Konfigurasi aplikasi, termasuk batas waktu pembayaran
database/     Migration, factory, dan seeder
public/       Aset statis, hasil build, dan file upload
resources/    Blade, CSS, dan JavaScript
routes/       Route web, auth, dan jadwal
tests/        Test unit dan fitur
```

## Kontrak API

Aplikasi ini merender halaman dengan Blade, sehingga sebagian besar aksi memakai form web (session dan CSRF) dan membalas dengan redirect. Endpoint berikut membalas JSON.

### `GET /cart/shipping/locations/{level}`

Daftar wilayah untuk perhitungan ongkir. Publik, dibatasi 60 request per menit. Kirim header `Accept: application/json`.

| Parameter | Letak | Keterangan                                          |
| --------- | ----- | --------------------------------------------------- |
| `level`   | path  | `province`, `city`, `district`, atau `subdistrict`. |
| `parent`  | query | ID wilayah induk. Wajib selain untuk `province`.    |

```http
GET /cart/shipping/locations/city?parent=1
Accept: application/json
```

**Respons 200** (data dari RajaOngkir, nilai di bawah hanya contoh)

```json
{ "data": [{ "id": 10, "name": "Nama Kota" }] }
```

Untuk `subdistrict`, setiap item juga memuat `zip_code`.

| Status | Arti                              |
| ------ | --------------------------------- |
| `404`  | `level` tidak dikenal.            |
| `422`  | `parent` kosong atau tidak valid. |
| `429`  | Terlalu banyak request.           |
| `502`  | Layanan wilayah gagal diakses.    |

### `POST /midtrans/notification`

Menerima notifikasi pembayaran dari Midtrans. Tanpa login dan CSRF, keasliannya diperiksa lewat signature, lalu status diverifikasi ulang ke Midtrans.

| Field            | Wajib | Keterangan                                                                  |
| ---------------- | ----- | --------------------------------------------------------------------------- |
| `order_id`       | Ya    | Reference pesanan, maksimal 50 karakter.                                    |
| `status_code`    | Ya    | Maksimal 3 karakter.                                                        |
| `gross_amount`   | Ya    | String, contoh `"100000.00"`.                                               |
| `signature_key`  | Ya    | 128 karakter: `SHA512(order_id + status_code + gross_amount + server_key)`. |
| `transaction_id` | Tidak | ID transaksi Midtrans.                                                      |

```json
{
    "order_id": "00000000-0000-0000-0000-000000000000",
    "status_code": "200",
    "gross_amount": "100000.00",
    "signature_key": "<128 karakter hex>",
    "transaction_id": "contoh-transaction-id"
}
```

**Respons 200**

```json
{ "message": "Notification processed." }
```

| Status | `message` atau arti                                             |
| ------ | --------------------------------------------------------------- |
| `403`  | `Invalid signature.`                                            |
| `404`  | Pesanan tidak ditemukan.                                        |
| `422`  | `Invalid notification.` atau `Transaction verification failed.` |
| `500`  | Midtrans tidak bisa dihubungi atau server key belum diisi.      |

## Perintah pengembangan

| Perintah                            | Kegunaan                                                                                              |
| ----------------------------------- | ----------------------------------------------------------------------------------------------------- |
| `composer run dev`                  | Server, queue, log, dan Vite sekaligus (log membutuhkan ekstensi `pcntl`, tidak tersedia di Windows). |
| `php artisan serve`                 | Server lokal.                                                                                         |
| `npm run build`                     | Build aset produksi.                                                                                  |
| `php artisan test`                  | Menjalankan test.                                                                                     |
| `php artisan orders:cancel-expired` | Membatalkan pesanan kedaluwarsa secara manual.                                                        |
| `php artisan variants:backfill`     | Membuat varian default untuk data produk lama.                                                        |

## Catatan deployment

1. Arahkan document root ke folder `public/`.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` ke domain HTTPS.
3. Jalankan `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan migrate --force`, dan `php artisan optimize`.
4. Pasang cron per menit untuk `php artisan schedule:run`, dan jalankan `queue:work` sebagai service. Di shared hosting, gunakan cron `queue:work --stop-when-empty --max-time=50`.
5. Daftarkan URL `/midtrans/notification` di dashboard Midtrans.
6. Pastikan `storage/` dan `public/uploads/` bisa ditulis serta ikut dicadangkan.
7. Ganti password akun demo, dan jangan bagikan akun admin ke publik.

Integrasi Midtrans saat ini memakai URL sandbox.

## Kontribusi

Laporan bug dan usulan perbaikan dapat disampaikan lewat fitur issue di repositori. Sertakan langkah reproduksi dan hasil yang diharapkan, tanpa kredensial atau data pribadi.

Untuk mengusulkan perubahan, buat branch dari versi terbaru, lakukan perubahan yang terfokus, jalankan `php artisan test`, lalu ajukan pull request.
