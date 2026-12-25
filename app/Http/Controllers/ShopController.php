<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductVariant;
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
            // Sertakan semua turunan dan produk yang memakai kategori tambahan
            $categoryIds = $this->withDescendants((array) $request->input('category'));
            $query->where(fn($q) => $q->whereIn('category_id', $categoryIds)
                ->orWhereHas('categories', fn($c) => $c->whereIn('categories.id', $categoryIds)));
        }

        $selectedColors = array_filter((array) $request->input('color'), 'is_string');
        if ($selectedColors) {
            $query->whereHas('variants', fn($q) => $q->where('is_active', true)->whereIn('color', $selectedColors));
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
        // Jumlah per kategori dihitung dengan aturan yang sama seperti filter
        $categories = Category::orderBy('name', 'asc')->get()->each(function (Category $category) {
            $ids = $this->withDescendants([$category->id]);
            $category->products_count = Product::where('status', true)
                ->where(fn($q) => $q->whereIn('category_id', $ids)
                    ->orWhereHas('categories', fn($c) => $c->whereIn('categories.id', $ids)))
                ->count();
        });

        // Hanya warna dari varian aktif milik produk aktif
        $colors = ProductVariant::where('is_active', true)
            ->whereHas('product', fn($q) => $q->where('status', true))
            ->whereNotNull('color')->where('color', '!=', '')
            ->distinct()->orderBy('color')->pluck('color');

        return view('shop.index', compact('products', 'brands', 'categories', 'priceCeiling', 'colors'));
    }

    /** ID kategori yang dipilih beserta seluruh subkategorinya. */
    private function withDescendants(array $ids): array
    {
        $children = once(fn() => Category::get(['id', 'parent_id'])->groupBy('parent_id'));
        $queue = array_map('intval', array_filter($ids, 'is_numeric'));
        $result = [];

        while ($queue) {
            $id = array_pop($queue);
            if (isset($result[$id])) {
                continue;
            }
            $result[$id] = $id;
            foreach ($children->get($id, []) as $child) {
                $queue[] = $child->id;
            }
        }

        return array_values($result);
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
