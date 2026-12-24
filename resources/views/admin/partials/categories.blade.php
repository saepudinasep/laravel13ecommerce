@php
    $selected = old('categories', isset($product) ? $product->categories->pluck('id')->all() : []);
@endphp
<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Additional Categories</label>
    <div class="border rounded-lg p-3 max-h-40 overflow-y-auto space-y-1">
        @foreach ($categories as $category)
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $selected))>
                {{ $category->name }}
            </label>
        @endforeach
    </div>
</div>
