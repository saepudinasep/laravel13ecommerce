<x-app-layout>
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Order Details</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home.index') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Order #{{ $order->id }}</li>
            </ul>
        </div>
    </div>
    <section class="py-16">
        <div class="container mx-auto px-4 max-w-4xl">
            <div class="bg-gray-50 p-8 md:p-12 rounded border text-center">

                @if ($order->status !== 'cancelled')
                    <div
                        class="mb-6 inline-flex items-center justify-center w-20 h-20 bg-green-100 text-green-500 rounded-full">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                @endif

                <h2 class="text-3xl font-bold text-gray-800 mb-2">Order #ORD-{{ $order->id }}</h2>
                <p class="text-lg mb-4">Order status: {{ ucfirst($order->status) }}. Payment status:
                    {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}.</p>
                @if (session('success'))
                    <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 p-4 bg-red-100 text-red-700 rounded" role="alert">{{ session('error') }}</div>
                @endif
                @if ($order->status === 'pending' && $order->payment_status === 'unpaid')
                    <p class="text-red-500 mb-4">Bayar sebelum
                        {{ $order->created_at->addHours(config('shop.payment_expiry_hours'))->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                        WIB,
                        atau pesanan dibatalkan otomatis.</p>
                @endif
                @if ($order->payment_status === 'unpaid')
                    <p class="text-sm text-gray-500 mb-8">Your order is not paid until payment is confirmed by the
                        server.</p>
                @endif

                @if ($order->status !== 'cancelled' && $order->payment_status === 'paid')
                    @php
                        $level = array_search($order->status, ['pending', 'processing', 'shipped', 'delivered']);
                    @endphp
                    <div class="bg-white p-6 rounded border mb-8">
                        <ol class="grid grid-cols-4 gap-2 text-sm">
                            @foreach (['Dibayar', 'Diproses', 'Dikirim', 'Diterima'] as $i => $label)
                                <li
                                    class="border-t-4 pt-2 {{ $i <= $level ? 'border-primary text-primary font-bold' : 'border-gray-200 text-gray-400' }}">
                                    {{ $label }}
                                </li>
                            @endforeach
                        </ol>
                        @if ($order->status === 'shipped' && $order->user_id === auth()->id())
                            <form id="received-form" method="POST" action="{{ route('orders.received', $order) }}"
                                class="mb-8">
                                @csrf
                                <button class="bg-primary text-white px-6 py-3 rounded">
                                    <i class="fa-solid fa-box-open mr-1"></i> Pesanan Diterima
                                </button>
                            </form>
                            <script>
                                document.getElementById('received-form').addEventListener('submit', function(event) {
                                    event.preventDefault();
                                    const form = this;
                                    Swal.fire({
                                        title: 'Barang sudah diterima?',
                                        text: 'Status tidak bisa dikembalikan.',
                                        icon: 'question',
                                        showCancelButton: true,
                                        confirmButtonText: 'Sudah diterima',
                                        cancelButtonText: 'Belum',
                                    }).then(result => result.isConfirmed && form.submit());
                                });
                            </script>
                        @endif
                        @if ($order->tracking_number)
                            <p class="mt-4">No. resi {{ $order->shipping_service }}:
                                <strong class="select-all">{{ $order->tracking_number }}</strong>
                            </p>
                        @endif
                    </div>
                @endif




                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 text-left mb-10">
                    <div class="bg-white p-6 rounded border">
                        <h4 class="font-bold border-b pb-2 mb-4">Order Details</h4>
                        <ul class="space-y-2 text-sm">
                            <li class="flex justify-between"><span>Date:</span> <span
                                    class="font-medium">{{ $order->created_at->format('M d, Y') }}</span></li>
                            <li class="flex justify-between"><span>Subtotal:</span> <span>Rp
                                    {{ number_format($order->subtotal, 2, ',', '.') }}</span></li>
                            @if ($order->coupon_code)
                                <li class="flex justify-between"><span>Discount ({{ $order->coupon_code }}):</span>
                                    <span>- Rp {{ number_format($order->discount, 2, ',', '.') }}</span>
                                </li>
                            @endif
                            <li class="flex justify-between"><span>Tax (including rounding):</span> <span>Rp
                                    {{ number_format($order->tax, 2, ',', '.') }}</span></li>
                            <li class="flex justify-between"><span>Shipping {{ $order->shipping_service }}:</span>
                                <span>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                            </li>
                            <li class="flex justify-between"><span>Total:</span> <span
                                    class="font-medium text-primary">Rp
                                    {{ number_format($order->total, 0, ',', '.') }}</span></li>
                            <li class="flex justify-between"><span>Payment:</span> <span class="font-medium">Midtrans
                                    Sandbox</span></li>
                            @foreach ($order->items as $item)
                                <li class="flex justify-between gap-4"><span>{{ $item->product_name }} &times;
                                        {{ $item->quantity }}</span><span>Rp
                                        {{ number_format($item->unit_price, 2, ',', '.') }} / item</span></li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-white p-6 rounded border">
                        <h4 class="font-bold border-b pb-2 mb-4">Shipping To</h4>
                        <address class="text-sm not-italic leading-relaxed">
                            <span class="font-bold block">{{ $order->shipping_name }}</span>
                            <span class="block whitespace-pre-line">{{ $order->shipping_address }}</span>
                            Phone: {{ $order->shipping_phone }}
                        </address>
                    </div>
                </div>

                @if ($order->status === 'pending' && $order->payment_status === 'unpaid')
                    <div class="mb-6">
                        @if ($order->snap_token)
                            <button id="pay-button" type="button"
                                class="bg-primary text-white px-8 py-3 rounded font-bold">Pay with Midtrans
                                Sandbox</button>
                        @elseif ($order->payment_request_started_at)
                            <p class="text-red-700">Payment could not be prepared. Please contact the administrator to
                                reconcile this order.</p>
                        @else
                            <form method="POST" action="{{ route('orders.pay', $order) }}">
                                @csrf
                                <button type="submit" class="bg-primary text-white px-8 py-3 rounded font-bold">Prepare
                                    payment</button>
                            </form>
                        @endif
                    </div>
                @endif
                <div class="flex flex-wrap justify-center gap-4">
                    <a href="{{ route('shop.index') }}"
                        class="bg-primary text-white px-8 py-3 rounded font-bold hover:bg-blue-600 transition shadow-lg">
                        Continue Shopping
                    </a>
                    <a href="{{ route('users.index', ['tab' => 'orders']) }}"
                        class="bg-white border border-gray-300 px-8 py-3 rounded font-bold hover:bg-gray-100 transition">
                        View Order History
                    </a>
                </div>
            </div>
        </div>
    </section>
    @if ($order->status === 'pending' && $order->payment_status === 'unpaid' && $order->snap_token)
        <script src="https://app.sandbox.midtrans.com/snap/snap.js"
            data-client-key="{{ config('services.midtrans.client_key') }}"></script>
        <script>
            document.getElementById('pay-button').addEventListener('click', () => {
                if (!window.snap) {
                    alert('Unable to load payment. Please try again later.');
                    return;
                }
                window.snap.pay({{ Js::from($order->snap_token) }}, {
                    onSuccess: () => location.reload(),
                    onPending: () => location.reload(),
                    onError: () => alert('Payment failed. Please try again or contact the administrator.')
                });
            });
        </script>
    @endif
</x-app-layout>
