@php
    // Pola nama route => judul; yang lebih spesifik ditulis lebih dulu
    $titles = [
        'home.index' => 'Home', 'shop.index' => 'Shop', 'contact.index' => 'Contact',
        'cart.*' => 'Cart', 'wishlist.*' => 'Wishlist', 'checkout.*' => 'Checkout',
        'orders.index' => 'My Orders', 'users.*' => 'My Account', 'profile.*' => 'Profile',
        'pages.about' => 'About Us', 'pages.how-to-shop' => 'How to Shop', 'pages.faq' => 'FAQ',
        'login' => 'Login', 'register' => 'Register', 'password.*' => 'Password',
        'admin.index' => 'Dashboard', 'admin.product*' => 'Products', 'admin.categor*' => 'Categories',
        'admin.brand*' => 'Brands', 'admin.coupon*' => 'Coupons', 'admin.orders*' => 'Orders',
        'admin.stock*' => 'Stock History', 'admin.customers*' => 'Customers', 'admin.banners*' => 'Banners',
        'admin.contact-messages*' => 'Contact Messages', 'admin.reviews*' => 'Reviews',
        'admin.reports*' => 'Sales Report', 'admin.settings*' => 'General Settings', 'admin.search' => 'Search',
    ];
    $pageTitle = collect($titles)->first(fn ($title, $pattern) => request()->routeIs($pattern));

    if (request()->routeIs('shop.product.details') && isset($product)) {
        $pageTitle = $product->name;
    } elseif (request()->routeIs('orders.show') && isset($order)) {
        $pageTitle = "ORD-{$order->id}";
    }

    $siteName = \App\Models\StoreSetting::current()->name;
@endphp
<title>{{ $pageTitle ? "{$pageTitle} - {$siteName}" : $siteName }}</title>
