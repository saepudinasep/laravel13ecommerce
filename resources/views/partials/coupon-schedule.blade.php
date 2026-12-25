<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Coupon Name</label>
        <input type="text" name="name" maxlength="120" value="{{ old('name', $coupon->name ?? '') }}"
            placeholder="e.g. Promo Akhir Tahun" class="w-full border px-4 py-2 rounded-lg">
        @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
        <input type="date" name="starts_at" value="{{ old('starts_at', $coupon->starts_at ?? '') }}"
            class="w-full border px-4 py-2 rounded-lg">
        @error('starts_at') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
    </div>
    <label class="flex items-center gap-2 text-sm text-gray-700">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true))>
        Active
    </label>
</div>
