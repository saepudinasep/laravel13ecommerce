<x-app-layout>
    <style>
        .custom-range-slider {
            pointer-events: none;
            appearance: none;
            -webkit-appearance: none;
        }

        .custom-range-slider::-webkit-slider-thumb {
            pointer-events: auto;
            appearance: none;
            -webkit-appearance: none;
            width: 16px;
            height: 16px;
            background: #0284c7;
            border-radius: 50%;
            cursor: grab;
        }

        .custom-range-slider::-moz-range-thumb {
            pointer-events: auto;
            width: 16px;
            height: 16px;
            background: #0ea5e9;
            border-radius: 50%;
            border: none;
            cursor: grab;
        }
    </style>
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('assets/images/page-banner.jpg');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Shop</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home.index') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Shop</li>
            </ul>
        </div>
    </div>

    <div class="container mx-auto px-4 py-16">
        <form id="wishlist-add-form" method="POST" action="{{ route('wishlist.add') }}" class="hidden">
            @csrf
        </form>
        <form id="form-filter" method="GET" action="{{ route('shop.index') }}" class="">
            <div class="flex flex-col lg:flex-row gap-8">

                <aside id="shop-filters" class="hidden lg:block w-full lg:w-1/4 order-1 space-y-8">

                    @if (request()->anyFilled(['search', 'brand', 'category', 'color', 'min_price', 'max_price', 'sort_by', 'per_page']))
                        <div class="flex items-center space-x-2">
                            Filters Applied :
                            <a href="{{ route('shop.index') }}" class="text-sm text-gray-500 hover:text-primary"><i
                                    class="fa-solid fa-xmark"></i>
                                <span class="text-sm text-red-600">Clear All Filters</span>
                            </a>
                        </div>
                    @endif

                    <div class="bg-gray-50 p-6 rounded-lg border">
                        <form class="relative">
                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="Search product..."
                                class="w-full border p-3 rounded focus:outline-none focus:border-primary pr-10">
                            <button type="submit" class="absolute right-3 top-3 text-gray-400 hover:text-primary"><i
                                    class="fa fa-search"></i></button>
                        </form>
                    </div>

                    <div class="bg-gray-50 p-6 rounded-lg border">
                        <h4 class="font-bold text-lg mb-4">Brands</h4>
                        <ul class="space-y-3">
                            @foreach ($brands as $brand)
                                <li class="flex items-center">
                                    <label class="flex items-center cursor-pointer hover:text-primary">
                                        <input type="checkbox" name="brand[]" value="{{ $brand->id }}"
                                            {{ in_array($brand->id, request('brand', [])) ? 'checked' : '' }}
                                            class="peer custom-checkbox hidden filter-checkbox">
                                        <div
                                            class="w-4 h-4 border border-gray-300 rounded mr-3 flex items-center justify-center bg-white transition peer-checked:bg-primary peer-checked:border-primary text-transparent peer-checked:text-white">
                                            <i class="fa fa-check text-[10px]"></i>
                                        </div>
                                        {{ $brand->name }} ({{ $brand->products_count }})
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-gray-50 p-6 rounded-lg border">
                        <h4 class="font-bold text-lg mb-4">Categories</h4>
                        <ul class="space-y-3">
                            @foreach ($categories as $category)
                                <li class="flex items-center">
                                    <label class="flex items-center cursor-pointer hover:text-primary">
                                        <input type="checkbox" name="category[]" value="{{ $category->id }}"
                                            {{ in_array($category->id, request('category', [])) ? 'checked' : '' }}
                                            class="peer custom-checkbox hidden filter-checkbox">
                                        <div
                                            class="w-4 h-4 border border-gray-300 rounded mr-3 flex items-center justify-center bg-white transition peer-checked:bg-primary peer-checked:border-primary text-transparent peer-checked:text-white">
                                            <i class="fa fa-check text-[10px]"></i>
                                        </div>
                                        {{ $category->name }} ({{ $category->products_count }})
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-gray-50 p-6 rounded-lg border">
                        <h4 class="font-bold text-lg mb-4">Filter By Price</h4>

                        @php
                            $minPrice = (int) request('min_price', 0);
                            $maxPrice = (int) request('max_price', $priceCeiling);

                            if ($minPrice > $maxPrice) {
                                [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
                            }
                        @endphp

                        <div class="relative pt-6 pb-2">

                            <!-- Background Track -->
                            <div class="absolute w-full h-1 bg-gray-300 rounded top-6 z-0"></div>

                            <!-- Active Track -->
                            <div class="absolute h-1 bg-primary rounded top-6 z-10" id="range-track">
                            </div>

                            <!-- Minimum Price -->
                            <input type="range" name="min_price" min="0" max="{{ $priceCeiling }}"
                                step="1000" value="{{ $minPrice }}" id="range-min"
                                class="absolute w-full h-1 bg-transparent appearance-none top-6 left-0 pointer-events-none z-20 custom-range-slider price-slider">

                            <!-- Maximum Price -->
                            <input type="range" name="max_price" min="0" max="{{ $priceCeiling }}"
                                step="1000" value="{{ $maxPrice }}" id="range-max"
                                class="absolute w-full h-1 bg-transparent appearance-none top-6 left-0 pointer-events-none z-20 custom-range-slider price-slider">

                            <!-- Price Display -->
                            <div class="flex justify-between mt-4 text-sm font-medium text-gray-600">
                                <span>
                                    Min: Rp. <span id="price-min-display">{{ $minPrice }}</span>
                                </span>

                                <span>
                                    Max: Rp. <span id="price-max-display">{{ $maxPrice }}</span>
                                </span>
                            </div>
                        </div>

                        <button type="button" id="reset-price" class="text-sm text-primary hover:underline mt-4">
                            Reset Price
                        </button>
                    </div>

                    @if ($colors->isNotEmpty())
                        @php
                            $swatches = [
                                'hitam' => '#000000',
                                'putih' => '#ffffff',
                                'merah' => '#ef4444',
                                'biru' => '#3b82f6',
                                'navy' => '#1e3a8a',
                                'hijau' => '#22c55e',
                                'kuning' => '#facc15',
                                'abu-abu' => '#6b7280',
                                'oranye' => '#f97316',
                                'black' => '#000000',
                                'white' => '#ffffff',
                                'red' => '#ef4444',
                                'blue' => '#3b82f6',
                                'green' => '#22c55e',
                                'gray' => '#6b7280',
                            ];
                        @endphp
                        <div class="bg-gray-50 p-6 rounded-lg border">
                            <h4 class="font-bold text-lg mb-4">Filter By Color</h4>
                            <ul class="space-y-3">
                                @foreach ($colors as $color)
                                    <li>
                                        <label class="flex items-center cursor-pointer hover:text-primary">
                                            <input type="checkbox" name="color[]" value="{{ $color }}"
                                                class="filter-checkbox mr-3" @checked(in_array($color, (array) request('color')))>
                                            <span class="w-4 h-4 rounded-full mr-2 border border-gray-300"
                                                style="background-color: {{ $swatches[strtolower($color)] ?? '#d1d5db' }}"></span>
                                            {{ $color }}
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                </aside>

                <div class="w-full lg:w-3/4 min-w-0 order-2">

                    <div
                        class="flex flex-col xl:flex-row justify-between items-center gap-3 bg-white border p-3 sm:p-4 rounded mb-6 shadow-sm">
                        <p class="text-sm">
                            Showing <span class="font-bold text-primary">{{ $products->firstItem() ?? 0 }} -
                                {{ $products->lastItem() ?? 0 }}</span> of <span
                                class="font-bold">{{ $products->total() ?? 0 }}</span>
                            Results
                        </p>

                        <div class="flex flex-wrap items-center justify-between xl:justify-end gap-3 w-full xl:w-auto">
                            <button type="button" id="btn-filter" aria-controls="shop-filters"
                                aria-expanded="false"
                                class="lg:hidden flex items-center gap-2 border rounded-lg px-4 py-2 text-sm font-medium">
                                <i class="fa-solid fa-sliders"></i> Filter
                            </button>
                            <div class="flex space-x-2">
                                <button id="btn-grid"
                                    class="w-8 h-8 flex items-center justify-center rounded bg-primary text-white transition">
                                    <i class="fa fa-th"></i>
                                </button>
                                <button id="btn-list"
                                    class="w-8 h-8 flex items-center justify-center rounded bg-gray-200 hover:bg-primary hover:text-white transition">
                                    <i class="fa fa-list"></i>
                                </button>
                            </div>

                            <div class="flex items-center w-full sm:w-auto order-last sm:order-none">
                                <span class="mr-2 text-sm font-medium whitespace-nowrap">Sort By:</span>
                                <select name="sort_by"
                                    class="flex-1 min-w-0 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary auto-submit">

                                    <option value="newest"
                                        {{ request('sort_by', 'newest') == 'newest' ? 'selected' : '' }}>
                                        Newest
                                    </option>

                                    <option value="price_asc"
                                        {{ request('sort_by') == 'price_asc' ? 'selected' : '' }}>
                                        Price: Low to High
                                    </option>

                                    <option value="price_desc"
                                        {{ request('sort_by') == 'price_desc' ? 'selected' : '' }}>
                                        Price: High to Low
                                    </option>

                                    <option value="featured" {{ request('sort_by') == 'featured' ? 'selected' : '' }}>
                                        Featured
                                    </option>
                                </select>
                            </div>

                            <div class="flex items-center">
                                <span class="mr-2 text-sm font-medium hidden sm:inline">View:</span>
                                <select name="per_page"
                                    class="border rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary auto-submit">

                                    <option value="12" {{ request('per_page', 12) == 12 ? 'selected' : '' }}>
                                        12 Products
                                    </option>

                                    <option value="24" {{ request('per_page', 12) == 24 ? 'selected' : '' }}>
                                        24 Products
                                    </option>

                                    <option value="36" {{ request('per_page', 12) == 36 ? 'selected' : '' }}>
                                        36 Products
                                    </option>

                                    <option value="48" {{ request('per_page', 12) == 48 ? 'selected' : '' }}>
                                        48 Products
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="product-grid-view" class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-8">
                        @foreach ($products as $product)
                            <div class="group">
                                <div class="relative overflow-hidden bg-gray-100 rounded-lg mb-4">
                                    <a href="{{ route('shop.product.details', $product->slug) }}">
                                        <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}"
                                            alt="{{ $product->name }}"
                                            class="w-full h-44 sm:h-[300px] object-cover transition duration-500 group-hover:scale-105" />
                                    </a>
                                    <div
                                        class="absolute bottom-2 sm:bottom-4 left-0 right-0 flex justify-center space-x-2 opacity-100 lg:opacity-0 lg:group-hover:opacity-100 transition-opacity duration-300">
                                        @php
                                            $isInWishlist = Cart::instance('wishlist')
                                                ->content()
                                                ->contains(fn($item) => (int) $item->id === (int) $product->id);
                                        @endphp

                                        <button type="submit" form="wishlist-add-form" name="product_id"
                                            value="{{ $product->id }}"
                                            title="{{ $isInWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' }}"
                                            class="w-8 h-8 sm:w-10 sm:h-10 bg-white rounded-full shadow hover:bg-primary hover:text-white flex items-center justify-center transition">

                                            @if ($isInWishlist)
                                                <i class="fa-solid fa-heart text-red-500"></i>
                                            @else
                                                <i class="fa-regular fa-heart"></i>
                                            @endif

                                        </button>
                                        <a href="{{ route('shop.product.details', $product->slug) }}"
                                            title="Pilih dan beli"
                                            class="w-8 h-8 sm:w-10 sm:h-10 bg-white rounded-full shadow hover:bg-primary hover:text-white flex items-center justify-center transition">
                                            <i class="fa-solid fa-bag-shopping"></i>
                                        </a>
                                        <button type="button" title="Perbesar gambar"
                                            aria-label="Perbesar {{ $product->name }}"
                                            data-zoom="{{ asset('uploads/products/' . $product->image) }}"
                                            data-name="{{ $product->name }}"
                                            class="w-8 h-8 sm:w-10 sm:h-10 bg-white rounded-full shadow hover:bg-primary hover:text-white flex items-center justify-center transition">
                                            <i class="fa-solid fa-magnifying-glass"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <h4 class="text-sm sm:text-lg font-medium hover:text-primary"><a
                                            href="{{ route('shop.product.details', $product->slug) }}">{{ $product->name }}</a>
                                    </h4>
                                    <p class="text-primary font-bold mt-1">
                                    <div class="mb-4">
                                        <div class="flex flex-wrap items-center justify-center gap-x-3 mb-2">
                                            @if ($product->sale_price && $product->sale_price < $product->regular_price)
                                                <span class="text-xs sm:text-xl text-gray-400 line-through">
                                                    Rp {{ number_format($product->regular_price, 0, ',', '.') }}
                                                </span>
                                            @endif
                                            <span class="text-sm sm:text-2xl text-primary font-bold">
                                                Rp
                                                {{ $product->sale_price ? number_format($product->sale_price, 0, ',', '.') : number_format($product->regular_price, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                    </p>
                                </div>
                            </div>
                        @endforeach

                    </div>

                    <div id="product-list-view" class="flex flex-col space-y-8 hidden">
                        @foreach ($products as $product)
                            @php
                                $onSale = $product->sale_price && $product->sale_price < $product->regular_price;
                            @endphp
                            <div
                                class="flex flex-col md:flex-row gap-6 bg-white border rounded-lg p-4 hover:shadow-lg transition">
                                <a href="{{ route('shop.product.details', $product->slug) }}"
                                    class="w-full md:w-1/3 bg-gray-100 rounded overflow-hidden">
                                    <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}"
                                        alt="{{ $product->name }}" class="w-full h-64 object-cover">
                                </a>
                                <div class="w-full md:w-2/3 flex flex-col justify-center">
                                    <h4 class="text-xl font-bold hover:text-primary mb-2">
                                        <a
                                            href="{{ route('shop.product.details', $product->slug) }}">{{ $product->name }}</a>
                                    </h4>
                                    <p class="mb-4">
                                        @if ($onSale)
                                            <span class="text-gray-400 line-through mr-2">Rp
                                                {{ number_format($product->regular_price, 0, ',', '.') }}</span>
                                        @endif
                                        <span class="text-primary font-bold text-lg">Rp
                                            {{ number_format($onSale ? $product->sale_price : $product->regular_price, 0, ',', '.') }}</span>
                                    </p>
                                    <p class="text-gray-600 mb-6 text-sm leading-relaxed">
                                        {{ \Illuminate\Support\Str::limit(strip_tags((string) $product->short_description), 180) }}
                                    </p>
                                    <div class="flex space-x-2">
                                        <button type="submit" form="wishlist-add-form" name="product_id"
                                            value="{{ $product->id }}" title="Wishlist"
                                            class="px-4 py-2 border rounded hover:bg-primary hover:text-white transition">
                                            <i class="fa-regular fa-heart"></i>
                                        </button>
                                        <a href="{{ route('shop.product.details', $product->slug) }}"
                                            class="px-4 py-2 border rounded hover:bg-primary hover:text-white transition">
                                            <i class="fa-solid fa-bag-shopping"></i> Lihat Produk
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-12 flex justify-center">
                        {{ $products->links() }}
                    </div>

                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('form-filter');

            // Buka-tutup filter di HP; tetap terbuka setelah filter diterapkan
            const filterButton = document.getElementById('btn-filter');
            const filterPanel = document.getElementById('shop-filters');

            function showFilters(open) {
                filterPanel.classList.toggle('hidden', !open);
                filterButton.setAttribute('aria-expanded', open);

                try {
                    sessionStorage.setItem('shop-filters', open ? '1' : '0');
                } catch (error) {}
            }

            filterButton.addEventListener('click', () => showFilters(filterPanel.classList.contains('hidden')));

            try {
                if (sessionStorage.getItem('shop-filters') === '1') showFilters(true);
            } catch (error) {}

            // Toggle tampilan grid / list
            const views = {
                grid: [document.getElementById('btn-grid'), document.getElementById('product-grid-view')],
                list: [document.getElementById('btn-list'), document.getElementById('product-list-view')],
            };

            function showView(name) {
                Object.entries(views).forEach(([key, [button, panel]]) => {
                    const active = key === name;
                    panel.classList.toggle('hidden', !active);
                    button.classList.toggle('bg-primary', active);
                    button.classList.toggle('text-white', active);
                    button.classList.toggle('bg-gray-200', !active);
                });

                try {
                    localStorage.setItem('shop-view', name);
                } catch (error) {}
            }

            Object.entries(views).forEach(([key, [button]]) => {
                button.type = 'button'; // jangan ikut mengirim form filter
                button.addEventListener('click', () => showView(key));
            });

            try {
                if (localStorage.getItem('shop-view') === 'list') showView('list');
            } catch (error) {}

            // Auto submit filter checkbox dan sorting
            document.querySelectorAll('.auto-submit, .filter-checkbox').forEach(element => {
                element.addEventListener('change', function() {
                    const pageInput = form.querySelector('input[name="page"]');

                    if (pageInput) {
                        pageInput.remove();
                    }

                    form.submit();
                });
            });

            // Price Range Slider
            const minSlider = document.getElementById('range-min');
            const maxSlider = document.getElementById('range-max');

            const minDisplay = document.getElementById('price-min-display');
            const maxDisplay = document.getElementById('price-max-display');

            const rangeTrack = document.getElementById('range-track');

            let timeout = null;

            function updatePriceRange() {
                let min = parseInt(minSlider.value);
                let max = parseInt(maxSlider.value);

                const sliderMax = parseInt(minSlider.max);

                // Mencegah minimum melewati maksimum
                if (min >= max) {
                    min = max - 10;
                    minSlider.value = min;
                }

                // Mencegah maksimum melewati minimum
                if (max <= min) {
                    max = min + 10;
                    maxSlider.value = max;
                }

                // Update tampilan harga
                minDisplay.textContent = min.toLocaleString('id-ID');
                maxDisplay.textContent = max.toLocaleString('id-ID');

                // Update warna track
                const left = (min / sliderMax) * 100;
                const right = 100 - (max / sliderMax) * 100;

                rangeTrack.style.left = left + '%';
                rangeTrack.style.right = right + '%';
            }

            function submitPriceFilter() {
                clearTimeout(timeout);

                timeout = setTimeout(() => {
                    const pageInput = form.querySelector('input[name="page"]');

                    if (pageInput) {
                        pageInput.remove();
                    }

                    form.submit();
                }, 700);
            }

            minSlider.addEventListener('input', function() {
                updatePriceRange();
                submitPriceFilter();
            });

            maxSlider.addEventListener('input', function() {
                updatePriceRange();
                submitPriceFilter();
            });

            // Reset Price
            document.getElementById('reset-price').addEventListener('click', function() {
                minSlider.value = 0;
                maxSlider.value = {{ $priceCeiling }};

                updatePriceRange();

                const minInput = form.querySelector('input[name="min_price"]');
                const maxInput = form.querySelector('input[name="max_price"]');

                minInput.disabled = true;
                maxInput.disabled = true;

                form.submit();
            });

            // Initial state
            updatePriceRange();
        });
    </script>

    <dialog id="zoom-dialog" class="p-0 rounded-lg bg-white max-w-3xl w-[92vw] backdrop:bg-black/80">
        <div class="flex justify-between items-center gap-4 p-3">
            <p id="zoom-name" class="font-bold"></p>
            <button type="button" id="zoom-close" aria-label="Tutup" class="text-2xl px-2">&times;</button>
        </div>
        <img id="zoom-image" src="" alt="" class="w-full max-h-[80vh] object-contain">
    </dialog>

    <script>
        (function() {
            const dialog = document.getElementById('zoom-dialog');
            const image = document.getElementById('zoom-image');

            document.querySelectorAll('[data-zoom]').forEach(button => {
                button.addEventListener('click', event => {
                    event.preventDefault();
                    image.src = button.dataset.zoom;
                    image.alt = button.dataset.name;
                    document.getElementById('zoom-name').textContent = button.dataset.name;
                    dialog.showModal();
                });
            });

            document.getElementById('zoom-close').addEventListener('click', () => dialog.close());
            // Klik area gelap untuk menutup; tombol Esc sudah otomatis
            dialog.addEventListener('click', event => {
                if (event.target === dialog) dialog.close();
            });
        })();
    </script>
</x-app-layout>
