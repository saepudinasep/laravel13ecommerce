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

                $subtotal = $totals['subtotal'];
                $total = $totals['total'];
                $tax = $totals['tax'];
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
                                                    Rp {{ number_format($item->price, 2, ',', '.') }}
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

                                            Rp {{ number_format($item->subtotal, 2, ',', '.') }}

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

                            <form id="shipping-location-form" method="POST" action="{{ route('cart.shipping.calculate') }}"
                                data-locations-url="{{ route('cart.shipping.locations', ['level' => '__LEVEL__']) }}" class="space-y-4">
                                @csrf
                                @foreach (['province' => 'Province', 'city' => 'City / Regency', 'district' => 'District', 'subdistrict' => 'Village / Subdistrict'] as $level => $label)
                                    <div>
                                        <label for="shipping-{{ $level }}" class="block text-sm mb-1">{{ $label }}</label>
                                        <select id="shipping-{{ $level }}" name="{{ $level }}" required disabled
                                            class="w-full border p-3 rounded bg-white">
                                            <option value="">Select {{ strtolower($label) }}</option>
                                        </select>
                                    </div>
                                @endforeach
                                <p id="shipping-location-status" class="text-sm text-gray-600" role="status" aria-live="polite">Loading provinces...</p>
                                <button id="retry-shipping-locations" type="button" class="hidden text-primary text-sm">Retry loading locations</button>
                                <button id="find-shipping-rates" disabled class="bg-sky-800 text-white px-6 py-3 rounded w-full disabled:opacity-50">Find JNE rates</button>
                                <noscript><p class="text-sm text-red-700">JavaScript is required to select a shipping destination.</p></noscript>
                            </form>
                            @if (session('shipping_rates'))
                                <form id="shipping-service-form" method="POST" action="{{ route('cart.shipping.select') }}" class="space-y-4 mt-4">
                                    @csrf
                                    <p class="text-sm">Rates for {{ session('shipping_rate_location.label') }}</p>
                                    <label for="rate" class="block text-sm">JNE service</label>
                                    <select id="rate" name="rate" required class="w-full border p-3 rounded bg-white">
                                        <option value="">Select service</option>
                                        @foreach (session('shipping_rates') as $index => $rate)
                                            <option value="{{ $index }}">{{ $rate['service'] }} — Rp {{ number_format($rate['cost'], 0, ',', '.') }} ({{ $rate['etd'] }})</option>
                                        @endforeach
                                    </select>
                                    <button class="bg-sky-800 text-white px-6 py-3 rounded w-full">Update Totals</button>
                                </form>
                            @endif
                            @if ($quote)
                                <p class="mt-4 text-sm">Current shipping: JNE {{ $quote['rate']['service'] }} — {{ $quote['location']['label'] }}</p>
                            @endif
                        </div>

                        {{-- COUPON --}}
                        <div class="bg-gray-50 p-6 rounded border">

                            <h4 class="font-bold text-lg mb-2">
                                Coupon Code
                            </h4>

                            <p class="text-sm text-gray-500 mb-4">
                                Enter your coupon code if you have one.
                            </p>

                            <form action="{{ route('cart.coupon.apply') }}" method="POST" class="space-y-4">
                                @csrf
                                <label for="coupon-code" class="sr-only">Coupon code</label>
                                <input id="coupon-code" name="code" type="text" required maxlength="255" value="{{ session('cart_coupon') }}" placeholder="Enter coupon code..."
                                    class="w-full border p-3 rounded focus:outline-none focus:border-primary">

                                <button type="submit"
                                    class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition w-full">

                                    Apply Coupon

                                </button>

                            </form>
                            @if (session('cart_coupon'))
                                <form action="{{ route('cart.coupon.remove') }}" method="POST" class="mt-3">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 text-sm">Remove coupon</button>
                                </form>
                            @endif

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
                                        Rp {{ number_format($subtotal, 2, ',', '.') }}
                                    </span>
                                </div>

                                @if (session('cart_coupon'))
                                    <div class="flex justify-between border-b pb-3">
                                        <span>Discount ({{ session('cart_coupon') }})</span>
                                        <span>- Rp {{ number_format($totals['discount'], 2, ',', '.') }}</span>
                                    </div>
                                @endif

                                {{-- TAX --}}
                                <div class="flex justify-between border-b pb-3">
                                    <div>
                                        <span class="font-medium">
                                            Tax
                                        </span>

                                        <p class="text-xs text-gray-500">
                                            10% VAT, including rounding
                                        </p>
                                    </div>

                                    <span class="font-bold">
                                        Rp {{ number_format($tax, 2, ',', '.') }}
                                    </span>
                                </div>

                                {{-- SHIPPING --}}
                                <div class="flex justify-between border-b pb-3">
                                    <span class="font-medium">
                                        Shipping
                                    </span>

                                    <span class="text-sm text-gray-500">
                                        {{ $quote ? 'Rp ' . number_format($totals['shipping'], 0, ',', '.') : 'Not calculated' }}
                                    </span>
                                </div>

                                {{-- TOTAL --}}
                                <div class="flex justify-between pt-2">
                                    <span class="font-bold text-lg">
                                        Total
                                    </span>

                                    <span class="font-bold text-lg text-primary">
                                        Rp {{ number_format(round($total), 0, ',', '.') }}
                                    </span>
                                </div>

                            </div>

                            <a href="{{ route('checkout.create') }}"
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
        (() => {
            const form = document.getElementById('shipping-location-form');
            if (!form) return;

            const levels = ['province', 'city', 'district', 'subdistrict'];
            const labels = ['province', 'city / regency', 'district', 'village / subdistrict'];
            const selects = levels.map(level => document.getElementById('shipping-' + level));
            const status = document.getElementById('shipping-location-status');
            const retry = document.getElementById('retry-shipping-locations');
            const submit = document.getElementById('find-shipping-rates');
            const serviceForm = document.getElementById('shipping-service-form');
            let version = 0;
            let failedIndex = 0;

            function resetFrom(index) {
                for (let i = index; i < selects.length; i++) {
                    selects[i].replaceChildren(new Option('Select ' + labels[i], ''));
                    selects[i].disabled = true;
                }
                submit.disabled = true;
            }

            async function load(index) {
                const requestVersion = ++version;
                resetFrom(index);
                retry.classList.add('hidden');
                status.textContent = 'Loading ' + labels[index] + '...';
                const url = new URL(form.dataset.locationsUrl.replace('__LEVEL__', levels[index]), window.location.origin);
                if (index > 0) url.searchParams.set('parent', selects[index - 1].value);

                try {
                    const response = await fetch(url, {headers: {'Accept': 'application/json'}});
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Unable to load locations.');
                    if (requestVersion !== version) return;
                    if (!Array.isArray(result.data) || result.data.length === 0) {
                        status.textContent = 'No ' + labels[index] + ' options found.';
                        return;
                    }
                    for (const location of result.data) {
                        const name = index === 3 ? location.name + ' (' + location.zip_code + ')' : location.name;
                        selects[index].add(new Option(name, location.id));
                    }
                    selects[index].disabled = false;
                    status.textContent = 'Select ' + labels[index] + '.';
                } catch (error) {
                    if (requestVersion !== version) return;
                    failedIndex = index;
                    status.textContent = error.message || 'Unable to load locations.';
                    retry.classList.remove('hidden');
                }
            }

            selects.forEach((select, index) => {
                select.addEventListener('change', () => {
                    ++version;
                    resetFrom(index + 1);
                    retry.classList.add('hidden');
                    if (serviceForm) serviceForm.classList.add('hidden');
                    if (!select.value) {
                        status.textContent = 'Select ' + labels[index] + '.';
                    } else if (index < selects.length - 1) {
                        load(index + 1);
                    } else {
                        status.textContent = 'Find new rates to apply this destination.';
                        submit.disabled = false;
                    }
                });
            });
            retry.addEventListener('click', () => load(failedIndex));
            load(0);
        })();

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
