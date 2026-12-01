<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6 bg-gray-100">

        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Dashboard Overview</h1>
                <p class="text-sm text-gray-500">Monthly changes compare records created this month with last month
                    ({{ config('app.timezone') }}).</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            @foreach ([['label' => 'Total Sales', 'value' => 'Rp ' . number_format($totalSales, 0, ',', '.'), 'trend' => $salesTrend, 'color' => 'bg-blue-50 text-primary', 'icon' => 'fa-coins'], ['label' => 'Total Orders', 'value' => number_format($totalOrders, 0, ',', '.'), 'trend' => $ordersTrend, 'color' => 'bg-purple-50 text-purple-600', 'icon' => 'fa-bag-shopping'], ['label' => 'Customers', 'value' => number_format($totalCustomers, 0, ',', '.'), 'trend' => $customersTrend, 'color' => 'bg-orange-50 text-orange-600', 'icon' => 'fa-users']] as $stat)
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ $stat['label'] }}
                            </p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-2">{{ $stat['value'] }}</h3>
                            @if ($stat['trend'] === null)
                                <p class="text-sm text-gray-500 mt-1">No previous month data</p>
                            @else
                                <p
                                    class="text-sm {{ $stat['trend'] > 0 ? 'text-green-500' : ($stat['trend'] < 0 ? 'text-red-500' : 'text-gray-500') }} mt-1 flex items-center gap-1">
                                    @if ($stat['trend'] !== 0.0)
                                        <i
                                            class="fa-solid {{ $stat['trend'] > 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }}"></i>
                                    @endif
                                    {{ $stat['trend'] > 0 ? '+' : '' }}{{ number_format($stat['trend'], 1) }}% vs last
                                    month
                                </p>
                            @endif
                        </div>
                        <div class="p-3 {{ $stat['color'] }} rounded-lg">
                            <i class="fa-solid {{ $stat['icon'] }} text-xl"></i>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Products</p>
                        <h3 class="text-2xl font-bold text-gray-800 mt-2">
                            {{ number_format($totalProducts, 0, ',', '.') }}</h3>
                        <p class="text-sm text-green-500 mt-1 flex items-center gap-1">
                            <i class="fa-solid fa-plus"></i> {{ number_format($newProducts, 0, ',', '.') }} New this
                            month
                        </p>
                    </div>
                    {{-- <p class="text-xs text-gray-500 -mt-6 mb-8">Sales include tax and shipping for orders currently paid; refunded and partially refunded orders are excluded. Sales changes use the order date, not the payment date.</p> --}}
                    <div class="p-3 bg-green-50 rounded-lg text-green-600">
                        <i class="fa-solid fa-box text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Recent Orders</h3>
                <a href="{{ route('admin.orders') }}" class="text-sm text-primary hover:underline">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left whitespace-nowrap">
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-3">Order ID</th>
                            <th class="px-6 py-3">Customer</th>
                            <th class="px-6 py-3">Product</th>
                            <th class="px-6 py-3">Date</th>
                            <th class="px-6 py-3">Amount</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($recentOrders as $order)
                            @php
                                $statusClass = match ($order->status) {
                                    'delivered' => 'bg-green-100 text-green-700',
                                    'pending' => 'bg-yellow-100 text-yellow-700',
                                    'processing', 'shipped' => 'bg-blue-100 text-blue-700',
                                    'cancelled' => 'bg-red-100 text-red-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-bold text-gray-700">#ORD-{{ $order->id }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-600">
                                            {{ mb_strtoupper(mb_substr($order->user->name, 0, 1)) }}</div>
                                        <span class="text-sm text-gray-700">{{ $order->user->name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600"
                                    title="{{ $order->items->pluck('product_name')->join(', ') }}">
                                    {{ $order->items->first()?->product_name ?? 'No products' }}
                                    @if ($order->items->count() > 1)
                                        <span class="text-gray-500">+{{ $order->items->count() - 1 }} more</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $order->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 text-sm font-bold text-gray-700">Rp
                                    {{ number_format($order->total, 0, ',', '.') }}</td>
                                <td class="px-6 py-4"><span
                                        class="{{ $statusClass }} px-2 py-1 rounded text-xs font-semibold">{{ ucfirst($order->status) }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.orders.show', $order) }}"
                                        aria-label="View order #ORD-{{ $order->id }}"
                                        class="text-gray-400 hover:text-primary transition"><i
                                            class="fa-solid fa-eye"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">No orders found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</x-admin-layout>
