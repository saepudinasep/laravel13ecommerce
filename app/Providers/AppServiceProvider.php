<?php

namespace App\Providers;

use App\Facades\Cart;
use App\Models\StoreSetting;
use App\Services\CartService;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('cart', function ($app) {
            return new CartService;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $loader = AliasLoader::getInstance();
        $loader->alias('Cart', Cart::class);
        View::composer('layouts.app', function ($view) {
            $view->with('storeSettings', StoreSetting::current());
        });
    }
}
