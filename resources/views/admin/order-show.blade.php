<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6">
        <h1 class="text-2xl font-bold mb-6">Order #ORD-{{ $order->id }}</h1>
        @if (session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">{{ $errors->first() }}</div>
        @endif
        <div class="max-w-3xl bg-white p-6 rounded-xl space-y-4">
            <p>Customer: {{ $order->user->name }} ({{ $order->user->email }})</p>
            <p>Recipient: {{ $order->shipping_name }} | {{ $order->shipping_phone }}</p>
            <p class="whitespace-pre-line">Address: {{ $order->shipping_address }}</p>
            <p>Order status: {{ ucfirst($order->status) }} | Payment:
                {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</p>
            <table class="w-full text-left">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>Rp {{ number_format($item->unit_price, 2, ',', '.') }}</td>
                            <td>{{ $item->quantity }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p>Subtotal: Rp {{ number_format($order->subtotal, 2, ',', '.') }} | Discount {{ $order->coupon_code }}:
                Rp {{ number_format($order->discount, 2, ',', '.') }} | Tax: Rp
                {{ number_format($order->tax, 2, ',', '.') }} | Shipping {{ $order->shipping_service }}: Rp
                {{ number_format($order->shipping_cost, 0, ',', '.') }} | Total: <strong>Rp
                    {{ number_format($order->total, 0, ',', '.') }}</strong></p>
            @if ($order->shipping_destination)
                <p>Shipping destination: {{ $order->shipping_destination }}</p>
            @endif
            @if ($order->tracking_number)
                <p>Tracking number: <strong>{{ $order->tracking_number }}</strong></p>
            @endif
            @include('partials.payment-history')
            <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="flex flex-wrap gap-2">
                @csrf @method('PUT')
                <select name="status" required class="border rounded">
                    <option value="">Change status</option>
                    @if ($order->payment_status === 'paid' && $order->status === 'pending')
                        <option value="processing">Processing</option>
                    @endif
                    @if ($order->payment_status === 'paid' && $order->status === 'processing')
                        <option value="shipped">Shipped</option>
                    @endif
                    @if ($order->payment_status === 'paid' && $order->status === 'shipped')
                        <option value="delivered">Delivered</option>
                    @endif
                    @if ($order->payment_status === 'paid' && $order->status === 'shipped')
                        <option value="shipped">Update tracking number</option>
                    @endif
                    @if ($order->status === 'pending' && $order->payment_status === 'unpaid' && !$order->payment_request_started_at)
                        <option value="cancelled">Cancel order</option>
                    @endif
                </select>
                @if ($order->payment_status === 'paid' && in_array($order->status, ['processing', 'shipped']))
                    <input name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}"
                        placeholder="Tracking number (required for Shipped)" maxlength="50"
                        class="border rounded px-3 py-2 w-72">
                @endif
                <button class="bg-primary text-white px-4 py-2 rounded">Update</button>
            </form>
            <p class="text-sm text-gray-500">Orders with a started payment request cannot be cancelled until Midtrans
                confirms cancellation or expiry. Paid orders require a separate refund.</p>
            <a href="{{ route('admin.orders') }}" class="text-primary">Back to orders</a>
        </div>
    </main>
</x-admin-layout>
