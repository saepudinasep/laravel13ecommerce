<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Intervention\Image\Laravel\Facades\Image;

class AdminController extends Controller
{
    public function index()
    {
        $month = now()->startOfMonth();
        $previousMonth = $month->copy()->subMonth();
        $nextMonth = $month->copy()->addMonth();

        $orders = Order::query()->selectRaw(
            'COUNT(*) as total_orders,
            COALESCE(SUM(CASE WHEN payment_status = ? THEN total ELSE 0 END), 0) as total_sales,
            COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) as current_orders,
            COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) as previous_orders,
            COALESCE(SUM(CASE WHEN payment_status = ? AND created_at >= ? AND created_at < ? THEN total ELSE 0 END), 0) as current_sales,
            COALESCE(SUM(CASE WHEN payment_status = ? AND created_at >= ? AND created_at < ? THEN total ELSE 0 END), 0) as previous_sales',
            ['paid', $month, $nextMonth, $previousMonth, $month, 'paid', $month, $nextMonth, 'paid', $previousMonth, $month],
        )->firstOrFail();
        $customers = User::query()->where('utype', 'USR')->selectRaw(
            'COUNT(*) as total_customers,
            COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) as current_customers,
            COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) as previous_customers',
            [$month, $nextMonth, $previousMonth, $month],
        )->firstOrFail();
        $products = Product::query()->selectRaw(
            'COUNT(*) as total_products, COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) as current_products',
            [$month, $nextMonth],
        )->firstOrFail();

        return view('admin.index', [
            'totalSales' => $orders->total_sales,
            'totalOrders' => $orders->total_orders,
            'totalCustomers' => $customers->total_customers,
            'totalProducts' => $products->total_products,
            'newProducts' => $products->current_products,
            'salesTrend' => $this->monthlyChange((float) $orders->current_sales, (float) $orders->previous_sales),
            'ordersTrend' => $this->monthlyChange((float) $orders->current_orders, (float) $orders->previous_orders),
            'customersTrend' => $this->monthlyChange((float) $customers->current_customers, (float) $customers->previous_customers),
            'recentOrders' => Order::with([
                'user:id,name',
                'items' => fn($query) => $query->select('id', 'order_id', 'product_name')->orderBy('id'),
            ])
                ->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    private function monthlyChange(float $current, float $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;
    }

    public function brands()
    {
        $query = Brand::query();
        if ($search = request('search')) {
            $query->where('name', 'like', "%{$search}%");
        }
        if ($status = request('status')) {
            $query->where('status', $status == 'active' ? 1 : 0);
        }
        $brands = $query->orderBy('id', 'DESC')->paginate(10)->withQueryString();
        return view('admin.brands', compact('brands'));
    }

    public function brandAdd()
    {
        return view('admin.brand-add');
    }

    public function brandStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:brands,slug',
            'image' => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
            'status' => 'nullable|boolean',
        ]);

        $brand = new Brand();
        $brand->name = $request->name;
        $brand->slug = $request->slug ? Str::slug($request->slug) : Str::slug($request->name);
        $brand->status = $request->boolean('status');

        if ($request->hasFile('image')) {
            $imageName = time() . '_' . uniqid() . '.' . $request->image->extension();
            $this->generateThumbnailImage($request->image, $imageName, 'uploads/brands', 124, 124);
            $request->image->move(public_path('uploads/brands'), $imageName);
            $brand->image = $imageName;
        }

        $brand->save();

        return redirect()->route('admin.brands')->with('success', 'Brand added successfully.');
    }

    public function generateThumbnailImage(
        $image,
        $imageName,
        $folder,
        $width = 100,
        $height = 100
    ) {
        $thumbnailPath = public_path($folder . '/thumbnails');

        if (!file_exists($thumbnailPath)) {
            mkdir($thumbnailPath, 0755, true);
        }

        Image::decode($image)
            ->cover($width, $height)
            ->save($thumbnailPath . '/' . $imageName);
    }

    public function brandEdit($id)
    {
        $brand = Brand::findOrFail($id);
        return view('admin.brand-edit', compact('brand'));
    }

    public function brandUpdate(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:brands,slug,' . $id,
            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'status' => 'nullable|boolean',
        ]);

        $brand = Brand::findOrFail($id);
        $brand->name = $request->name;
        $brand->slug = $request->slug ? Str::slug($request->slug) : Str::slug($request->name);
        $brand->status = $request->boolean('status');

        if ($request->hasFile('image')) {
            // Delete old image and thumbnail if exists
            if ($brand->image) {
                @unlink(public_path('uploads/brands/' . $brand->image));
                @unlink(public_path('uploads/brands/thumbnails/' . $brand->image));
            }

            $imageName = time() . '_' . uniqid() . '.' . $request->image->extension();
            $this->generateThumbnailImage($request->image, $imageName, 'uploads/brands', 124, 124);
            $request->image->move(public_path('uploads/brands'), $imageName);
            $brand->image = $imageName;
        }

        $brand->save();

        return redirect()->route('admin.brands')->with('success', 'Brand updated successfully.');
    }

    public function brandDelete($id)
    {
        $brand = Brand::findOrFail($id);
        if ($brand->image) {
            @unlink(public_path('uploads/brands/' . $brand->image));
            @unlink(public_path('uploads/brands/thumbnails/' . $brand->image));
        }
        $brand->delete();
        return redirect()->route('admin.brands')->with('success', 'Brand deleted successfully.');
    }

    public function categories()
    {
        $query = Category::with('parent')->withCount('linkedProducts');
        if ($search = request('search')) {
            $query->where('name', 'like', "%{$search}%");
        }
        if ($status = request('status')) {
            $query->where('status', $status == 'active' ? 1 : 0);
        }
        $categories = $query->orderBy('id', 'DESC')->paginate(10)->withQueryString();
        return view('admin.categories', compact('categories'));
    }

    /** Pilihan induk: semua kategori kecuali dirinya sendiri dan turunannya. */
    private function parentOptions(?Category $current = null)
    {
        $all = Category::all()->keyBy('id');

        // Rantai dari kategori teratas sampai kategori ini
        $path = function (Category $category) use ($all) {
            $chain = [];
            while ($category && ! isset($chain[$category->id])) {
                $chain[$category->id] = $category->name;
                $category = $all->get($category->parent_id);
            }

            return array_reverse($chain, true);
        };

        return $all->map(fn(Category $category) => [$category, $path($category)])
            ->reject(fn(array $row) => $current && isset($row[1][$current->id]))
            ->map(function (array $row) {
                $option = clone $row[0];
                $option->name = implode(' > ', $row[1]);

                return $option;
            })
            ->sortBy('name')->values();
    }

    public function categoryAdd()
    {
        $parentCategories = $this->parentOptions();
        return view('admin.category-add', compact('parentCategories'));
    }

    public function categoryStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:categories,slug',
            'parent_id' => 'nullable|exists:categories,id',
            'image' => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
            'status' => 'nullable|boolean',
        ]);

        $category = new Category();
        $category->name = $request->name;
        $category->slug = $request->slug ? Str::slug($request->slug) : Str::slug($request->name);
        $category->parent_id = $request->parent_id;
        $category->status = $request->boolean('status');

        if ($request->hasFile('image')) {
            $imageName = time() . '_' . uniqid() . '.' . $request->image->extension();
            $this->generateThumbnailImage($request->image, $imageName, 'uploads/categories', 124, 124);
            $request->image->move(public_path('uploads/categories'), $imageName);
            $category->image = $imageName;
        }

        $category->save();

        return redirect()->route('admin.categories')->with('success', 'Category added successfully.');
    }

    public function categoryEdit($id)
    {
        $category = Category::findOrFail($id);
        $parentCategories = $this->parentOptions($category);
        return view('admin.category-edit', compact('category', 'parentCategories'));
    }

    public function categoryUpdate(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:categories,slug,' . $id,
            'parent_id' => ['nullable', \Illuminate\Validation\Rule::in($this->parentOptions(Category::findOrFail($id))->pluck('id'))],
            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'status' => 'nullable|boolean',
        ]);

        $category = Category::findOrFail($id);
        $category->name = $request->name;
        $category->slug = $request->slug ? Str::slug($request->slug) : Str::slug($request->name);
        $category->parent_id = $request->parent_id;
        $category->status = $request->boolean('status');

        if ($request->hasFile('image')) {
            if ($category->image) {
                @unlink(public_path('uploads/categories/' . $category->image));
                @unlink(public_path('uploads/categories/thumbnails/' . $category->image));
            }
            $imageName = time() . '_' . uniqid() . '.' . $request->image->extension();
            $this->generateThumbnailImage($request->image, $imageName, 'uploads/categories', 124, 124);
            $request->image->move(public_path('uploads/categories'), $imageName);
            $category->image = $imageName;
        }

        $category->save();

        return redirect()->route('admin.categories')->with('success', 'Category updated successfully.');
    }

    public function categoryDelete($id)
    {
        $category = Category::findOrFail($id);
        if ($category->image) {
            @unlink(public_path('uploads/categories/' . $category->image));
            @unlink(public_path('uploads/categories/thumbnails/' . $category->image));
        }
        $category->delete();
        return redirect()->route('admin.categories')->with('success', 'Category deleted successfully.');
    }

    public function order()
    {
        return view('admin.order');
    }

    public function review()
    {
        return view('admin.review');
    }
}
