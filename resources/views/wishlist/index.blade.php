<x-app-layout>
    {{-- PAGE BANNER --}}
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">

        <div class="absolute inset-0 bg-black bg-opacity-40"></div>

        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Wishlist</h2>

            <ul class="flex justify-center space-x-2 text-sm">
                <li>
                    <a href="{{ route('home.index') }}" class="hover:text-primary">
                        Home
                    </a>
                </li>
                <li>/</li>
                <li class="text-primary">Wishlist</li>
            </ul>
        </div>
    </div>

    <section class="py-16">
        <div class="container mx-auto px-4">

            {{-- FLASH MESSAGE --}}
            @if (session('success'))
                <div class="mb-6 p-4 bg-green-100 text-green-700 rounded-lg">
                    <i class="fa-solid fa-circle-check mr-2"></i>
                    {{ session('success') }}
                </div>
            @endif

            @if (session('info'))
                <div class="mb-6 p-4 bg-blue-100 text-blue-700 rounded-lg">
                    <i class="fa-solid fa-circle-info mr-2"></i>
                    {{ session('info') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">
                    <i class="fa-solid fa-circle-exclamation mr-2"></i>
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- EMPTY WISHLIST --}}
            @if ($wishlistItems->isEmpty())

                <div id="empty-wishlist" class="text-center py-10">

                    <img src="{{ asset('assets/images/wishlist.png') }}" alt="Empty Wishlist"
                        class="mx-auto mb-6 max-w-xs">

                    <h2 class="text-2xl font-bold mb-4">
                        There are no more items in your wishlist
                    </h2>

                    <p class="text-gray-500 mb-6">
                        No item found in your wishlist.
                    </p>

                    <a href="{{ route('shop.index') }}"
                        class="inline-block bg-primary text-white px-6 py-3 rounded hover:bg-sky-800 transition">
                        Continue Shopping
                    </a>

                </div>
            @else
                {{-- WISHLIST CONTENT --}}
                <div id="wishlist-content">

                    <div class="overflow-x-auto mb-8">

                        <table class="w-full min-w-[850px] wishlist-table">

                            <thead class="bg-gray-100 border-b">
                                <tr>
                                    <th class="py-4 px-4 text-left font-bold text-gray-700">
                                        Image
                                    </th>

                                    <th class="py-4 px-4 text-left font-bold text-gray-700">
                                        Product Information
                                    </th>

                                    <th class="py-4 px-4 text-left font-bold text-gray-700">
                                        Quantity
                                    </th>

                                    <th class="py-4 px-4 text-left font-bold text-gray-700">
                                        Total Price
                                    </th>

                                    <th class="py-4 px-4 text-center font-bold text-gray-700">
                                        Add to Cart
                                    </th>

                                    <th class="py-4 px-4 text-center font-bold text-gray-700">
                                        Action
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">

                                @foreach ($wishlistItems as $item)
                                    @php
                                        $product = $wishlist->model($item->rowId);
                                    @endphp

                                    <tr>

                                        {{-- PRODUCT IMAGE --}}
                                        <td class="py-4 px-4">

                                            @if ($product)
                                                <a href="{{ route('shop.product.details', $product->slug) }}">
                                                    <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}"
                                                        alt="{{ $product->name }}"
                                                        class="w-20 h-20 object-cover rounded">
                                                </a>
                                            @else
                                                <div
                                                    class="w-20 h-20 bg-gray-100 rounded flex items-center justify-center">
                                                    <i class="fa-solid fa-image text-gray-400"></i>
                                                </div>
                                            @endif

                                        </td>

                                        {{-- PRODUCT INFORMATION --}}
                                        <td class="py-4 px-4">

                                            @if ($product)
                                                <h6 class="font-bold text-gray-800">
                                                    <a href="{{ route('shop.product.details', $product->slug) }}"
                                                        class="hover:text-primary">
                                                        {{ $product->name }}
                                                    </a>
                                                </h6>

                                                <div class="text-sm mt-1">

                                                    @if ($product->sale_price && $product->sale_price < $product->regular_price)
                                                        <span class="line-through text-gray-400 mr-2">
                                                            Rp {{ number_format($product->regular_price, 2, ',', '.') }}
                                                        </span>
                                                    @endif

                                                    <span class="text-primary font-bold">
                                                        Rp {{ number_format($item->price, 2, ',', '.') }}
                                                    </span>

                                                </div>
                                            @else
                                                <h6 class="font-bold text-gray-800">
                                                    {{ $item->name }}
                                                </h6>

                                                <p class="text-sm text-red-500 mt-1">
                                                    Product is no longer available.
                                                </p>
                                            @endif

                                        </td>

                                        {{-- QUANTITY --}}
                                        <td class="py-4 px-4">

                                            <form action="{{ route('wishlist.update', $item->rowId) }}" method="POST"
                                                class="wishlist-quantity-form">

                                                @csrf
                                                @method('PUT')

                                                <div class="flex border rounded w-max overflow-hidden">

                                                    <button type="button" onclick="updateWishlistQty(this, -1)"
                                                        class="px-3 py-2 hover:bg-gray-100 transition">
                                                        -
                                                    </button>

                                                    <input type="number" name="quantity" value="{{ $item->qty }}"
                                                        min="1"
                                                        class="wishlist-quantity w-14 text-center focus:outline-none border-x"
                                                        readonly>

                                                    <button type="button" onclick="updateWishlistQty(this, 1)"
                                                        class="px-3 py-2 hover:bg-gray-100 transition">
                                                        +
                                                    </button>

                                                </div>

                                            </form>

                                        </td>

                                        {{-- TOTAL PRICE --}}
                                        <td class="py-4 px-4 font-bold text-primary">
                                            Rp {{ number_format($item->price * $item->qty, 2, ',', '.') }}
                                        </td>

                                        {{-- ADD TO CART --}}
                                        <td class="py-4 px-4 text-center">

                                            @if ($product)
                                                <form action="{{ route('wishlist.add-to-cart', $item->rowId) }}"
                                                    method="POST">

                                                    @csrf

                                                    <button type="submit"
                                                        class="bg-sky-800 text-white px-4 py-2 rounded hover:bg-primary transition text-sm whitespace-nowrap">

                                                        <i class="fa-solid fa-cart-shopping mr-1"></i>
                                                        Add to Cart

                                                    </button>

                                                </form>
                                            @else
                                                <button type="button" disabled
                                                    class="bg-gray-300 text-gray-500 px-4 py-2 rounded text-sm cursor-not-allowed">
                                                    Unavailable
                                                </button>
                                            @endif

                                        </td>

                                        {{-- REMOVE PRODUCT --}}
                                        <td class="py-4 px-4 text-center">

                                            <form action="{{ route('wishlist.remove', $item->rowId) }}" method="POST"
                                                onsubmit="return confirm('Are you sure you want to remove this product?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                    class="text-gray-400 hover:text-red-500 transition"
                                                    title="Remove product">

                                                    <i class="fa-solid fa-trash-can text-xl"></i>

                                                </button>

                                            </form>

                                        </td>

                                    </tr>
                                @endforeach

                            </tbody>

                        </table>

                    </div>

                    {{-- WISHLIST ACTIONS --}}
                    <div class="flex flex-col sm:flex-row justify-between items-center gap-4">

                        <a href="{{ route('shop.index') }}"
                            class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition w-full sm:w-auto text-center">

                            <i class="fa-solid fa-arrow-left mr-2"></i>
                            Continue Shopping

                        </a>

                        <form action="{{ route('wishlist.clear') }}" method="POST"
                            onsubmit="return confirm('Are you sure you want to clear your wishlist?')"
                            class="w-full sm:w-auto">

                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                class="border border-red-500 text-red-500 px-6 py-3 rounded hover:bg-red-500 hover:text-white transition w-full">

                                <i class="fa-solid fa-trash-can mr-2"></i>
                                Clear Wishlist

                            </button>

                        </form>

                    </div>

                </div>

            @endif

        </div>
    </section>

    {{-- QUANTITY SCRIPT --}}
    <script>
        function updateWishlistQty(button, amount) {
            const form = button.closest('.wishlist-quantity-form');

            if (!form) return;

            const input = form.querySelector('input[name="quantity"]');

            if (!input) return;

            let quantity = parseInt(input.value) || 1;

            quantity += amount;

            if (quantity < 1) {
                quantity = 1;
            }

            input.value = quantity;

            form.requestSubmit();
        }
    </script>

</x-app-layout>
