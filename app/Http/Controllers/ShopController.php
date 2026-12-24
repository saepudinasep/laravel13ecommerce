<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

class ShopController extends Controller
{

    public function index(Request $request)
    {
        $query = Product::query()
            ->where('status', '1');

        // Sorting
        $sortBy = request()->input('sort_by', 'newest');

        switch ($sortBy) {
            case 'price_asc':
                $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), regular_price) ASC');
                break;

            case 'price_desc':
                $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), regular_price) DESC');
                break;

            case 'featured':
                $query->orderBy('featured', 'desc')
                    ->latest();
                break;

            case 'newest':
            default:
                $sortBy = 'newest';
                $query->latest();
                break;
        }

        // Product per page
        $perPage = (int) request()->input('per_page', 12);

        $allowedPerPage = [12, 24, 36, 48];

        if (!in_array($perPage, $allowedPerPage)) {
            $perPage = 12;
        }

        if ($request->filled('brand')) {
            $brandIds = $request->input('brand', []);
            $query->whereIn('brand_id', $brandIds);
        }

        if ($request->filled('category')) {
            $categoryIds = $request->input('category', []);
            $categoryIds = Category::whereIn('id', $categoryIds)->orWhereIn('parent_id', $categoryIds)->pluck('id');
        }

        // Filter By Price
        $highest = Product::where('status', true)
            ->selectRaw('MAX(COALESCE(NULLIF(sale_price, 0), regular_price)) AS price')
            ->value('price');
        $priceCeiling = max(1000, (int) ceil($highest / 1000) * 1000);

        $minPrice = $request->input('min_price', 0);
        $maxPrice = $request->input('max_price', $priceCeiling);

        // Validasi harga
        $minPrice = is_numeric($minPrice) ? max(0, (float) $minPrice) : 0;
        $maxPrice = is_numeric($maxPrice) ? max(0, (float) $maxPrice) : $priceCeiling;

        // Pastikan minimum tidak lebih besar dari maksimum
        if ($minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        if ($request->has('min_price') || $request->has('max_price')) {
            $query->whereRaw(
                'COALESCE(NULLIF(sale_price, 0), regular_price) BETWEEN ? AND ?',
                [$minPrice, $maxPrice]
            );
        }

        if ($request->filled('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', '%' . $searchTerm . '%')
                    ->orWhere('description', 'like', '%' . $searchTerm . '%');
            });
        }

        // Pagination
        $products = $query->paginate($perPage)->withQueryString();
        $brands = Brand::withCount('products')->orderBy('name', 'asc')->get();
        $categories = Category::withCount('products')->orderBy('name', 'asc')->get();

        return view('shop.index', compact('products', 'brands', 'categories', 'priceCeiling'));
    }

    public function productDetails(string $slug)
    {
        $product = Product::where('slug', $slug)
            ->where('status', true)
            ->firstOrFail(); // produk nonaktif menghasilkan 404

        $relatedProducts = Product::where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->where('status', true)
            ->latest()
            ->take(8)
            ->get();

        return view('shop.details', compact('product', 'relatedProducts'));
    }
}
