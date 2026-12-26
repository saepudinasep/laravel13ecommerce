@php
    $footerCategories = \App\Models\Category::has('linkedProducts')->orderBy('name')->take(5)->get();
    $footerLinks = [
        'Information' => [
            'About Us' => route('pages.about'),
            'How to Shop' => route('pages.how-to-shop'),
            'FAQ' => route('pages.faq'),
            'Contact Us' => route('contact.index'),
        ],
        'My Account' => [
            auth()->check() ? 'My Account' : 'Sign In' => auth()->check() ? route('users.index') : route('login'),
            'View Cart' => route('cart.index'),
            'My Wishlist' => route('wishlist.index'),
            'Track My Order' => route('orders.index'),
        ],
    ];
@endphp
<footer class="bg-sky-800 text-gray-100 py-16">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <div>
                <img src="{{ asset('assets/images/logo-w.png') }}" alt="{{ $storeSettings->name }}"
                    class="mb-6 max-w-[200px]" />
                <ul class="space-y-2 text-sm mb-4">
                    <li><i class="fa-solid fa-location-dot w-5"></i> {{ config('shop.contact.address') }}</li>
                    <li><i class="fa-solid fa-phone w-5"></i>
                        <a href="tel:{{ preg_replace('/\D/', '', config('shop.contact.phone')) }}"
                            class="hover:text-primary">{{ config('shop.contact.phone') }}</a>
                    </li>
                    <li><i class="fa-solid fa-envelope w-5"></i>
                        <a href="mailto:{{ config('shop.contact.email') }}"
                            class="hover:text-primary">{{ config('shop.contact.email') }}</a>
                    </li>
                </ul>
                <p class="text-sm mb-2">Perlengkapan olahraga, sepeda, fitness, dan camping.</p>
                <p class="text-sm text-yellow-200">Proyek portofolio, bukan toko sungguhan.</p>
                <div class="flex space-x-4 mt-6">
                    <a href="https://github.com/saepudinasep/laravel13ecommerce" target="_blank" rel="noopener"
                        aria-label="GitHub"
                        class="w-8 h-8 rounded-full bg-gray-800 flex items-center justify-center hover:bg-primary transition"><i
                            class="fab fa-github"></i></a>
                    <a href="https://www.instagram.com/wctv" target="_blank" rel="noopener" aria-label="Instagram"
                        class="w-8 h-8 rounded-full bg-gray-800 flex items-center justify-center hover:bg-primary transition"><i
                            class="fab fa-instagram"></i></a>
                </div>
            </div>

            <div>
                <h4 class="text-white font-bold text-lg mb-6">Our Categories</h4>
                <ul class="space-y-2 text-sm">
                    @foreach ($footerCategories as $category)
                        <li><a href="{{ route('shop.index', ['category' => [$category->id]]) }}"
                                class="hover:text-primary transition">{{ $category->name }}</a></li>
                    @endforeach
                    <li><a href="{{ route('shop.index') }}" class="hover:text-primary transition">Semua Produk</a></li>
                </ul>
            </div>

            @foreach ($footerLinks as $heading => $links)
                <div>
                    <h4 class="text-white font-bold text-lg mb-6">{{ $heading }}</h4>
                    <ul class="space-y-2 text-sm">
                        @foreach ($links as $label => $url)
                            <li><a href="{{ $url }}"
                                    class="hover:text-primary transition">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <div class="border-t border-gray-400 mt-12 pt-8 flex flex-col md:flex-row justify-between items-center">
            <p class="text-sm">&copy; {{ date('Y') }} {{ $storeSettings->name }} All rights reserved.</p>
            <img src="{{ asset('assets/images/payment.png') }}" alt="Metode pembayaran" class="mt-4 md:mt-0" />
        </div>
    </div>
</footer>
