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
                $query->orderBy('is_featured', 'desc')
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
            $query->whereIn('category_id', $categoryIds);
        }

        // Pagination
        $products = $query->paginate($perPage)->withQueryString();
        $brands = Brand::withCount('products')->orderBy('name', 'asc')->get();
        $categories = Category::withCount('products')->orderBy('name', 'asc')->get();

        return view('shop.index', compact('products', 'brands', 'categories'));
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
