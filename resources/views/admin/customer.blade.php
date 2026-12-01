<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6 bg-gray-100">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Customers</h1>
                <p class="text-sm text-gray-500">Manage registered users and customer data</p>
            </div>
            <a href="{{ route('admin.customers.create') }}"
                class="bg-primary hover:bg-blue-600 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-plus"></i> Add Customer
            </a>
        </div>

        @if (session('success'))
            <div class="mb-6 rounded-lg bg-green-100 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('admin.customers') }}" class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
            <div class="flex flex-col md:flex-row gap-4">
                <input type="search" name="search" value="{{ request('search') }}" maxlength="255"
                    class="w-full md:w-64 border px-3 py-2 rounded-lg text-sm" placeholder="Name, Email or Phone..." aria-label="Search customers">
                <select name="status" class="w-full md:w-40 border px-3 py-2 rounded-lg text-sm bg-white" aria-label="Status">
                    <option value="">All Status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="blocked" @selected(request('status') === 'blocked')>Blocked</option>
                </select>
                <select name="sort" class="w-full md:w-40 border px-3 py-2 rounded-lg text-sm bg-white" aria-label="Sort">
                    <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest First</option>
                    <option value="oldest" @selected(request('sort') === 'oldest')>Oldest First</option>
                </select>
                <button class="px-4 py-2 bg-primary text-white rounded-lg text-sm">Filter</button>
                <a href="{{ route('admin.customers') }}" class="px-4 py-2 border rounded-lg text-sm text-center">Clear</a>
            </div>
        </form>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left whitespace-nowrap">
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-4">Customer Name</th>
                            <th class="px-6 py-4">Contact Info</th>
                            <th class="px-6 py-4">Orders</th>
                            <th class="px-6 py-4">Total Spent</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Join Date</th>
                            <th class="px-6 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($customers as $customer)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-gray-800 text-sm">{{ $customer->name }}</p>
                                    <p class="text-xs text-gray-500">ID: #{{ $customer->id }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-gray-700">{{ $customer->email }}</p>
                                    <p class="text-xs text-gray-500">{{ $customer->mobile }}</p>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $customer->orders_count }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">Not available yet</td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $customer->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                        {{ ucfirst($customer->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $customer->created_at->format('M d, Y') }}</td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.customers.edit', $customer->id) }}" class="text-blue-500 px-2" aria-label="Edit {{ $customer->name }}" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <form method="POST" action="{{ route('admin.customers.destroy', $customer->id) }}" onsubmit="return confirm('Permanently delete this customer? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 px-2" aria-label="Delete {{ $customer->name }}" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No customers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-100">{{ $customers->links() }}</div>
        </div>
    </main>
</x-admin-layout>
