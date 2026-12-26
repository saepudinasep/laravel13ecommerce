<x-app-layout>
    <section class="container mx-auto px-4 py-16 max-w-3xl space-y-4">
        <h1 class="text-3xl font-bold">About Us</h1>
        <p>{{ $storeSettings->name }} adalah toko demo perlengkapan olahraga, sepeda, fitness, dan camping.</p>
        <p>Situs ini adalah proyek portofolio yang dibangun dengan Laravel. Produk yang ditampilkan tidak benar-benar dijual, dan pembayaran memakai Midtrans sandbox.</p>
        <a href="{{ route('shop.index') }}" class="inline-block bg-primary text-white px-6 py-3 rounded">Lihat Produk</a>
    </section>
</x-app-layout>
