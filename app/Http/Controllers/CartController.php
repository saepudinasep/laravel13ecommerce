<?php

namespace App\Http\Controllers;

use App\Facades\Cart;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function add_to_cart(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        // Ambil produk dari database
        $product = Product::where('status', '1')
            ->findOrFail($validated['product_id']);

        // Tentukan harga produk dari database
        $price = ($product->sale_price && $product->sale_price < $product->regular_price)
            ? $product->sale_price
            : $product->regular_price;

        // Tambahkan produk ke keranjang
        Cart::instance('cart')
            ->add(
                $product->id,
                $product->name,
                $validated['quantity'],
                (float) $price
            )
            ->associate(Product::class);

        return back()->with('success', 'Product added to cart successfully.');
    }
}
