<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6">
        <h1 class="text-2xl font-bold mb-6">Stock History</h1>
        <div class="bg-white p-6 rounded-xl overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b">
                        @foreach (['Date', 'Product', 'Variant', 'Type', 'Change', 'Stock After', 'Order', 'By'] as $heading)
                            <th class="p-2">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr class="border-b">
                            <td class="p-2">{{ $movement->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td>
                            <td class="p-2">{{ $movement->product->name }}</td>
                            <td class="p-2">{{ $movement->variant_name ?? '-' }}</td>
                            <td class="p-2">{{ ucfirst($movement->type) }}</td>
                            <td class="p-2 {{ $movement->quantity_change > 0 ? 'text-green-600' : 'text-red-500' }}">
                                {{ sprintf('%+d', $movement->quantity_change) }}</td>
                            <td class="p-2">{{ $movement->stock_after }}</td>
                            <td class="p-2">
                                @if ($movement->order_id)
                                    <a class="text-primary" href="{{ route('admin.orders.show', $movement->order_id) }}">ORD-{{ $movement->order_id }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-2">{{ $movement->user?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-4 text-center text-gray-500">No stock movements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $movements->links() }}</div>
        </div>
    </main>
</x-admin-layout>
