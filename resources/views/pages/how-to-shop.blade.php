<x-app-layout>
    <section class="container mx-auto px-4 py-16 max-w-3xl">
        <h1 class="text-3xl font-bold mb-6">How to Shop</h1>
        <ol class="list-decimal pl-5 space-y-3">
            <li>Daftar atau login ke akun Anda.</li>
            <li>Pilih produk, tentukan ukuran atau warna, lalu masukkan ke keranjang.</li>
            <li>Di keranjang, hitung ongkos kirim dan pakai kupon bila ada.</li>
            <li>Lanjutkan ke checkout dan isi alamat pengiriman.</li>
            <li>Bayar lewat Midtrans dalam {{ config('shop.payment_expiry_hours') }} jam.</li>
            <li>Pantau status dan nomor resi di halaman pesanan.</li>
        </ol>
    </section>
</x-app-layout>
