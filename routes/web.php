<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserAddressController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSearchController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\AuthAdmin;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\Auth;

// Route::get('/', function () {
//     return view('welcome');
// });
Route::get('/', [HomeController::class, 'index'])->name('home.index');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::view('/about', 'pages.about')->name('pages.about');
Route::view('/how-to-shop', 'pages.how-to-shop')->name('pages.how-to-shop');
Route::view('/faq', 'pages.faq')->name('pages.faq');
Route::get('/shop/{slug}', [ShopController::class, 'productDetails'])->name('shop.product.details');
Route::get('/contact', [ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::controller(CartController::class)->group(function () {
    Route::get('/cart', 'index')->name('cart.index');
    Route::post('/cart/coupon', 'applyCoupon')->name('cart.coupon.apply');
    Route::delete('/cart/coupon', 'removeCoupon')->name('cart.coupon.remove');
    Route::get('/cart/shipping/locations/{level}', 'shippingLocations')->whereIn('level', ['province', 'city', 'district', 'subdistrict'])->middleware('throttle:60,1')->name('cart.shipping.locations');
    Route::post('/cart/shipping/calculate', 'calculateShipping')->middleware('throttle:30,1')->name('cart.shipping.calculate');
    Route::post('/cart/shipping/select', 'selectShipping')->name('cart.shipping.select');

    Route::post('/cart/add', 'add_to_cart')->name('cart.add');

    Route::put('/cart/update/{rowId}', 'update_cart')
        ->name('cart.update');

    Route::delete('/cart/remove/{rowId}', 'remove_from_cart')
        ->name('cart.remove');

    Route::delete('/cart/clear', 'clear_cart')
        ->name('cart.clear');
});


Route::controller(WishlistController::class)->group(function () {
    Route::get('/wishlist', 'index')->name('wishlist.index');

    Route::post('/wishlist/add', 'add_to_wishlist')
        ->name('wishlist.add');

    Route::delete('/wishlist/remove/{rowId}', 'remove_from_wishlist')
        ->name('wishlist.remove');

    Route::put('/wishlist/update/{rowId}', 'update_wishlist')
        ->name('wishlist.update');

    Route::delete('/wishlist/clear', 'clear_wishlist')
        ->name('wishlist.clear');

    Route::post('/wishlist/add-to-cart/{rowId}', 'add_to_cart')
        ->name('wishlist.add-to-cart');
});

Route::get('/dashboard', function () {
    return redirect()->route(match (Auth::user()->utype) {
        'ADM' => 'admin.index',
        'STF' => 'admin.orders',
        default => 'users.index',
    });
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/addresses/{type}/edit', [UserAddressController::class, 'edit'])->whereIn('type', ['billing', 'shipping'])->name('users.addresses.edit');
    Route::put('/users/addresses/{type}', [UserAddressController::class, 'update'])->whereIn('type', ['billing', 'shipping'])->name('users.addresses.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->block(60, 10);
    Route::get('/orders', [CheckoutController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [CheckoutController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/pay', [CheckoutController::class, 'pay'])->name('orders.pay');
    Route::post('/orders/{order}/received', [CheckoutController::class, 'received'])->name('orders.received');
    Route::post('/products/{product:id}/reviews', [ReviewController::class, 'store'])
        ->middleware('throttle:10,1')->name('reviews.store');
});

Route::post('/midtrans/notification', MidtransNotificationController::class)->name('midtrans.notification');

Route::middleware([AuthAdmin::class])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');

    Route::get('/admin/brands', [AdminController::class, 'brands'])->name('admin.brands');
    Route::get('/admin/brand-add', [AdminController::class, 'brandAdd'])->name('admin.brand.add');
    Route::post('/admin/brand-store', [AdminController::class, 'brandStore'])->name('admin.brand.store');
    Route::get('/admin/brand-edit/{id}', [AdminController::class, 'brandEdit'])->name('admin.brand.edit');
    Route::put('/admin/brand-update/{id}', [AdminController::class, 'brandUpdate'])->name('admin.brand.update');
    Route::delete('/admin/brand-delete/{id}', [AdminController::class, 'brandDelete'])->name('admin.brand.delete');

    Route::get('/admin/categories', [AdminController::class, 'categories'])->name('admin.categories');
    Route::get('/admin/category-add', [AdminController::class, 'categoryAdd'])->name('admin.category.add');
    Route::post('/admin/category-store', [AdminController::class, 'categoryStore'])->name('admin.category.store');
    Route::get('/admin/category-edit/{id}', [AdminController::class, 'categoryEdit'])->name('admin.category.edit');
    Route::put('/admin/category-update/{id}', [AdminController::class, 'categoryUpdate'])->name('admin.category.update');
    Route::delete('/admin/category-delete/{id}', [AdminController::class, 'categoryDelete'])->name('admin.category.delete');

    Route::get('/admin/products', [ProductController::class, 'products'])->name('admin.products');
    Route::get('/admin/product-add', [ProductController::class, 'productAdd'])->name('admin.product.add');
    Route::post('/admin/product-store', [ProductController::class, 'productStore'])->name('admin.product.store');
    Route::get('/admin/product-edit/{id}', [ProductController::class, 'productEdit'])->name('admin.product.edit');
    Route::put('/admin/product-update/{id}', [ProductController::class, 'productUpdate'])->name('admin.product.update');
    Route::delete('/admin/product-delete/{id}', [ProductController::class, 'productDelete'])->name('admin.product.delete');
    Route::delete('/admin/product-bulk-delete', [ProductController::class, 'productBulkDelete'])->name('admin.product.bulk.delete');
    Route::post('/admin/products/{product:id}/variants', [ProductVariantController::class, 'store'])->name('admin.variant.store');
    Route::put('/admin/products/{product:id}/variants/{variant}', [ProductVariantController::class, 'update'])->withoutScopedBindings()->name('admin.variant.update');
    Route::delete('/admin/products/{product:id}/variants/{variant}', [ProductVariantController::class, 'destroy'])->withoutScopedBindings()->name('admin.variant.destroy');
    Route::get('/admin/products-export', [ProductController::class, 'productExport'])->name('admin.products.export');

    Route::get('/admin/coupons', [CouponController::class, 'coupons'])->name('admin.coupons');
    Route::get('/admin/coupon-add', [CouponController::class, 'coupon_add'])->name('admin.coupon.add');
    Route::post('/admin/coupon-store', [CouponController::class, 'coupon_store'])->name('admin.coupon.store');
    Route::get('/admin/coupon-edit/{id}', [CouponController::class, 'coupon_edit'])->name('admin.coupon.edit');
    Route::put('/admin/coupon-update/{id}', [CouponController::class, 'coupon_update'])->name('admin.coupon.update');
    Route::delete('/admin/coupon-delete/{id}', [CouponController::class, 'coupon_delete'])->name('admin.coupon.delete');

    Route::get('/admin/customers', [CustomerController::class, 'index'])->name('admin.customers');
    Route::get('/admin/customers/create', [CustomerController::class, 'create'])->name('admin.customers.create');
    Route::post('/admin/customers', [CustomerController::class, 'store'])->name('admin.customers.store');
    Route::get('/admin/customers/{id}/edit', [CustomerController::class, 'edit'])->name('admin.customers.edit');
    Route::put('/admin/customers/{id}', [CustomerController::class, 'update'])->name('admin.customers.update');
    Route::delete('/admin/customers/{id}', [CustomerController::class, 'destroy'])->name('admin.customers.destroy');

    Route::get('/admin/stock-movements', fn() => view('admin.stock-movements', [
        'movements' => InventoryMovement::with(['product', 'user'])->latest('id')->paginate(25),
    ]))->name('admin.stock.movements');
    Route::get('/admin/orders', [OrderController::class, 'index'])->name('admin.orders');
    Route::get('/admin/orders/create', [OrderController::class, 'create'])->name('admin.orders.create');
    Route::post('/admin/orders', [OrderController::class, 'store'])->name('admin.orders.store');
    Route::get('/admin/orders/{order}', [OrderController::class, 'show'])->name('admin.orders.show');
    Route::put('/admin/orders/{order}', [OrderController::class, 'update'])->name('admin.orders.update');

    Route::get('/admin/banners', [BannerController::class, 'index'])->name('admin.banners');
    Route::post('/admin/banners', [BannerController::class, 'store'])->name('admin.banners.store');
    Route::put('/admin/banners/{banner}', [BannerController::class, 'toggle'])->name('admin.banners.toggle');
    Route::delete('/admin/banners/{banner}', [BannerController::class, 'destroy'])->name('admin.banners.destroy');

    Route::get('/admin/contact-messages', [ContactController::class, 'messages'])->name('admin.contact-messages.index');
    Route::get('/admin/contact-messages/{message}', [ContactController::class, 'show'])->name('admin.contact-messages.show');

    Route::get('/admin/reviews', [ReviewController::class, 'index'])->name('admin.reviews');
    Route::put('/admin/reviews/{review}', [ReviewController::class, 'toggle'])->name('admin.reviews.toggle');

    Route::get('/admin/reports', [SalesReportController::class, 'index'])->name('admin.reports');
    Route::get('/admin/reports/export', [SalesReportController::class, 'export'])->name('admin.reports.export');

    Route::get('/admin/setting', [AdminSettingsController::class, 'index'])->name('admin.settings');
    Route::put('/admin/setting/profile', [AdminSettingsController::class, 'updateProfile'])->name('admin.settings.profile');
    Route::get('/admin/setting/avatar', [AdminSettingsController::class, 'avatar'])->name('admin.settings.avatar');
    Route::put('/admin/setting/store', [AdminSettingsController::class, 'updateStore'])->name('admin.settings.store');

    Route::get('/admin/search', AdminSearchController::class)->name('admin.search');
});

require __DIR__ . '/auth.php';

// Route::get('/check-gd', function () {
//     return response()->json([
//         'php_version' => PHP_VERSION,
//         'php_binary' => PHP_BINARY,
//         'php_ini' => php_ini_loaded_file(),
//         'extension_dir' => ini_get('extension_dir'),
//         'gd_loaded' => extension_loaded('gd'),
//         'scanned_ini' => php_ini_scanned_files(),
//         'loaded_extensions' => get_loaded_extensions(),
//     ]);
// });
