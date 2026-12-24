@php(
    $prefill = [
        'sku' => $product->SKU . '-',
        'regular_price' => $product->regular_price,
        'sale_price' => $product->sale_price,
        'weight' => $product->weight
    ]
)
@php($fields = ['sku' => 'SKU', 'size' => 'Size', 'color' => 'Color', 'regular_price' => 'Regular Price', 'sale_price' => 'Sale Price', 'quantity' => 'Quantity', 'weight' => 'Weight (g)'])
<div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mt-8">
    <h3 class="font-bold text-gray-800 mb-1">Variants</h3>
    <p class="text-sm text-gray-500 mb-4">The default variant follows the product form above; only its size and color are
        edited here.</p>

    @foreach ($errors->variant->all() as $error)
        <p class="text-red-500 text-sm mb-1">{{ $error }}</p>
    @endforeach

    <div class="space-y-4">
        @foreach ($product->variants->sortByDesc('is_default') as $variant)
            <div class="border rounded-lg p-4">
                <p class="font-medium text-gray-800 mb-3">
                    {{ $variant->name ?: 'Variant' }}
                    @if ($variant->is_default)
                        <span class="text-xs text-gray-500">(default)</span>
                    @endif
                </p>

                <form id="variant-{{ $variant->id }}" method="POST"
                    action="{{ route('admin.variant.update', [$product, $variant]) }}">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($fields as $field => $label)
                            <label class="block text-sm text-gray-700 {{ $field === 'sku' ? 'md:col-span-2' : '' }}">
                                {{ $label }}
                                <input name="variant[{{ $field }}]" value="{{ $variant->$field }}"
                                    @disabled($variant->is_default && !in_array($field, ['size', 'color']))
                                    class="mt-1 w-full border rounded-lg px-3 py-2 disabled:bg-gray-100">
                            </label>
                        @endforeach
                    </div>
                </form>

                <div class="flex items-center gap-3 mt-3">
                    <button form="variant-{{ $variant->id }}"
                        class="bg-primary text-white rounded-lg px-4 py-2 text-sm">Save</button>
                    @unless ($variant->is_default)
                        <form method="POST" class="delete-variant"
                            action="{{ route('admin.variant.destroy', [$product, $variant]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="text-red-500 text-sm">Delete</button>
                        </form>
                    @endunless
                </div>
            </div>
        @endforeach

        <div class="border border-dashed rounded-lg p-4">
            <p class="font-medium text-gray-800 mb-3">Add New Variant</p>
            <form method="POST" action="{{ route('admin.variant.store', $product) }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($fields as $field => $label)
                        <label class="block text-sm text-gray-700 {{ $field === 'sku' ? 'md:col-span-2' : '' }}">
                            {{ $label }}
                            <input name="variant[{{ $field }}]"
                                value="{{ old("variant.$field", $prefill[$field] ?? '') }}"
                                class="mt-1 w-full border rounded-lg px-3 py-2">
                        </label>
                    @endforeach
                </div>
                <button class="bg-primary text-white rounded-lg px-4 py-2 text-sm mt-3">Add Variant</button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script>
    document.querySelectorAll('.delete-variant').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            event.preventDefault();

            Swal.fire({
                title: 'Delete this variant?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#ef4444',
            }).then(function(result) {
                if (result.isConfirmed) {
                    form.submit(); // tidak memicu event submit lagi
                }
            });
        });
    });

    @if (session('success'))
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: @json(session('success')),
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });
    @endif
</script>
