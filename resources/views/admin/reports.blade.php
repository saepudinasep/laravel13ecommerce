<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6">
        <h1 class="text-2xl font-bold mb-6">Sales Report</h1>
        @if ($errors->any())
            <p class="mb-4 text-red-500">{{ $errors->first() }}</p>
        @endif

        <form method="GET" class="flex flex-wrap gap-3 mb-6">
            <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" aria-label="From" class="border rounded px-3 py-2">
            <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" aria-label="To" class="border rounded px-3 py-2">
            <button class="bg-primary text-white rounded px-4 py-2">Filter</button>
            <a href="{{ route('admin.reports.export', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                class="border rounded px-4 py-2 bg-white">Export CSV</a>
        </form>

        <div class="grid md:grid-cols-3 gap-4 mb-6">
            @foreach (['Total Sales' => 'Rp ' . number_format($total, 0, ',', '.'), 'Paid Orders' => $count, 'Average Order' => 'Rp ' . number_format($count ? $total / $count : 0, 0, ',', '.')] as $label => $value)
                <div class="bg-white p-6 rounded-xl">
                    <p class="text-sm text-gray-500">{{ $label }}</p>
                    <p class="text-2xl font-bold">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <div class="bg-white p-6 rounded-xl mb-6"><canvas id="sales-chart" height="90"></canvas></div>

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-xl">
                <h3 class="font-bold mb-3">Top Products</h3>
                @forelse ($topProducts as $item)
                    <div class="flex justify-between gap-3 border-b py-2 text-sm">
                        <span>{{ $item['name'] }}</span>
                        <span>{{ $item['quantity'] }} pcs · Rp {{ number_format($item['sales'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No sales in this period.</p>
                @endforelse
            </div>
            <div class="bg-white p-6 rounded-xl">
                <h3 class="font-bold mb-3">Low Stock</h3>
                @foreach ($lowProducts as $product)
                    <div class="flex justify-between border-b py-2 text-sm">
                        <span>{{ $product->name }}</span><span class="text-red-500">{{ $product->quantity }}</span>
                    </div>
                @endforeach
                @foreach ($lowVariants as $variant)
                    <div class="flex justify-between border-b py-2 text-sm">
                        <span>{{ $variant->product->name }} ({{ $variant->name }})</span><span class="text-red-500">{{ $variant->quantity }}</span>
                    </div>
                @endforeach
                @if ($lowProducts->isEmpty() && $lowVariants->isEmpty())
                    <p class="text-sm text-gray-500">All stock is safe.</p>
                @endif
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        new Chart(document.getElementById('sales-chart'), {
            type: 'bar',
            data: {
                labels: @json(array_keys($daily)),
                datasets: [{ label: 'Sales (Rp)', data: @json(array_values($daily)), backgroundColor: '#3b82f6' }],
            },
        });
    </script>
</x-admin-layout>
