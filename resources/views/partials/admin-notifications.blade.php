@php
    $alerts = collect();

    foreach (\App\Models\Order::where('status', 'pending')->where('payment_status', 'paid')->latest('id')->take(5)->get() as $order) {
        $alerts->push(['fa-cart-shopping', "ORD-{$order->id} sudah dibayar, menunggu diproses", route('admin.orders.show', $order->id)]);
    }

    foreach (\App\Models\Product::where('status', true)->where('quantity', '<=', 5)->orderBy('quantity')->take(5)->get() as $product) {
        $alerts->push(['fa-box', "Stok {$product->name} tinggal {$product->quantity}", route('admin.product.edit', $product->id)]);
    }

    $messages = \App\Models\ContactMessage::where('created_at', '>=', now()->subDays(3))->count();
    if ($messages) {
        $alerts->push(['fa-envelope', "{$messages} pesan baru (3 hari terakhir)", route('admin.contact-messages.index')]);
    }

    $reviews = \App\Models\Review::where('created_at', '>=', now()->subDays(3))->count();
    if ($reviews) {
        $alerts->push(['fa-star', "{$reviews} review baru (3 hari terakhir)", route('admin.reviews')]);
    }
@endphp
<details class="relative" id="admin-notifications">
    <summary class="list-none cursor-pointer relative text-gray-500 hover:text-primary" aria-label="Notifications">
        <i class="fa-regular fa-bell text-xl"></i>
        @if ($alerts->isNotEmpty())
            <span class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] rounded-full min-w-[16px] h-4 px-1 flex items-center justify-center">{{ $alerts->count() }}</span>
        @endif
    </summary>
    <div class="absolute right-0 mt-3 w-72 max-h-96 overflow-y-auto bg-white border rounded-lg shadow-xl z-50">
        <p class="font-bold text-sm px-4 py-3 border-b">Notifications</p>
        @forelse ($alerts as [$icon, $text, $url])
            <a href="{{ $url }}" class="flex gap-3 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 border-b">
                <i class="fa-solid {{ $icon }} mt-1 text-primary w-4"></i>
                <span>{{ $text }}</span>
            </a>
        @empty
            <p class="px-4 py-3 text-sm text-gray-500">Tidak ada notifikasi.</p>
        @endforelse
    </div>
</details>
<script>
    // Tutup saat klik di luar
    document.addEventListener('click', event => {
        const box = document.getElementById('admin-notifications');
        if (!box.contains(event.target)) box.open = false;
    });
</script>
