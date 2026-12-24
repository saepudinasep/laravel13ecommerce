<x-app-layout>
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('assets/images/page-banner.jpg');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Product Details</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="index.php" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Product Details</li>
            </ul>
        </div>
    </div>

    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row gap-12">

                <div class="w-full md:w-1/2 overflow-hidden">
                    <div class="swiper gallery-top mb-4 rounded border bg-gray-50">
                        <div class="swiper-wrapper">
                            <div class="swiper-slide"><img src="{{ asset('uploads/products/' . $product->image) }}"
                                    class="w-full h-auto object-cover" alt="{{ $product->name }}"></div>
                            @if ($product->images)
                                @foreach (explode(',', $product->images) as $image)
                                    <div class="swiper-slide"><img src="{{ asset('uploads/products/' . $image) }}"
                                            class="w-full h-auto object-cover" alt="{{ $product->name }}"></div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                    <div class="swiper gallery-thumbs mt-4">
                        <div class="swiper-wrapper">

                            <div class="swiper-slide cursor-pointer border rounded overflow-hidden">
                                <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}"
                                    class="w-full h-full object-cover" alt="{{ $product->name }}">
                            </div>
                            @if ($product->images)
                                @foreach (explode(',', $product->images) as $image)
                                    <div class="swiper-slide cursor-pointer border rounded overflow-hidden">
                                        <img src="{{ asset('uploads/products/thumbnails/' . $image) }}"
                                            class="w-full h-full object-cover" alt="{{ $product->name }}">
                                    </div>
                                @endforeach
                            @endif

                        </div>
                    </div>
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

                    <div class="flex items-center mb-6 space-x-4">
                        <div class="text-yellow-400 text-sm">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-regular fa-star"></i>
                        </div>
                        <a href="#reviews" class="text-sm text-gray-500 hover:text-primary">( 1 Customer Review )</a>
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
                        <p><span class="font-bold text-gray-800 w-24 inline-block">Categories:</span> <a href="#"
                                class="hover:text-primary">{{ $product->category->name }}</a>, <a href="#"
                                class="hover:text-primary">Home</a></p>
                        <p><span class="font-bold text-gray-800 w-24 inline-block">Tags:</span> <a href="#"
                                class="hover:text-primary">Furniture</a></p>
                        <div class="flex items-center">
                            <span class="font-bold text-gray-800 w-24 inline-block">Share:</span>
                            <div class="flex space-x-4">
                                <a href="#" class="hover:text-primary"><i
                                        class="fa-brands fa-facebook-f"></i></a>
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
                    data-target="review">Reviews (03)</button>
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
                    <div class="space-y-6 mb-10">
                        <div class="flex gap-4">
                            <img src="assets/images/author/author-1.png" class="w-16 h-16 rounded-full"
                                alt="User">
                            <div>
                                <h6 class="font-bold">Rosie Silva <span
                                        class="text-xs font-normal text-gray-500 ml-2">11/20/2023</span></h6>
                                <div class="text-yellow-400 text-xs my-1">
                                    <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i
                                        class="fa fa-star"></i><i class="fa fa-star"></i>
                                </div>
                                <p class="text-sm">Lorem ipsum dolor sit amet consectetur adipisicing elit. Esse
                                    deleniti itaque velit explicabo at eum incidunt vel reprehenderit.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <img src="assets/images/author/author-2.png" class="w-16 h-16 rounded-full"
                                alt="User">
                            <div>
                                <h6 class="font-bold">Aidyn Cody <span
                                        class="text-xs font-normal text-gray-500 ml-2">11/20/2023</span></h6>
                                <div class="text-yellow-400 text-xs my-1">
                                    <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i
                                        class="fa fa-star"></i><i class="fa fa-star-o"></i>
                                </div>
                                <p class="text-sm">Lorem ipsum dolor sit amet consectetur adipisicing elit. Esse
                                    deleniti itaque velit explicabo at eum incidunt vel reprehenderit.</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded border">
                        <h3 class="text-xl font-bold mb-4">Add a review</h3>
                        <form class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <input type="text" placeholder="Enter your name"
                                    class="w-full border p-3 rounded focus:border-primary outline-none">
                                <input type="email" placeholder="john.smith@example.com"
                                    class="w-full border p-3 rounded focus:border-primary outline-none">
                            </div>
                            <div>
                                <label class="block mb-2 font-medium">Rating:</label>
                                <div
                                    class="text-gray-400 hover:text-yellow-400 cursor-pointer text-lg inline-block transition">
                                    <i class="fa fa-star-o"></i> <i class="fa fa-star-o"></i> <i
                                        class="fa fa-star-o"></i> <i class="fa fa-star-o"></i> <i
                                        class="fa fa-star-o"></i>
                                </div>
                            </div>
                            <textarea placeholder="Write your comments here"
                                class="w-full border p-3 rounded h-32 focus:border-primary outline-none"></textarea>
                            <button class="bg-sky-700 text-white px-6 py-2 rounded hover:bg-primary transition">Submit
                                Review</button>
                        </form>
                    </div>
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
            // PRODUCT MAIN GALLERY
            // =====================================
            const galleryThumbs = new Swiper('.gallery-thumbs', {
                spaceBetween: 10,
                slidesPerView: 5,
                freeMode: true,
                watchSlidesProgress: true,
                slideToClickedSlide: true,
            });

            const galleryTop = new Swiper('.gallery-top', {
                spaceBetween: 10,
                slidesPerView: 1,
                loop: false,
                thumbs: {
                    swiper: galleryThumbs,
                },
            });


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
</x-app-layout>
