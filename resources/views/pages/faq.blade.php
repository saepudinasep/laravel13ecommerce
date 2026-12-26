@php
    $questions = [
        'Apakah ini toko sungguhan?' => 'Bukan. Ini proyek portofolio, jadi tidak ada barang yang dikirim dan pembayaran memakai mode sandbox.',
        'Berapa lama batas waktu pembayaran?' => config('shop.payment_expiry_hours') . ' jam. Lewat dari itu pesanan dibatalkan otomatis.',
        'Di mana saya melihat nomor resi?' => 'Buka halaman pesanan. Nomor resi muncul setelah pesanan dikirim.',
        'Kapan saya bisa menulis review?' => 'Setelah status pesanan produk tersebut Delivered.',
        'Bisakah kupon dipakai berkali-kali?' => 'Tergantung batas pemakaian masing-masing kupon.',
    ];
@endphp
<x-app-layout>
    <section class="container mx-auto px-4 py-16 max-w-3xl">
        <h1 class="text-3xl font-bold mb-6">FAQ</h1>
        <div class="space-y-3">
            @foreach ($questions as $question => $answer)
                <details class="border rounded-lg p-4">
                    <summary class="font-semibold cursor-pointer">{{ $question }}</summary>
                    <p class="mt-3 text-gray-600">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </section>
</x-app-layout>
