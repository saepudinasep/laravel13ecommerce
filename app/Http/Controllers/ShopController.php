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
}
