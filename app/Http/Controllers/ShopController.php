<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index()
    {
        $products = Product::where('status', '1')->orderBy('created_at', 'desc')->paginate(10);
        return view('shop.index', compact('products'));
    }

    public function productDetails(string $slug)
    {
        $product = Product::where('slug', $slug)->firstOrFail();
        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('status', '1')
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();
        return view('shop.details', compact('product', 'relatedProducts'));
    }
}
