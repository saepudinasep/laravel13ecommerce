<x-app-layout>
    <section class="relative bg-gray-50 overflow-hidden">
        @if ($banners->isNotEmpty())
            <div class="swiper-container main-slider h-[420px] lg:h-[540px]">
                <div class="swiper-wrapper">
                    @foreach ($banners as $banner)
                        <div class="swiper-slide relative bg-cover bg-center flex items-center"
                            style="background-image: url('{{ asset('uploads/banners/' . $banner->image) }}')">
                            <div class="absolute inset-0 bg-black/40"></div>
                            <div class="relative container mx-auto px-6 text-white">
                                <h2 class="text-4xl lg:text-6xl font-bold mb-3">{{ $banner->title }}</h2>
                                <p class="text-lg mb-6">{{ $banner->subtitle }}</p>
                                <a href="{{ $banner->link ?: route('shop.index') }}"
                                    class="inline-block bg-primary text-white px-8 py-3 rounded font-bold">Belanja
                                    Sekarang</a>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="swiper-pagination"></div>
            </div>
        @else
            <div class="bg-sky-800 text-white text-center py-24 px-4">
                <h2 class="text-4xl lg:text-5xl font-bold mb-3">Sports &amp; Outdoor</h2>
                <p class="mb-6">Perlengkapan olahraga, sepeda, fitness, dan camping.</p>
                <a href="{{ route('shop.index') }}"
                    class="inline-block bg-white text-sky-800 px-8 py-3 rounded font-bold">Belanja Sekarang</a>
            </div>
        @endif
    </section>

    @if ($categories->isNotEmpty())
        <section class="py-12">
            <div class="container mx-auto px-4">
                <h2 class="text-2xl font-bold text-center mb-8">Kategori</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4">
                    @foreach ($categories as $category)
                        <a href="{{ route('shop.index', ['category' => [$category->id]]) }}"
                            class="border rounded-xl p-4 text-center hover:shadow-lg transition">
                            @if ($category->image)
                                <img src="{{ asset('uploads/categories/' . $category->image) }}" alt=""
                                    class="mx-auto w-20 h-20 object-contain">
                            @endif
                            <span class="block mt-2 text-sm font-semibold">{{ $category->name }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @foreach ($sections as $heading => $items)
        @if ($items->isNotEmpty())
            <section class="py-10">
                <div class="container mx-auto px-4">
                    <h2 class="text-2xl font-bold text-center mb-8">{{ $heading }}</h2>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                        @foreach ($items as $product)
                            @include('partials.product-card')
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @endforeach
</x-app-layout>
