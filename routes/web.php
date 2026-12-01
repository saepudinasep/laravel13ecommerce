<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\AuthAdmin;

// Route::get('/', function () {
//     return view('welcome');
// });
Route::get('/', [HomeController::class, 'index'])->name('home.index');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{slug}', [ShopController::class, 'productDetails'])->name('shop.product.details');

Route::controller(CartController::class)->group(function () {
    Route::get('/cart', 'index')->name('cart.index');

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
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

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

    Route::get('/admin/orders', [AdminController::class, 'order'])->name('admin.orders');
    Route::get('/admin/reviews', [AdminController::class, 'review'])->name('admin.reviews');
    Route::get('/admin/setting', [AdminController::class, 'setting'])->name('admin.settings');
});

require __DIR__ . '/auth.php';

Route::get('/check-gd', function () {
    return response()->json([
        'php_version' => PHP_VERSION,
        'php_binary' => PHP_BINARY,
        'php_ini' => php_ini_loaded_file(),
        'extension_dir' => ini_get('extension_dir'),
        'gd_loaded' => extension_loaded('gd'),
        'scanned_ini' => php_ini_scanned_files(),
        'loaded_extensions' => get_loaded_extensions(),
    ]);
});
