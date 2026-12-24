<?php

namespace App\Http\Controllers;

use App\Facades\Cart;
use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index()
    {
        $wishlist = Cart::instance('wishlist');
        $wishlistItems = $wishlist->content();

        return view('wishlist.index', compact('wishlistItems', 'wishlist'));
    }

    public function add_to_wishlist(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
        ]);

        $product = Product::where('status', '1')
            ->findOrFail($validated['product_id']);

        $wishlist = Cart::instance('wishlist');

        // Periksa apakah produk sudah ada di wishlist
        $existingItem = $wishlist->content()->first(
            fn($item) => (int) $item->id === (int) $product->id
        );

        // Jika sudah ada, hapus dari wishlist
        if ($existingItem) {
            $wishlist->remove($existingItem->rowId);

            return back()->with(
                'success',
                'Product removed from wishlist successfully.'
            );
        }

        // Ambil harga produk dari database
        $price = (
            $product->sale_price &&
            $product->sale_price < $product->regular_price
        ) ? $product->sale_price : $product->regular_price;

        // Jika belum ada, tambahkan ke wishlist
        $wishlist->add(
            $product->id,
            $product->name,
            1,
            (float) $price
        )->associate(Product::class);

        return back()->with(
            'success',
            'Product added to wishlist successfully.'
        );
    }

    public function remove_from_wishlist(string $rowId)
    {
        $wishlist = Cart::instance('wishlist');

        if (!$wishlist->content()->has($rowId)) {
            return back()->with('error', 'Wishlist item not found.');
        }

        $wishlist->remove($rowId);

        return back()->with('success', 'Product removed from wishlist.');
    }

    public function update_wishlist(Request $request, string $rowId)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $wishlist = Cart::instance('wishlist');

        $updated = $wishlist->update(
            $rowId,
            (int) $validated['quantity']
        );

        if (!$updated) {
            return back()->with('error', 'Wishlist item not found.');
        }

        return back()->with('success', 'Wishlist quantity updated successfully.');
    }

    public function clear_wishlist()
    {
        Cart::instance('wishlist')->destroy();

        return back()->with('success', 'Wishlist cleared successfully.');
    }

    public function add_to_cart(string $rowId)
    {
        // Ambil item dari Wishlist
        $item = Cart::instance('wishlist')
            ->content()
            ->get($rowId);

        if (!$item) {
            return back()->with('error', 'Wishlist item not found.');
        }

        // Pastikan produk masih tersedia
        $product = Product::where('status', '1')
            ->find($item->id);

        if (!$product) {
            return back()->with(
                'error',
                'This product is no longer available.'
            );
        }

        if ($product->sellableVariants()->isNotEmpty()) {
            return redirect()->route('shop.product.details', $product->slug)
                ->with('error', 'Please choose a size or color.');
        }

        // Ambil harga terbaru dari database
        $price = (
            $product->sale_price &&
            $product->sale_price < $product->regular_price
        ) ? $product->sale_price : $product->regular_price;

        // Tambahkan produk ke Cart
        Cart::instance('cart')
            ->add(
                $product->id,
                $product->name,
                (int) $item->qty,
                (float) $price
            )
            ->associate(Product::class);

        // Hapus produk dari Wishlist
        // Panggil instance wishlist kembali secara eksplisit
        Cart::instance('wishlist')->remove($rowId);

        return back()->with(
            'success',
            'Product added to cart successfully and removed from wishlist.'
        );
    }
}
