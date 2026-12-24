<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6">
        <h1 class="text-2xl font-bold mb-6">Add Order</h1>
        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-100 text-red-700 rounded">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="POST" action="{{ route('admin.orders.store') }}"
            class="max-w-3xl bg-white rounded-xl p-8 space-y-5">
            @csrf
            <label class="block">Customer *
                <select name="user_id" required class="block w-full border rounded mt-1">
                    <option value="">Select customer</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('user_id') == $customer->id)>{{ $customer->name }}
                            ({{ $customer->email }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block">Recipient name *<input name="shipping_name" value="{{ old('shipping_name') }}"
                    maxlength="255" required class="block w-full border rounded mt-1"></label>
            <label class="block">Phone *<input name="shipping_phone" value="{{ old('shipping_phone') }}" maxlength="30"
                    required class="block w-full border rounded mt-1"></label>
            <label class="block">Shipping address *
                <textarea name="shipping_address" maxlength="2000" required class="block w-full border rounded mt-1">{{ old('shipping_address') }}</textarea>
            </label>
            @php
                $oldItems = old('items');
                $oldItems = is_array($oldItems) ? array_values(array_filter($oldItems, 'is_array')) : [];
                $oldItems = $oldItems ?: [['choice' => '', 'quantity' => 1]];
            @endphp
            <div id="order-items" class="space-y-2">
                @foreach ($oldItems as $index => $item)
                    <div class="flex gap-2 order-item">
                        <select name="items[{{ $index }}][choice]" required class="w-full border rounded">
                            <option value="">Select product</option>
                            @foreach ($choices as $value => $label)
                                <option value="{{ $value }}" @selected(($item['choice'] ?? '') === $value)>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <input type="number" name="items[{{ $index }}][quantity]"
                            value="{{ $item['quantity'] ?? 1 }}" min="1" max="100000" required
                            class="w-24 border rounded" aria-label="Quantity">
                        <button type="button" class="remove-item border rounded px-2">Remove</button>
                    </div>
                @endforeach
            </div>
            <template id="order-item-template">
                <div class="flex gap-2 order-item">
                    <select name="items[INDEX][choice]" required class="w-full border rounded">
                        <option value="">Select product</option>
                        @foreach ($choices as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="items[INDEX][quantity]" value="1" min="1" max="100000"
                        required class="w-24 border rounded" aria-label="Quantity">
                    <button type="button" class="remove-item border rounded px-2">Remove</button>
                </div>
            </template>
            <button type="button" id="add-item" class="border rounded px-4 py-2">Add product</button>
            <p class="text-sm text-gray-500">Current product prices are used. Tax is 10%, rounded to whole rupiah;
                shipping is free.</p>
            <div class="flex gap-3"><button class="bg-primary text-white px-5 py-2 rounded">Create order</button><a
                    href="{{ route('admin.orders') }}" class="border px-5 py-2 rounded">Cancel</a></div>
        </form>
        <script>
            let itemIndex = {{ count($oldItems) }};
            document.getElementById('add-item').addEventListener('click', () => {
                if (document.querySelectorAll('.order-item').length >= 50) return;
                const html = document.getElementById('order-item-template').innerHTML.replaceAll('INDEX', itemIndex++);
                document.getElementById('order-items').insertAdjacentHTML('beforeend', html);
            });
            document.getElementById('order-items').addEventListener('click', event => {
                if (event.target.classList.contains('remove-item') && document.querySelectorAll('.order-item').length >
                    1) event.target.closest('.order-item').remove();
            });
        </script>
    </main>
</x-admin-layout>
