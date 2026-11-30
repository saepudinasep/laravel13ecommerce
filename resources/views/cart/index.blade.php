<x-app-layout>
    {{-- PAGE BANNER --}}
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">

        <div class="absolute inset-0 bg-black bg-opacity-40"></div>

        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Cart</h2>

            <ul class="flex justify-center space-x-2 text-sm">
                <li>
                    <a href="{{ route('home.index') }}" class="hover:text-primary">
                        Home
                    </a>
                </li>
                <li>/</li>
                <li class="text-primary">Cart</li>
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

            @php
                $cart = Cart::instance('cart');
                $cartItems = $cart->content();

                $subtotal = $cart->subTotal();
                $tax = $cart->subTax();
                $total = $cart->total();
            @endphp

            {{-- EMPTY CART --}}
            @if ($cartItems->isEmpty())

                <div id="empty-cart" class="text-center py-10">

                    <img src="{{ asset('assets/images/cart.png') }}" alt="Empty Cart" class="mx-auto mb-6 max-w-xs">

                    <h2 class="text-2xl font-bold mb-4">
                        Your Cart is Empty
                    </h2>

                    <p class="text-gray-500 mb-6">
                        No items found in your cart.
                    </p>

                    <a href="{{ route('shop.index') }}"
                        class="inline-block bg-primary text-white px-6 py-3 rounded hover:bg-sky-800 transition">
                        Continue Shopping
                    </a>
                </div>
            @else
                {{-- CART CONTENT --}}
                <div id="cart-content">

                    <div class="overflow-x-auto mb-8">

                        <table class="w-full min-w-[700px] cart-table">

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
                                        Action
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">

                                @foreach ($cartItems as $item)
                                    @php
                                        $product = $cart->model($item->rowId);
                                    @endphp

                                    <tr>

                                        {{-- PRODUCT IMAGE --}}
                                        <td class="py-4 px-4">

                                            @if ($product)
                                                <a href="{{ route('shop.product.details', $product->slug) }}">
                                                    <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}"
                                                        class="w-20 h-20 object-cover rounded"
                                                        alt="{{ $item->name }}">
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
                                                        {{ $item->name }}
                                                    </a>
                                                </h6>
                                            @else
                                                <h6 class="font-bold text-gray-800">
                                                    {{ $item->name }}
                                                </h6>
                                            @endif

                                            <div class="text-sm mt-1">
                                                <span class="text-primary font-bold">
                                                    ${{ number_format($item->price, 2) }}
                                                </span>
                                            </div>

                                        </td>

                                        {{-- QUANTITY --}}
                                        <td class="py-4 px-4">

                                            <form action="{{ route('cart.update', $item->rowId) }}" method="POST"
                                                class="quantity-form">

                                                @csrf
                                                @method('PUT')

                                                <div class="flex border rounded w-max overflow-hidden">

                                                    <button type="button" onclick="updateCartQty(this, -1)"
                                                        class="px-3 py-2 hover:bg-gray-100 transition">
                                                        -
                                                    </button>

                                                    <input type="number" name="quantity" value="{{ $item->qty }}"
                                                        min="1"
                                                        class="w-14 text-center focus:outline-none border-x" readonly>

                                                    <button type="button" onclick="updateCartQty(this, 1)"
                                                        class="px-3 py-2 hover:bg-gray-100 transition">
                                                        +
                                                    </button>

                                                </div>

                                                <noscript>
                                                    <button type="submit" class="text-xs text-primary mt-2">
                                                        Update
                                                    </button>
                                                </noscript>

                                            </form>

                                        </td>

                                        {{-- TOTAL PRICE --}}
                                        <td class="py-4 px-4 font-bold text-primary">

                                            ${{ number_format($item->subtotal, 2) }}

                                        </td>

                                        {{-- REMOVE PRODUCT --}}
                                        <td class="py-4 px-4 text-center">

                                            <form action="{{ route('cart.remove', $item->rowId) }}" method="POST"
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

                    {{-- CART ACTIONS --}}
                    <div class="flex flex-col sm:flex-row justify-between items-center mb-12 gap-4">

                        <a href="{{ route('shop.index') }}"
                            class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition w-full sm:w-auto text-center">

                            <i class="fa-solid fa-arrow-left mr-2"></i>
                            Continue Shopping

                        </a>

                        <div class="flex gap-4 w-full sm:w-auto">

                            <form action="{{ route('cart.clear') }}" method="POST"
                                onsubmit="return confirm('Are you sure you want to clear your cart?')"
                                class="w-full sm:w-auto">

                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                    class="border border-red-500 text-red-500 px-6 py-3 rounded hover:bg-red-500 hover:text-white transition w-full">

                                    <i class="fa-solid fa-trash-can mr-2"></i>
                                    Clear Cart

                                </button>

                            </form>

                        </div>

                    </div>

                    {{-- CART SUMMARY --}}
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                        {{-- SHIPPING --}}
                        <div class="bg-gray-50 p-6 rounded border">

                            <h4 class="font-bold text-lg mb-2">
                                Calculate Shipping
                            </h4>

                            <p class="text-sm text-gray-500 mb-4">
                                Estimate your shipping fee.
                            </p>

                            <form class="space-y-4">

                                <select
                                    class="w-full border p-3 rounded bg-white focus:outline-none focus:border-primary">

                                    <option value="">Select a country...</option>
                                    <option value="Indonesia">Indonesia</option>
                                    <option value="Malaysia">Malaysia</option>
                                    <option value="Singapore">Singapore</option>

                                </select>

                                <select
                                    class="w-full border p-3 rounded bg-white focus:outline-none focus:border-primary">

                                    <option value="">Select a province...</option>
                                    <option value="West Java">West Java</option>
                                    <option value="Central Java">Central Java</option>
                                    <option value="East Java">East Java</option>

                                </select>

                                <input type="text" placeholder="Postcode"
                                    class="w-full border p-3 rounded focus:outline-none focus:border-primary">

                                <button type="button"
                                    class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition w-full">

                                    Update Totals

                                </button>

                            </form>

                        </div>

                        {{-- COUPON --}}
                        <div class="bg-gray-50 p-6 rounded border">

                            <h4 class="font-bold text-lg mb-2">
                                Coupon Code
                            </h4>

                            <p class="text-sm text-gray-500 mb-4">
                                Enter your coupon code if you have one.
                            </p>

                            <form class="space-y-4">

                                <input type="text" placeholder="Enter coupon code..."
                                    class="w-full border p-3 rounded focus:outline-none focus:border-primary">

                                <button type="button"
                                    class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition w-full">

                                    Apply Coupon

                                </button>

                            </form>

                        </div>

                        {{-- CART TOTALS --}}
                        <div class="bg-gray-50 p-6 rounded border">

                            <h4 class="font-bold text-lg mb-4">
                                Cart Totals
                            </h4>

                            <div class="space-y-4 mb-6">

                                {{-- SUBTOTAL --}}
                                <div class="flex justify-between border-b pb-3">
                                    <span class="font-medium">
                                        Subtotal
                                    </span>

                                    <span class="font-bold">
                                        ${{ number_format($subtotal, 2) }}
                                    </span>
                                </div>

                                {{-- TAX --}}
                                <div class="flex justify-between border-b pb-3">
                                    <div>
                                        <span class="font-medium">
                                            Tax
                                        </span>

                                        <p class="text-xs text-gray-500">
                                            10% VAT
                                        </p>
                                    </div>

                                    <span class="font-bold">
                                        ${{ number_format($tax, 2) }}
                                    </span>
                                </div>

                                {{-- SHIPPING --}}
                                <div class="flex justify-between border-b pb-3">
                                    <span class="font-medium">
                                        Shipping
                                    </span>

                                    <span class="text-sm text-gray-500">
                                        Calculated at checkout
                                    </span>
                                </div>

                                {{-- TOTAL --}}
                                <div class="flex justify-between pt-2">
                                    <span class="font-bold text-lg">
                                        Total
                                    </span>

                                    <span class="font-bold text-lg text-primary">
                                        ${{ number_format($total, 2) }}
                                    </span>
                                </div>

                            </div>

                            <a href="#"
                                class="block bg-sky-800 text-white text-center px-6 py-3 rounded hover:bg-primary transition w-full">

                                Proceed To Checkout

                                <i class="fa-solid fa-arrow-right ml-2"></i>

                            </a>

                        </div>

                    </div>

                </div>

            @endif

        </div>
    </section>

    {{-- QUANTITY SCRIPT --}}
    <script>
        function updateCartQty(button, amount) {

            const form = button.closest('.quantity-form');

            if (!form) return;

            const input = form.querySelector('input[name="quantity"]');

            if (!input) return;

            let quantity = parseInt(input.value) || 1;

            quantity += amount;

            if (quantity < 1) {
                quantity = 1;
            }

            input.value = quantity;

            // Simpan perubahan quantity ke session Cart
            form.requestSubmit();
        }
    </script>

</x-app-layout>
