<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6 bg-gray-100">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">{{ $customer ? 'Edit Customer' : 'Add Customer' }}</h1>
            <a href="{{ route('admin.customers') }}" class="border bg-white px-5 py-2.5 rounded-lg text-sm">Back to Customers</a>
        </div>

        <div class="max-w-3xl mx-auto">
            <form method="POST" action="{{ $customer ? route('admin.customers.update', $customer->id) : route('admin.customers.store') }}"
                class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 space-y-6">
                @csrf
                @if ($customer)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $customer?->name) }}" maxlength="255" required class="w-full border px-4 py-2 rounded-lg">
                        @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $customer?->email) }}" maxlength="255" required class="w-full border px-4 py-2 rounded-lg">
                        @error('email') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="mobile" class="block text-sm font-medium text-gray-700 mb-1">Phone (10 digits) *</label>
                        <input id="mobile" name="mobile" type="tel" value="{{ old('mobile', $customer?->mobile) }}" pattern="[0-9]{10}" required class="w-full border px-4 py-2 rounded-lg">
                        @error('mobile') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                        <select id="status" name="status" required class="w-full border px-4 py-2 rounded-lg bg-white">
                            <option value="active" @selected(old('status', $customer?->status ?? 'active') === 'active')>Active</option>
                            <option value="blocked" @selected(old('status', $customer?->status) === 'blocked')>Blocked</option>
                        </select>
                        @error('status') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password {{ $customer ? '(leave blank to keep current password)' : '*' }}</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" {{ $customer ? '' : 'required' }} class="w-full border px-4 py-2 rounded-lg">
                        @error('password') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" {{ $customer ? '' : 'required' }} class="w-full border px-4 py-2 rounded-lg">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t">
                    <a href="{{ route('admin.customers') }}" class="px-6 py-2 border rounded-lg text-sm">Cancel</a>
                    <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg text-sm font-medium">Save Customer</button>
                </div>
            </form>
        </div>
    </main>
</x-admin-layout>
