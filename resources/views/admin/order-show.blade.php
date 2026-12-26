@php
    $rupiah = fn($value) => 'Rp ' . number_format($value, 0, ',', '.');
    $badge = [
        'pending' => 'bg-yellow-100 text-yellow-700',
        'processing' => 'bg-blue-100 text-blue-700',
        'shipped' => 'bg-purple-100 text-purple-700',
        'delivered' => 'bg-green-100 text-green-700',
        'cancelled' => 'bg-red-100 text-red-700',
        'paid' => 'bg-green-100 text-green-700',
    ];
    $paid = $order->payment_status === 'paid';
    $canCancel =
        $order->status === 'pending' && $order->payment_status === 'unpaid' && !$order->payment_request_started_at;
    $canUpdate = ($paid && in_array($order->status, ['pending', 'processing', 'shipped'])) || $canCancel;
@endphp
<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Order #ORD-{{ $order->id }}</h1>
                <p class="text-sm text-gray-500">{{ $order->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                    WIB</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="px-3 py-1 rounded-full text-sm font-semibold {{ $badge[$order->status] ?? 'bg-gray-100' }}">{{ ucfirst($order->status) }}</span>
                <span
                    class="px-3 py-1 rounded-full text-sm font-semibold {{ $badge[$order->payment_status] ?? 'bg-gray-100 text-gray-700' }}">
                    Payment: {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</span>
                <a href="{{ route('admin.orders') }}" class="border bg-white rounded-lg px-4 py-2 text-sm">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Back</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">{{ $errors->first() }}</div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
            <div class="xl:col-span-2 space-y-6">
                <section class="bg-white rounded-xl shadow-sm border p-6">
                    <h2 class="font-bold mb-4">Items</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                                <tr>
                                    <th class="p-3">Product</th>
                                    <th class="p-3 text-right">Price</th>
                                    <th class="p-3 text-center">Qty</th>
                                    <th class="p-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td class="p-3">{{ $item->product_name }}</td>
                                        <td class="p-3 text-right whitespace-nowrap">{{ $rupiah($item->unit_price) }}
                                        </td>
                                        <td class="p-3 text-center">{{ $item->quantity }}</td>
                                        <td class="p-3 text-right whitespace-nowrap">
                                            {{ $rupiah($item->unit_price * $item->quantity) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <dl class="mt-4 ml-auto max-w-xs space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Subtotal</dt>
                            <dd>{{ $rupiah($order->subtotal) }}</dd>
                        </div>
                        @if ($order->discount > 0)
                            <div class="flex justify-between text-green-600">
                                <dt>Discount {{ $order->coupon_code }}</dt>
                                <dd>- {{ $rupiah($order->discount) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Tax</dt>
                            <dd>{{ $rupiah($order->tax) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Shipping {{ $order->shipping_service }}</dt>
                            <dd>{{ $rupiah($order->shipping_cost) }}</dd>
                        </div>
                        <div class="flex justify-between border-t pt-2 text-base font-bold">
                            <dt>Total</dt>
                            <dd>{{ $rupiah($order->total) }}</dd>
                        </div>
                    </dl>
                </section>

                @include('partials.payment-history')
            </div>

            <div class="space-y-6">
                <section class="bg-white rounded-xl shadow-sm border p-6">
                    <h2 class="font-bold mb-4">Update Order</h2>
                    @if ($canUpdate)
                        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="space-y-3">
                            @csrf @method('PUT')
                            <select name="status" required aria-label="Status"
                                class="w-full border rounded-lg px-3 py-2">
                                <option value="">Change status</option>
                                @if ($paid && $order->status === 'pending')
                                    <option value="processing">Processing</option>
                                @endif
                                @if ($paid && $order->status === 'processing')
                                    <option value="shipped">Shipped</option>
                                @endif
                                @if ($paid && $order->status === 'shipped')
                                    <option value="delivered">Delivered</option>
                                    <option value="shipped">Update tracking number</option>
                                @endif
                                @if ($canCancel)
                                    <option value="cancelled">Cancel order</option>
                                @endif
                            </select>
                            @if ($paid && in_array($order->status, ['processing', 'shipped']))
                                <input name="tracking_number"
                                    value="{{ old('tracking_number', $order->tracking_number) }}"
                                    placeholder="Tracking number" maxlength="50"
                                    class="w-full border rounded-lg px-3 py-2">
                                <p class="text-xs text-gray-500">Wajib diisi untuk status Shipped.</p>
                            @endif
                            <button class="w-full bg-primary text-white px-4 py-2 rounded-lg">Update</button>
                        </form>
                    @else
                        <p class="text-sm text-gray-500">Tidak ada perubahan status yang tersedia.</p>
                    @endif
                    <p class="text-xs text-gray-500 mt-4">Orders with a started payment request cannot be cancelled
                        until
                        Midtrans confirms cancellation or expiry. Paid orders require a separate refund.</p>
                </section>

                <section class="bg-white rounded-xl shadow-sm border p-6 text-sm space-y-4">
                    <div>
                        <h2 class="font-bold mb-1">Customer</h2>
                        <p>{{ $order->user->name }}</p>
                        <p class="text-gray-500 break-all">{{ $order->user->email }}</p>
                    </div>
                    <div>
                        <h2 class="font-bold mb-1">Shipping Address</h2>
                        <p>{{ $order->shipping_name }} · {{ $order->shipping_phone }}</p>
                        <p class="text-gray-500 whitespace-pre-line">{{ $order->shipping_address }}</p>
                    </div>
                    @if ($order->shipping_destination)
                        <div>
                            <h2 class="font-bold mb-1">Destination</h2>
                            <p class="text-gray-500">{{ $order->shipping_destination }}</p>
                        </div>
                    @endif
                    @if ($order->tracking_number)
                        <div>
                            <h2 class="font-bold mb-1">Tracking Number</h2>
                            <p class="select-all">{{ $order->tracking_number }}</p>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </main>
</x-admin-layout>
