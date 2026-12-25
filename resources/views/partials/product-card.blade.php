@php
    $onSale = $product->sale_price && $product->sale_price < $product->regular_price;
@endphp
<a href="{{ route('shop.product.details', $product->slug) }}" class="group block text-center">
    <div class="bg-gray-50 rounded-xl overflow-hidden aspect-square">
        <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}" alt="{{ $product->name }}"
            class="w-full h-full object-contain group-hover:scale-105 transition">
    </div>
    <h3 class="mt-3 font-semibold text-gray-700 group-hover:text-primary">{{ $product->name }}</h3>
    <p class="text-sm">
        @if ($onSale)
            <span class="line-through text-gray-400">Rp {{ number_format($product->regular_price, 0, ',', '.') }}</span>
        @endif
        <span class="font-bold text-primary">Rp
            {{ number_format($onSale ? $product->sale_price : $product->regular_price, 0, ',', '.') }}</span>
    </p>
</a>
