<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $products = fn() => Product::where('status', true);

        return view('index', [
            'banners' => Banner::where('is_active', true)->orderBy('sort_order')->get(),
            'categories' => Category::where('status', true)->orderBy('name')->get(),
            'sections' => [
                'Produk Unggulan' => $products()->where('featured', true)->latest()->take(8)->get(),
                'Sedang Diskon' => $products()->whereNotNull('sale_price')
                    ->whereColumn('sale_price', '<', 'regular_price')->latest()->take(4)->get(),
                'Produk Terbaru' => $products()->latest()->take(8)->get(),
            ],
        ]);
    }
}
