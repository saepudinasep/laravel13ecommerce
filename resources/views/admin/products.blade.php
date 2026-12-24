<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6 bg-gray-100">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Products</h1>
                <p class="text-sm text-gray-500">Manage your product catalog</p>
            </div>
            <div class="flex gap-3">
                <button type="button" id="bulkDeleteBtn"
                    class="hidden bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-trash"></i> Delete Selected (<span id="selectedCount">0</span>)
                </button>
                <a href="{{ route('admin.product.add') }}"
                    class="bg-primary hover:bg-blue-600 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-plus"></i> Add New Product
                </a>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
            <form method="GET" action="{{ route('admin.products') }}" id="filterForm">
                @if (request()->filled('sort_by'))
                    <input type="hidden" name="sort_by" value="{{ request('sort_by') }}">
                    <input type="hidden" name="sort_order" value="{{ request('sort_order') }}">
                @endif
                <div class="flex flex-col lg:flex-row gap-4 justify-between">

                    <div class="flex flex-col md:flex-row gap-4 w-full">

                        {{-- Search --}}
                        <div class="relative w-full md:w-64">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fa-solid fa-search text-gray-400"></i>
                            </span>

                            <input type="text" name="search" id="searchInput" value="{{ request('search') }}"
                                class="w-full pl-10 pr-4 py-2 border rounded-lg text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                                placeholder="Search product name or SKU...">
                        </div>

                        {{-- Category Filter --}}
                        <select name="category" id="categoryFilter"
                            class="w-full md:w-48 border px-3 py-2 rounded-lg text-sm focus:outline-none focus:border-primary bg-white text-gray-600">

                            <option value="">All Categories</option>

                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}"
                                    {{ request('category') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach

                        </select>

                        {{-- Brand Filter --}}
                        <select name="brand" id="brandFilter"
                            class="w-full md:w-48 border px-3 py-2 rounded-lg text-sm focus:outline-none focus:border-primary bg-white text-gray-600">

                            <option value="">All Brands</option>

                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}"
                                    {{ request('brand') == $brand->id ? 'selected' : '' }}>
                                    {{ $brand->name }}
                                </option>
                            @endforeach

                        </select>

                        {{-- Status Filter --}}
                        <select name="status" id="statusFilter"
                            class="w-full md:w-40 border px-3 py-2 rounded-lg text-sm focus:outline-none focus:border-primary bg-white text-gray-600">

                            <option value="">All Status</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>
                                Published
                            </option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>
                                Draft
                            </option>

                        </select>

                        {{-- Clear Filters --}}
                        @if (collect(['search', 'category', 'brand', 'status'])->contains(fn($k) => request()->filled($k)))
                            <a href="{{ route('admin.products') }}"
                                class="border border-gray-300 text-gray-600 hover:bg-gray-50 px-5 py-2 rounded-lg text-sm font-medium transition flex items-center justify-center gap-2">
                                <i class="fa-solid fa-rotate-left"></i>
                                Reset
                            </a>
                        @endif

                    </div>

                    {{-- Export --}}
                    <div class="flex gap-2">
                        <button type="button" onclick="window.print()"
                            class="border border-gray-300 text-gray-600 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm font-medium transition flex items-center justify-center gap-2 whitespace-nowrap">
                            <i class="fa-solid fa-print"></i>
                            Print
                        </button>
                        <a href="{{ route('admin.products.export') }}"
                            class="border border-gray-300 text-gray-600 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm font-medium transition flex items-center justify-center gap-2 whitespace-nowrap">
                            <i class="fa-solid fa-file-export"></i>
                            Export
                        </a>
                    </div>

                </div>

            </form>
        </div>

        <div id="printableArea" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="print-only px-6 pt-6 pb-2">
                <h2 class="text-xl font-bold text-gray-800">Product List</h2>
                <p class="text-xs text-gray-500">
                    Printed {{ now()->format('d M Y H:i') }}
                    &middot; Page {{ $products->currentPage() }} of {{ $products->lastPage() }}
                    &middot; {{ $products->total() }} products
                </p>
            </div>
            <form method="POST" id="bulkActionForm" action="{{ route('admin.product.bulk.delete') }}">
                @csrf
                @method('DELETE')
                <div class="overflow-x-auto">
                    @if (session('success'))
                        <div class="no-print bg-green-100 text-green-800 px-4 py-2 rounded-lg">
                            {{ session('success') }}
                        </div>
                    @endif
                    <table class="w-full text-left whitespace-nowrap">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                            <tr>
                                <th class="no-print px-6 py-4">
                                    <input type="checkbox" id="selectAll"
                                        class="rounded border-gray-300 text-primary focus:ring-primary">
                                </th>
                                <th class="px-6 py-4">
                                    <a href="{{ request()->fullUrlWithQuery([
                                        'sort_by' => 'name',
                                        'sort_order' => request('sort_by') === 'name' && request('sort_order') === 'asc' ? 'desc' : 'asc',
                                        'page' => null,
                                    ]) }}"
                                        class="flex items-center gap-1 hover:text-primary transition">
                                        Product Name
                                        <i
                                            class="fa-solid {{ request('sort_by') === 'name' ? (request('sort_order') === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort' }} ml-1"></i>
                                    </a>
                                </th>
                                <th class="px-6 py-4">Brand</th>
                                <th class="px-6 py-4">Category</th>
                                <th class="px-6 py-4">
                                    <a href="{{ request()->fullUrlWithQuery([
                                        'sort_by' => 'regular_price',
                                        'sort_order' => request('sort_by') === 'regular_price' && request('sort_order') === 'asc' ? 'desc' : 'asc',
                                        'page' => null,
                                    ]) }}"
                                        class="flex items-center gap-1 hover:text-primary transition">
                                        Price
                                        <i
                                            class="fa-solid {{ request('sort_by') === 'regular_price' ? (request('sort_order') === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort' }} ml-1"></i>
                                    </a>
                                </th>
                                <th class="px-6 py-4">
                                    <a href="{{ request()->fullUrlWithQuery([
                                        'sort_by' => 'quantity',
                                        'sort_order' => request('sort_by') === 'quantity' && request('sort_order') === 'asc' ? 'desc' : 'asc',
                                        'page' => null,
                                    ]) }}"
                                        class="flex items-center gap-1 hover:text-primary transition">
                                        Stock
                                        <i
                                            class="fa-solid {{ request('sort_by') === 'quantity' ? (request('sort_order') === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort' }} ml-1"></i>
                                    </a>
                                </th>
                                <th class="px-6 py-4">Status</th>
                                <th class="no-print px-6 py-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($products as $product)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="no-print px-6 py-4">
                                        <input type="checkbox" name="ids[]" value="{{ $product->id }}"
                                            class="product-checkbox rounded border-gray-300 text-primary focus:ring-primary">
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}"
                                                class="w-12 h-12 rounded object-cover border"
                                                alt="{{ $product->name }}">
                                            <div>
                                                <p class="font-semibold text-gray-800 text-sm">{{ $product->name }}
                                                </p>
                                                <p class="text-xs text-gray-500">SKU: {{ $product->SKU }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $product->brand?->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $product->category?->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-800">
                                        @if ($product->sale_price)
                                            <span class="line-through text-gray-400 mr-2">Rp
                                                {{ number_format($product->regular_price, 2, ',', '.') }}</span>
                                            <span class="text-primary">Rp
                                                {{ number_format($product->sale_price, 2, ',', '.') }}</span>
                                        @else
                                            <span class="text-gray-800">Rp
                                                {{ number_format($product->regular_price, 2, ',', '.') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $product->total_stock }}</td>
                                    <td class="px-6 py-4">
                                        @if ($product->status)
                                            <span
                                                class="bg-green-100 text-green-700 px-2.5 py-1 rounded-full text-xs font-semibold">Published</span>
                                        @else
                                            <span
                                                class="bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full text-xs font-semibold">Draft</span>
                                        @endif
                                    </td>
                                    <td class="no-print px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.product.edit', ['id' => $product->id]) }}"
                                                class="w-8 h-8 rounded-full hover:bg-gray-100 text-blue-500 transition flex items-center justify-center"
                                                title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            <form method="POST"
                                                action="{{ route('admin.product.delete', ['id' => $product->id]) }}"
                                                id="delete-form-{{ $product->id }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                    class="w-8 h-8 rounded-full hover:bg-gray-100 text-red-500 transition flex items-center justify-center"
                                                    onclick="deleteProduct(this, '{{ $product->name }}', {{ $product->id }})"
                                                    title="Delete">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center text-gray-500">
                                            <i class="fa-solid fa-boxes-stacked text-4xl mb-3 text-gray-300"></i>
                                            @if (request()->hasAny(['search', 'category', 'brand', 'status']))
                                                <h3 class="text-lg font-medium text-gray-900">No products match your
                                                    filters</h3>
                                                <p class="text-sm mt-1">Try changing or resetting your search and
                                                    filters.</p>
                                                <a href="{{ route('admin.products') }}"
                                                    class="mt-4 text-primary hover:underline text-sm font-medium">Reset
                                                    filters</a>
                                            @else
                                                <h3 class="text-lg font-medium text-gray-900">Products not available
                                                </h3>
                                                <p class="text-sm mt-1">You haven't added any products to your store
                                                    yet.</p>
                                                <a href="{{ route('admin.product.add') }}"
                                                    class="mt-4 text-primary hover:underline text-sm font-medium">Add
                                                    your first product</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            <div
                class="no-print px-6 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                {{ $products->links() }}
            </div>
        </div>

    </main>

    <div id="deleteModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity backdrop-blur-sm"></div>

        <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div
                    class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-md">
                    <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div
                                class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fa-solid fa-triangle-exclamation text-red-600"></i>
                            </div>
                            <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                                <h3 class="text-lg font-semibold leading-6 text-gray-900" id="modal-title">Delete
                                    Product
                                </h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-500">Are you sure you want to delete <strong
                                            id="delete-product-name" class="text-gray-800">this product</strong>?
                                        All of
                                        its
                                        data will be permanently removed. This action cannot be undone.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button type="button" id="confirmDeleteBtn"
                            class="inline-flex w-full justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500 sm:ml-3 sm:w-auto transition">Delete</button>
                        <button type="button" id="cancelDeleteBtn"
                            class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-4 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto transition">Cancel</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Modal Elements
        const deleteModal = document.getElementById('deleteModal');
        const confirmBtn = document.getElementById('confirmDeleteBtn');
        const cancelBtn = document.getElementById('cancelDeleteBtn');
        const categoryNameSpan = document.getElementById('delete-product-name');

        // Variables to hold the state of what we are deleting
        let rowToDelete = null;
        let productIdToDelete = null;

        // Function triggered when the trash icon is clicked
        function deleteProduct(buttonElement, productName, productId) {
            // Save the row so we can remove it later
            rowToDelete = buttonElement.closest('tr');
            productIdToDelete = productId;

            // Update the modal text dynamically
            categoryNameSpan.textContent = productName || "this product";

            // Show the modal by removing the 'hidden' class
            deleteModal.classList.remove('hidden');
        }

        // Close Modal Function
        function closeModal() {
            deleteModal.classList.add('hidden');
            rowToDelete = null;
            productIdToDelete = null;
        }

        // Handle Cancel Button
        cancelBtn.addEventListener('click', closeModal);

        // Handle clicking outside the modal to close it
        deleteModal.addEventListener('click', function(event) {
            // If the user clicks on the backdrop (not the panel), close it
            if (event.target === this || event.target.classList.contains('bg-opacity-75')) {
                closeModal();
            }
        });

        // Handle Confirm Delete Button
        confirmBtn.addEventListener('click', function() {
            if (productIdToDelete) {
                const form = document.getElementById('delete-form-' + productIdToDelete);
                if (form) {
                    form.submit();
                }
            }
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.product-checkbox');
            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            const selectedCountSpan = document.getElementById('selectedCount');
            const bulkForm = document.getElementById('bulkActionForm');

            // Update selected count and button visibility
            function updateSelectedCount() {
                const checkedCount = document.querySelectorAll('.product-checkbox:checked').length;

                selectedCountSpan.textContent = checkedCount;

                // Show or hide bulk delete button
                bulkDeleteBtn.classList.toggle('hidden', checkedCount === 0);

                // Update select all checkbox
                selectAll.checked = checkedCount === checkboxes.length && checkboxes.length > 0;

                // Indeterminate state when some checkboxes are selected
                selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
            }

            // Select all checkboxes
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });

                updateSelectedCount();
            });

            // Individual checkbox event
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateSelectedCount);
            });

            // Bulk delete confirmation
            bulkDeleteBtn.addEventListener('click', function() {
                const checkedCount = document.querySelectorAll('.product-checkbox:checked').length;

                if (checkedCount === 0) {
                    return;
                }

                if (confirm(`Are you sure you want to delete ${checkedCount} selected products?`)) {
                    bulkForm.submit();
                }
            });

            // Initial state
            updateSelectedCount();
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const filterForm = document.getElementById('filterForm');
            const searchInput = document.getElementById('searchInput');
            let searchTimeout;

            // Kembalikan fokus ke search input setelah reload (jika user sedang mengetik)
            if (sessionStorage.getItem('focusSearch') === '1') {
                sessionStorage.removeItem('focusSearch');
                searchInput.focus();
                const len = searchInput.value.length;
                searchInput.setSelectionRange(len, len);
            }

            // Live search dengan debounce
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    sessionStorage.setItem('focusSearch', '1');
                    filterForm.submit();
                }, 500);
            });

            // Auto submit saat dropdown berubah
            ['categoryFilter', 'brandFilter', 'statusFilter'].forEach(function(id) {
                document.getElementById(id).addEventListener('change', function() {
                    filterForm.submit();
                });
            });
        });
    </script>

    <style>
        .print-only {
            display: none;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        @media print {
            .print-only {
                display: block;
            }

            .no-print,
            .print-hide {
                display: none !important;
            }

            /* Lepas batasan tinggi/overflow dari semua parent supaya tidak terpotong */
            .print-reset {
                overflow: visible !important;
                height: auto !important;
                max-height: none !important;
            }

            body {
                background: #fff !important;
            }

            #printableArea {
                box-shadow: none !important;
                border: none !important;
                overflow: visible !important;
            }

            #printableArea .overflow-x-auto {
                overflow: visible !important;
            }

            table {
                width: 100%;
                font-size: 11px;
            }

            thead {
                display: table-header-group;
            }

            /* header tabel diulang di tiap halaman */
            tr {
                break-inside: avoid;
            }

            /* Pertahankan warna badge dan harga */
            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>

    <script>
        (function() {
            const area = document.getElementById('printableArea');
            const touched = [];

            // Sebelum print: sembunyikan semua elemen lain (sidebar, header, modal, dll)
            window.addEventListener('beforeprint', function() {
                let node = area;
                while (node && node !== document.body) {
                    node.classList.add('print-reset');
                    touched.push(node);

                    Array.from(node.parentElement.children).forEach(function(sibling) {
                        if (sibling !== node && !['SCRIPT', 'STYLE', 'LINK'].includes(sibling
                                .tagName)) {
                            sibling.classList.add('print-hide');
                            touched.push(sibling);
                        }
                    });

                    node = node.parentElement;
                }
            });

            // Setelah print: kembalikan seperti semula
            window.addEventListener('afterprint', function() {
                touched.forEach(function(el) {
                    el.classList.remove('print-reset', 'print-hide');
                });
                touched.length = 0;
            });
        })();
    </script>
</x-admin-layout>
