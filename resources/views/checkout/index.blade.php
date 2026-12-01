<div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-gray-100 border-b">
                <th class="p-4 font-bold">Order</th>
                <th class="p-4 font-bold">Date</th>
                <th class="p-4 font-bold">Total</th>
                <th class="p-4 font-bold">Payment</th>
                <th class="p-4 font-bold">Status</th>
                <th class="p-4 font-bold">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse ($orders as $order)
                <tr>
                    <td class="p-4">#ORD-{{ $order->id }}</td>
                    <td class="p-4">{{ $order->created_at->format('M d, Y') }}</td>
                    <td class="p-4">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    <td class="p-4">{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</td>
                    <td class="p-4">{{ ucfirst($order->status) }}</td>
                    <td class="p-4"><a class="text-primary hover:underline" href="{{ route('orders.show', $order) }}">View</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-4 text-gray-500">No orders yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
