<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6 bg-gray-100">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Orders</h1>
                <p class="text-sm text-gray-500">Manage and track customer orders</p>
            </div>
        </div>
        @if (session('success'))
            <div class="mb-6 p-4 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-100 text-red-700 rounded">{{ $errors->first() }}</div>
        @endif
        <form method="GET" action="{{ route('admin.orders') }}"
            class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-wrap gap-4">
            <input name="search" value="{{ request('search') }}" maxlength="255"
                placeholder="Order ID or Customer Name..." class="border px-3 py-2 rounded-lg text-sm"
                aria-label="Search">
            <select name="status" class="border px-3 py-2 rounded-lg text-sm" aria-label="Order status">
                <option value="">All statuses</option>
                @foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ request('date') }}"
                class="border px-3 py-2 rounded-lg text-sm" aria-label="Order date">
            <button class="px-4 py-2 bg-primary text-white rounded-lg text-sm">Filter</button>
            <a href="{{ route('admin.orders') }}" class="px-4 py-2 border rounded-lg text-sm">Clear</a>
        </form>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left whitespace-nowrap">
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-4">Order ID</th>
                            <th class="px-6 py-4">Customer</th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Total</th>
                            <th class="px-6 py-4">Payment</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($orders as $order)
                            <tr>
                                <td class="px-6 py-4 font-bold">#ORD-{{ $order->id }}</td>
                                <td class="px-6 py-4">
                                    <div>{{ $order->user->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $order->user->email }}</div>
                                </td>
                                <td class="px-6 py-4">{{ $order->created_at->format('M d, Y') }}</td>
                                <td class="px-6 py-4">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                <td class="px-6 py-4">{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</td>
                                <td class="px-6 py-4">{{ ucfirst($order->status) }}</td>
                                <td class="px-6 py-4"><a href="{{ route('admin.orders.show', $order) }}"
                                        class="text-primary">View details</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">No orders found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t">{{ $orders->links() }}</div>
        </div>
    </main>
</x-admin-layout>
