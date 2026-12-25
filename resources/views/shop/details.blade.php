<x-app-layout>
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Product Details</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home.index') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Product Details</li>
            </ul>
        </div>
    </div>

    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row gap-12">

                @php
                    $photos = array_values(
                        array_filter(array_map('trim', [$product->image, ...explode(',', (string) $product->images)])),
                    );
                @endphp
                <div class="w-full lg:w-1/2">
                    <div class="relative rounded border bg-gray-50 overflow-hidden">
                        @if ($photos)
                            <img id="main-photo" src="{{ asset('uploads/products/' . $photos[0]) }}"
                                class="w-full h-auto object-cover" alt="{{ $product->name }}">
                        @endif
                        @if (count($photos) > 1)
                            <button type="button" id="photo-prev" aria-label="Foto sebelumnya"
                                class="absolute left-3 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center rounded-full bg-white/80 backdrop-blur text-gray-700 shadow-lg transition hover:bg-primary hover:text-white hover:scale-110">
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                            <button type="button" id="photo-next" aria-label="Foto berikutnya"
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center rounded-full bg-white/80 backdrop-blur text-gray-700 shadow-lg transition hover:bg-primary hover:text-white hover:scale-110">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        @endif
                    </div>
                    @if (count($photos) > 1)
                        <div id="photo-strip" class="flex gap-2 mt-4 overflow-x-auto scroll-smooth">
                            @foreach ($photos as $index => $photo)
                                <button type="button" data-photo="{{ asset('uploads/products/' . $photo) }}"
                                    aria-label="Foto {{ $index + 1 }}"
                                    class="shrink-0 w-1/5 border-2 rounded overflow-hidden {{ $index === 0 ? 'border-primary' : 'border-transparent' }}">
                                    <img src="{{ asset('uploads/products/thumbnails/' . $photo) }}" alt=""
                                        class="w-full aspect-square object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="w-full lg:w-1/2">
                    <h2 class="text-3xl font-bold mb-4">{{ $product->name }}</h2>

                    <div class="flex items-center space-x-4 mb-4">
                        @if ($product->sale_price && $product->sale_price < $product->regular_price)
                            <span class="text-xl text-gray-400 line-through">
                                Rp {{ number_format($product->regular_price, 2, ',', '.') }}
                            </span>
                        @endif
                        <span id="product-price" class="text-2xl text-primary font-bold">
                            Rp
                            {{ $product->sale_price ? number_format($product->sale_price, 2, ',', '.') : number_format($product->regular_price, 2, ',', '.') }}
                        </span>
                    </div>

                    @php
                        $reviews = $product->reviews()->where('is_visible', true)->with('user')->latest()->get();
                        $average = (int) round($reviews->avg('rating') ?? 0);
                    @endphp
                    <div class="flex items-center mb-6 space-x-4">
                        <span
                            class="text-yellow-500">{{ str_repeat('★', $average) }}{{ str_repeat('☆', 5 - $average) }}</span>
                        <a href="#details-tabs"
                            class="text-sm text-gray-500 hover:text-primary">({{ $reviews->count() }} review)</a>
                    </div>

                    <p class="text-gray-600 mb-8 leading-relaxed">
                        {{ $product->short_description }}
                    </p>


                    <form action="{{ route('cart.add') }}" method="POST"
                        class="flex flex-wrap items-center gap-4 mb-8">
                        @csrf

                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        @foreach (['success' => 'text-green-700', 'error' => 'text-red-500'] as $type => $color)
                            @if (session($type))
                                <p class="w-full text-sm {{ $color }}">{{ session($type) }}</p>
                            @endif
                        @endforeach

                        @php
                            $choices = $product->sellableVariants();
                        @endphp
                        @if ($choices->isNotEmpty())
                            <label class="block w-full">
                                <span class="font-bold block mb-2">Size / Color</span>
                                <select name="variant_id" required class="w-full border rounded px-3 py-2"
                                    onchange="document.getElementById('product-price').textContent = this.selectedOptions[0].dataset.price || document.getElementById('product-price').textContent">
                                    <option value="">Choose an option</option>
                                    @foreach ($choices as $variant)
                                        @php
                                            $source = $variant->is_default ? $product : $variant;
                                            $price =
                                                $source->sale_price && $source->sale_price < $source->regular_price
                                                    ? $source->sale_price
                                                    : $source->regular_price;
                                        @endphp
                                        <option value="{{ $variant->id }}"
                                            data-price="Rp {{ number_format($price, 2, ',', '.') }}"
                                            @disabled($source->quantity < 1)>
                                            {{ $variant->name }}
                                            ({{ $source->quantity > 0 ? 'stock ' . $source->quantity : 'out of stock' }})
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                        @endif

                        <div class="flex border rounded">
                            <div class="flex border rounded overflow-hidden">
                                <button type="button" class="qty-btn px-4 py-2 hover:bg-gray-100"
                                    onclick="updateQty(-1)">
                                    -
                                </button>

                                <input type="number" name="quantity" id="qty-input" value="1" min="1"
                                    class="w-14 text-center focus:outline-none border-x" readonly>

                                <button type="button" class="qty-btn px-4 py-2 hover:bg-gray-100"
                                    onclick="updateQty(1)">
                                    +
                                </button>
                            </div>
                        </div>

                        <button type="submit"
                            class="bg-sky-700 text-white px-8 py-3 rounded hover:bg-primary transition font-medium">
                            Add To Cart
                        </button>

                        <div class="flex space-x-2">
                            <a href=""
                                class="w-10 h-10 flex items-center justify-center border rounded hover:bg-primary hover:text-white transition">
                                <i class="fa-regular fa-heart text-xl"></i>
                            </a>

                            <a href="#"
                                class="w-10 h-10 flex items-center justify-center border rounded hover:bg-primary hover:text-white transition">
                                <i class="fa-solid fa-shuffle text-xl"></i>
                            </a>
                        </div>
                    </form>

                    <div class="space-y-2 text-sm text-gray-600 border-t pt-6">
                        <p><span class="font-bold text-gray-800 w-24 inline-block">SKU:</span> {{ $product->SKU }}</p>
                        <p><span class="font-bold text-gray-800 w-24 inline-block">Brand:</span>
                            {{ $product->brand->name }}</p>
                        <p><span class="font-bold text-gray-800 w-24 inline-block">Categories:</span>
                            @foreach ($product->categories->push($product->category)->filter()->unique('id') as $category)
                                <a href="{{ route('shop.index', ['category' => [$category->id]]) }}"
                                    class="hover:text-primary">{{ $category->name }}</a>
                                @if (!$loop->last)
                                    ,
                                @endif
                            @endforeach
                        </p>
                        <div class="flex items-center">
                            <span class="font-bold text-gray-800 w-24 inline-block">Share:</span>
                            <div class="flex space-x-4">
                                <a href="#" class="hover:text-primary"><i class="fa-brands fa-facebook-f"></i></a>
                                <a href="#" class="hover:text-primary"><i class="fa-brands fa-twitter"></i></a>
                                <a href="#" class="hover:text-primary"><i
                                        class="fa-brands fa-pinterest-p"></i></a>
                                <a href="#" class="hover:text-primary"><i
                                        class="fa-brands fa-instagram"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-10 bg-gray-50" id="details-tabs">
        <div class="container mx-auto px-4">
            <div class="flex justify-center border-b mb-8 overflow-x-auto">
                <button class="tab-btn px-6 py-3 font-medium text-gray-600 hover:text-primary transition"
                    data-target="info">Information</button>
                <button class="tab-btn active px-6 py-3 font-medium text-gray-600 hover:text-primary transition"
                    data-target="desc">Description</button>
                <button class="tab-btn px-6 py-3 font-medium text-gray-600 hover:text-primary transition"
                    data-target="review">Reviews ({{ $reviews->count() }})</button>
            </div>

            <div class="max-w-4xl mx-auto">
                <div id="info" class="tab-content hidden space-y-4">
                    <h4 class="font-bold text-lg">Information</h4>
                    {!! $product->information !!}
                </div>

                <div id="desc" class="tab-content">
                    <h4 class="font-bold text-lg">Description</h4>
                    {!! $product->description !!}
                </div>

                <div id="review" class="tab-content hidden">
                    @include('partials.reviews')
                </div>
            </div>
        </div>
    </section>

    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-end mb-8">
                <h2 class="text-2xl font-bold">Related Products</h2>
                <div class="flex space-x-2">
                    <button
                        class="related-prev w-10 h-10 rounded-full border hover:bg-primary hover:text-white transition flex items-center justify-center">
                        <i class="fa-solid fa-angle-left text-xl"></i>
                    </button>
                    <button
                        class="related-next w-10 h-10 rounded-full border hover:bg-primary hover:text-white transition flex items-center justify-center">
                        <i class="fa-solid fa-angle-right text-xl"></i>
                    </button>
                </div>
            </div>

            <div class="swiper related-slider overflow-hidden">
                <div class="swiper-wrapper">
                    @foreach ($relatedProducts as $product)
                        <div class="swiper-slide">
                            <div class="group text-center">
                                <div class="relative overflow-hidden bg-gray-100 rounded mb-4">
                                    <a href="{{ route('shop.product.details', $product->slug) }}"><img
                                            src="{{ asset('uploads/products/thumbnails/' . $product->image) }}"
                                            class="w-full object-cover group-hover:scale-105 transition duration-500"
                                            alt="{{ $product->name }}"></a>
                                    <div
                                        class="absolute bottom-4 left-0 right-0 flex justify-center space-x-2 opacity-0 group-hover:opacity-100 transition">
                                        <button
                                            class="w-8 h-8 bg-white rounded shadow hover:bg-primary hover:text-white flex items-center justify-center transition"><i
                                                class="fa-solid fa-magnifying-glass"></i></button>
                                        <button
                                            class="w-8 h-8 bg-white rounded shadow hover:bg-primary hover:text-white flex items-center justify-center transition"><i
                                                class="fa-solid fa-bag-shopping"></i></button>
                                        @php
                                            $isInWishlist = Cart::instance('wishlist')
                                                ->content()
                                                ->contains('id', $product->id);
                                        @endphp
                                        <form method="POST" action="{{ route('wishlist.add') }}">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="name" value="{{ $product->name }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <input type="hidden" name="price"
                                                value="{{ $product->sale_price ?? $product->regular_price }}">
                                            <button
                                                class="w-10 h-10 bg-white rounded-full shadow hover:bg-primary hover:text-white flex items-center justify-center transition">
                                                @if ($isInWishlist)
                                                    <i class="fa-solid fa-heart text-red-500"></i>
                                                @else
                                                    <i class="fa-regular fa-heart"></i>
                                                @endif
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <h4 class="font-medium hover:text-primary"><a
                                        href="{{ route('shop.product.details', $product->slug) }}">{{ $product->name }}</a>
                                </h4>
                                @if ($product->sale_price && $product->sale_price < $product->regular_price)
                                    <span class="text-xl text-gray-400 line-through">
                                        Rp {{ number_format($product->regular_price, 2, ',', '.') }}
                                    </span>
                                @endif
                                <span class="text-2xl text-primary font-bold">
                                    Rp
                                    {{ $product->sale_price ? number_format($product->sale_price, 2, ',', '.') : number_format($product->regular_price, 2, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            if (typeof Swiper === 'undefined') {
                console.error('Swiper belum berhasil dimuat!');
                return;
            }

            // =====================================
            // RELATED PRODUCTS SLIDER
            // =====================================
            const relatedSlider = new Swiper('.related-slider', {
                spaceBetween: 24,
                slidesPerView: 4,
                loop: false,
                navigation: {
                    nextEl: '.related-next',
                    prevEl: '.related-prev',
                },
                breakpoints: {
                    320: {
                        slidesPerView: 1,
                        spaceBetween: 15,
                    },
                    480: {
                        slidesPerView: 2,
                        spaceBetween: 15,
                    },
                    768: {
                        slidesPerView: 3,
                        spaceBetween: 20,
                    },
                    1024: {
                        slidesPerView: 4,
                        spaceBetween: 24,
                    },
                },
            });

        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const tabButtons = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');

            tabButtons.forEach(button => {
                button.addEventListener('click', function() {

                    const target = this.dataset.target;

                    // Reset semua tombol
                    tabButtons.forEach(tab => {
                        tab.classList.remove(
                            'active',
                            'border-sky-700',
                            'text-sky-700'
                        );

                        tab.classList.add(
                            'border-transparent',
                            'text-gray-600'
                        );
                    });

                    // Aktifkan tombol yang diklik
                    this.classList.add(
                        'active',
                        'border-sky-700',
                        'text-sky-700'
                    );

                    this.classList.remove(
                        'border-transparent',
                        'text-gray-600'
                    );

                    // Sembunyikan semua konten
                    tabContents.forEach(content => {
                        content.classList.add('hidden');
                    });

                    // Tampilkan konten sesuai tab
                    const activeContent = document.getElementById(target);

                    if (activeContent) {
                        activeContent.classList.remove('hidden');
                    }

                });
            });

        });
    </script>

    <script>
        (function() {
            const thumbs = Array.from(document.querySelectorAll('[data-photo]'));
            const strip = document.getElementById('photo-strip');
            let current = 0;

            function show(index) {
                // Dari foto terakhir kembali ke pertama, dan sebaliknya
                current = (index + thumbs.length) % thumbs.length;
                document.getElementById('main-photo').src = thumbs[current].dataset.photo;

                thumbs.forEach((thumb, i) => {
                    thumb.classList.toggle('border-primary', i === current);
                    thumb.classList.toggle('border-transparent', i !== current);
                });

                // Geser baris thumbnail tanpa menggulir halaman
                const thumb = thumbs[current];
                strip.scrollLeft += thumb.getBoundingClientRect().left - strip.getBoundingClientRect().left -
                    (strip.clientWidth - thumb.clientWidth) / 2;
            }

            thumbs.forEach((thumb, index) => thumb.addEventListener('click', () => show(index)));
            document.getElementById('photo-prev')?.addEventListener('click', () => show(current - 1));
            document.getElementById('photo-next')?.addEventListener('click', () => show(current + 1));
        })();
    </script>
</x-app-layout>
