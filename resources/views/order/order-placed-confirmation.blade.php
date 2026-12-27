@php
    $rupiah = fn($value) => 'Rp ' . number_format($value, 0, ',', '.');
    $unpaid = $order->status === 'pending' && $order->payment_status === 'unpaid';
    $cancelled = $order->status === 'cancelled';
    [$icon, $color] = match (true) {
        $cancelled => ['fa-xmark', 'bg-red-100 text-red-500'],
        $unpaid => ['fa-clock', 'bg-yellow-100 text-yellow-600'],
        default => ['fa-check', 'bg-green-100 text-green-500'],
    };
@endphp
<x-app-layout>
    <div class="relative bg-sky-700 text-white h-48 sm:h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Order Details</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home.index') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li>Order #{{ $order->id }}</li>
            </ul>
        </div>
    </div>

    <section class="py-10 sm:py-16">
        <div class="container mx-auto px-4 max-w-4xl space-y-6">
            {{-- Status dan aksi utama --}}
            <div class="bg-gray-50 border rounded-xl p-6 sm:p-8 text-center">
                <div
                    class="mb-4 inline-flex items-center justify-center w-16 h-16 rounded-full text-2xl {{ $color }}">
                    <i class="fa-solid {{ $icon }}"></i>
                </div>
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-800 mb-2">Order #ORD-{{ $order->id }}</h2>
                <p>Order status: <strong>{{ ucfirst($order->status) }}</strong> · Payment status:
                    <strong>{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</strong>
                </p>

                @foreach (['success' => 'bg-green-100 text-green-700', 'error' => 'bg-red-100 text-red-700'] as $type => $style)
                    @if (session($type))
                        <div class="mt-4 p-4 rounded {{ $style }}" role="alert">{{ session($type) }}</div>
                    @endif
                @endforeach

                @if ($unpaid)
                    <p class="text-red-500 mt-4">Bayar sebelum
                        {{ $order->created_at->addHours(config('shop.payment_expiry_hours'))->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                        WIB, atau pesanan dibatalkan otomatis.</p>
                    <div class="mt-4">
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
                    <p class="text-xs text-gray-500 mt-3">Status menjadi lunas setelah pembayaran dikonfirmasi server.
                    </p>
                @endif
            </div>

            {{-- Progres pengiriman --}}
            @if (!$cancelled && $order->payment_status === 'paid')
                @php
                    $level = array_search($order->status, ['pending', 'processing', 'shipped', 'delivered']);
                @endphp
                <div class="bg-white p-6 rounded-xl border text-center">
                    <ol class="grid grid-cols-4 gap-2 text-xs sm:text-sm">
                        @foreach (['Dibayar', 'Diproses', 'Dikirim', 'Diterima'] as $i => $label)
                            <li
                                class="border-t-4 pt-2 {{ $i <= $level ? 'border-primary text-primary font-bold' : 'border-gray-200 text-gray-400' }}">
                                {{ $label }}</li>
                        @endforeach
                    </ol>

                    @if ($order->tracking_number)
                        <p class="mt-5">No. resi {{ $order->shipping_service }}:
                            <strong class="select-all">{{ $order->tracking_number }}</strong>
                        </p>
                    @endif

                    @if ($order->status === 'shipped' && $order->user_id === auth()->id())
                        <form id="received-form" method="POST" action="{{ route('orders.received', $order) }}"
                            class="mt-5">
                            @csrf
                            <button class="bg-primary text-white px-6 py-3 rounded font-bold">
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
                </div>
            @endif

            {{-- Barang --}}
            <div class="bg-white p-6 rounded-xl border">
                <h4 class="font-bold border-b pb-2 mb-2">Produk</h4>
                <ul class="divide-y text-sm">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-4 py-3">
                            <span>{{ $item->product_name }}
                                <span class="block text-gray-500">{{ $item->quantity }} &times;
                                    {{ $rupiah($item->unit_price) }}</span></span>
                            <span
                                class="whitespace-nowrap font-medium">{{ $rupiah($item->unit_price * $item->quantity) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                <div class="bg-white p-6 rounded-xl border">
                    <h4 class="font-bold border-b pb-2 mb-4">Ringkasan</h4>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt>Date</dt>
                            <dd>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>Subtotal</dt>
                            <dd>{{ $rupiah($order->subtotal) }}</dd>
                        </div>
                        @if ($order->coupon_code)
                            <div class="flex justify-between text-green-600">
                                <dt>Discount ({{ $order->coupon_code }})</dt>
                                <dd>- {{ $rupiah($order->discount) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <dt>Tax (including rounding)</dt>
                            <dd>{{ $rupiah($order->tax) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>Shipping {{ $order->shipping_service }}</dt>
                            <dd>{{ $rupiah($order->shipping_cost) }}</dd>
                        </div>
                        <div class="flex justify-between border-t pt-2 text-base font-bold">
                            <dt>Total</dt>
                            <dd class="text-primary">{{ $rupiah($order->total) }}</dd>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <dt>Payment</dt>
                            <dd>Midtrans Sandbox</dd>
                        </div>
                    </dl>
                </div>

                <div class="bg-white p-6 rounded-xl border">
                    <h4 class="font-bold border-b pb-2 mb-4">Shipping To</h4>
                    <address class="text-sm not-italic leading-relaxed">
                        <span class="font-bold block">{{ $order->shipping_name }}</span>
                        <span class="block whitespace-pre-line">{{ $order->shipping_address }}</span>
                        Phone: {{ $order->shipping_phone }}
                    </address>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row justify-center gap-3 text-center">
                <a href="{{ route('shop.index') }}"
                    class="bg-primary text-white px-8 py-3 rounded font-bold hover:bg-blue-600">Continue Shopping</a>
                <a href="{{ route('users.index', ['tab' => 'orders']) }}"
                    class="bg-white border border-gray-300 px-8 py-3 rounded font-bold hover:bg-gray-100">View Order
                    History</a>
            </div>
        </div>
    </section>

    @if ($unpaid && $order->snap_token)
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
