<x-app-layout>
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Checkout</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home.index') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Checkout</li>
            </ul>
        </div>
    </div>

    <section class="py-16">
        <div class="container mx-auto px-4">
            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-100 text-red-700 rounded" role="alert">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <form action="{{ route('checkout.store') }}" method="POST">
                @csrf
                <div class="flex flex-col lg:flex-row gap-12">

                    <div class="w-full lg:w-7/12">
                        <div class="bg-gray-50 p-8 rounded border">
                            <h4 class="text-xl font-bold mb-6 border-b pb-4">Shipping Details</h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="name" class="block mb-2 text-sm font-medium">Full Name *</label>
                                    <input id="name" type="text" name="name" value="{{ old('name', $address?->name ?? auth()->user()->name) }}" maxlength="255"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required>
                                </div>
                                <div>
                                    <label for="phone" class="block mb-2 text-sm font-medium">Phone Number *</label>
                                    <input id="phone" type="tel" name="phone" value="{{ old('phone', $address?->phone ?? auth()->user()->mobile) }}" maxlength="30"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required>
                                </div>
                                <div>
                                    <label for="postal_code" class="block mb-2 text-sm font-medium">Postal Code *</label>
                                    <input id="postal_code" type="text" name="postal_code" value="{{ $quote['location']['zip_code'] }}" maxlength="20" readonly
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required>
                                </div>
                                <div>
                                    <label for="state" class="block mb-2 text-sm font-medium">Province / State *</label>
                                    <input id="state" type="text" name="state" value="{{ $quote['location']['province_name'] }}" maxlength="100" readonly
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required>
                                </div>
                                <div>
                                    <label for="city" class="block mb-2 text-sm font-medium">Town / City *</label>
                                    <input id="city" type="text" name="city" value="{{ $quote['location']['city_name'] }}" maxlength="100" readonly
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="address" class="block mb-2 text-sm font-medium">House no, Building Name *</label>
                                    <input id="address" type="text" name="address" value="{{ old('address', $address?->address) }}" maxlength="255"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="locality" class="block mb-2 text-sm font-medium">Road Name / Area *</label>
                                    <input id="locality" type="text" name="locality" value="{{ old('locality', $address?->locality) }}" maxlength="255"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="landmark" class="block mb-2 text-sm font-medium">Landmark (optional)</label>
                                    <input id="landmark" type="text" name="landmark" value="{{ old('landmark', $address?->landmark) }}" maxlength="255"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="save_address" value="1" @checked(old('save_address'))>
                                        Save this shipping address to My Account
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-full lg:w-5/12">
                        <div class="bg-gray-50 p-8 rounded border">
                            <h4 class="text-xl font-bold mb-6 border-b pb-4">Your Order</h4>

                            <div class="bg-white rounded border mb-6 overflow-hidden">
                                <p class="p-4 text-sm">Destination: {{ $quote['location']['label'] }}. <a class="text-primary" href="{{ route('cart.index') }}">Change in cart</a></p>
                                <table class="w-full text-left">
                                    <thead>
                                        <tr class="bg-gray-100 border-b">
                                            <th class="p-4 font-bold">Product</th>
                                            <th class="p-4 font-bold text-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        @foreach ($items as $item)
                                            <tr>
                                                <td class="p-4">{{ $item->name }} &times; {{ $item->qty }}</td>
                                                <td class="p-4 text-right">Rp {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="bg-gray-50">
                                        <tr>
                                            <td class="p-4 font-bold">Subtotal</td>
                                            <td class="p-4 text-right">Rp {{ number_format($totals['subtotal'], 2, ',', '.') }}</td>
                                        </tr>
                                        @if (session('cart_coupon'))
                                            <tr><td class="p-4 font-bold">Discount ({{ session('cart_coupon') }})</td><td class="p-4 text-right">- Rp {{ number_format($totals['discount'], 2, ',', '.') }}</td></tr>
                                        @endif
                                        <tr>
                                            <td class="p-4 font-bold">Shipping (JNE {{ $quote['rate']['service'] }})</td>
                                            <td class="p-4 text-right">Rp {{ number_format($totals['shipping'], 0, ',', '.') }}</td>
                                        </tr>
                                        <tr>
                                            <td class="p-4 font-bold">VAT (10%, including rounding)</td>
                                            <td class="p-4 text-right">Rp {{ number_format($totals['tax'], 2, ',', '.') }}</td>
                                        </tr>
                                        <tr class="text-primary text-lg">
                                            <td class="p-4 font-bold">Total</td>
                                            <td class="p-4 text-right font-bold">Rp {{ number_format($totals['total'], 0, ',', '.') }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div class="bg-white border rounded p-4 mb-6">
                                <p class="font-bold text-gray-800">Midtrans Sandbox</p>
                                <p class="text-sm text-gray-500 mt-1">Choose a payment method after placing your order. Payment is confirmed separately.</p>
                            </div>
                            <p class="text-sm text-gray-500 mb-4">Prices and stock are checked when the order is placed. The total is rounded to whole rupiah.</p>
                            <button type="submit"
                                class="w-full inline-block text-center bg-primary text-white font-bold py-4 rounded hover:bg-blue-600 transition shadow-lg">
                                Place Order
                            </button>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </section>

</x-app-layout>
