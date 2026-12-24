<?php

namespace App\Http\Controllers;

use App\Exports\ProductExport;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Services\ProductSync;
use Carbon\Carbon;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    public function products(Request $request)
    {
        $request->validate([
            'search'     => 'nullable|string|max:100',
            'category'   => 'nullable|integer',
            'brand'      => 'nullable|integer',
            'status'     => 'nullable|in:0,1',
            'sort_by'    => 'nullable|in:name,regular_price,quantity',
            'sort_order' => 'nullable|in:asc,desc',
        ]);

        $query = Product::with(['category', 'brand', 'variants']);

        // Search by product name or SKU
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('SKU', 'LIKE', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        // Filter by brand
        if ($request->filled('brand')) {
            $query->where('brand_id', $request->brand);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', (int) $request->status);
        }

        // Sorting (kolom dibatasi lewat whitelist)
        $sortBy    = $request->input('sort_by');
        $sortOrder = $request->input('sort_order') === 'asc' ? 'asc' : 'desc';

        if (in_array($sortBy, ['name', 'regular_price', 'quantity'], true)) {
            $query->orderBy($sortBy, $sortOrder)
                ->orderByDesc('id'); // urutan kedua supaya pagination stabil saat nilainya sama
        } else {
            $query->latest();
        }

        $products = $query->paginate(10)->withQueryString();

        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $brands = Brand::select('id', 'name')->orderBy('name')->get();

        return view('admin.products', compact('products', 'categories', 'brands'));
    }

    public function productAdd()
    {
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $brands = Brand::select('id', 'name')->orderBy('name')->get();
        return view('admin.product-add', compact('categories', 'brands'));
    }

    public function productStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products,slug',
            'short_description' => 'nullable|string|max:500',
            'description' => 'required|string',
            'information' => 'nullable|string',
            'regular_price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lt:regular_price',
            'SKU' => 'required|string|max:100|unique:products,SKU|unique:product_variants,sku',
            'stock_status' => 'required|in:instock,outofstock',
            'quantity' => 'required|integer|min:0',
            'weight' => 'required|integer|min:1|max:1000000',
            'featured' => 'boolean',
            'status' => 'boolean',
            'category_id' => 'nullable|exists:categories,id',
            'categories' => 'nullable|array',
            'categories.*' => 'integer|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Store product logic here
        $product = new Product();
        $product->name = $request->name;
        $product->slug = $request->slug ? Str::slug($request->slug) : Str::slug($request->name);
        $product->short_description = $request->short_description;
        $product->description = $request->description;
        $product->information = $request->information;
        $product->regular_price = $request->regular_price;
        $product->sale_price = $request->sale_price;
        $product->SKU = $request->SKU;
        $product->stock_status = $request->stock_status;
        $product->quantity = $request->quantity;
        $product->weight = $request->weight;
        $product->featured = $request->featured ?? 0;
        $product->status = $request->status ?? 0;
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;

        $current_timestamp = Carbon::now()->timestamp;

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = $current_timestamp . '.' . $image->extension();
            $this->resizeAndSaveImage($image, $imageName, 'uploads/products', 579, 604);
            $this->resizeAndSaveImage($image, $imageName, 'uploads/products/thumbnails', 270, 303);
            $product->image = $imageName;
        }


        $gallery_arr = array();
        $gallery_images = "";
        $counter = 1;

        if ($request->hasFile('images')) {
            $allowedExtensions = ['jpeg', 'png', 'jpg', 'webp'];
            $files = $request->file('images');
            foreach ($files as $file) {
                $gextension = $file->getClientOriginalExtension();
                $gcheck = in_array($gextension, $allowedExtensions);
                if ($gcheck) {
                    $gimageName = $current_timestamp . '-' . $counter . '.' . $file->extension();
                    $this->resizeAndSaveImage($file, $gimageName, 'uploads/products', 579, 604);
                    $this->resizeAndSaveImage($file, $gimageName, 'uploads/products/thumbnails', 270, 303);
                    array_push($gallery_arr, $gimageName);
                    $counter = $counter + 1;
                }
            }
            $gallery_images = implode(',', $gallery_arr);
        }
        $product->images = $gallery_images;
        $product->save();
        app(ProductSync::class)->sync($product, $request->input('categories', []));

        return redirect()->route('admin.products')->with('success', 'Product added successfully.');
    }

    public function resizeAndSaveImage($image, $imageName, $folder, $width = 270, $height = 303)
    {
        $imagePath = public_path($folder);
        if (!file_exists($imagePath)) {
            mkdir($imagePath, 0755, true);
        }
        Image::decode($image)->resize($width, $height)->save($imagePath . '/' . $imageName);
    }

    public function productEdit($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $brands = Brand::select('id', 'name')->orderBy('name')->get();
        return view('admin.product-edit', compact('product', 'categories', 'brands'));
    }

    public function productUpdate(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products,slug,' . $product->id,
            'short_description' => 'nullable|string|max:500',
            'description' => 'required|string',
            'information' => 'nullable|string',
            'regular_price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lt:regular_price',
            'SKU' => [
                'required',
                'string',
                'max:100',
                'unique:products,SKU,' . $product->id,
                Rule::unique('product_variants', 'sku')->where(fn($q) => $q->where('product_id', '!=', $product->id))
            ],
            'stock_status' => 'required|in:instock,outofstock',
            'quantity' => 'required|integer|min:0',
            'weight' => 'required|integer|min:1|max:1000000',
            'featured' => 'boolean',
            'status' => 'boolean',
            'category_id' => 'nullable|exists:categories,id',
            'categories' => 'nullable|array',
            'categories.*' => 'integer|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $product->name = $request->name;
        $product->slug = $request->slug ? Str::slug($request->slug) : Str::slug($request->name);
        $product->short_description = $request->short_description;
        $product->information = $request->information;
        $product->description = $request->description;
        $product->regular_price = $request->regular_price;
        $product->sale_price = $request->sale_price;
        $product->SKU = $request->SKU;
        $product->stock_status = $request->stock_status;
        $product->featured = $request->featured ?? 0;
        $product->status = $request->status ?? 0;
        $product->quantity = $request->quantity;
        $product->weight = $request->weight;
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;

        $current_timestamp = Carbon::now()->timestamp;

        if ($request->hasFile('image')) {
            if ($product->image && File::exists(public_path('uploads/products/' . $product->image))) {
                @unlink(public_path('uploads/products/' . $product->image));
            }
            if ($product->image && File::exists(public_path('uploads/products/thumbnails/' . $product->image))) {
                @unlink(public_path('uploads/products/thumbnails/' . $product->image));
            }
            $image = $request->file('image');
            $imageName = $current_timestamp . '.' . $image->extension();
            $this->resizeAndSaveImage($image, $imageName, 'uploads/products', 579, 604);
            $this->resizeAndSaveImage($image, $imageName, 'uploads/products/thumbnails', 270, 303);
            $product->image = $imageName;
        }

        $gallery_arr = $product->images ? explode(',', $product->images) : [];
        if ($request->has('deleted_gallery_images') && is_array($request->deleted_gallery_images)) {
            foreach ($request->deleted_gallery_images as $deletedImage) {
                if ($deletedImage && File::exists(public_path('uploads/products/' . $deletedImage))) {
                    @unlink(public_path('uploads/products/' . $deletedImage));
                }
                if ($deletedImage && File::exists(public_path('uploads/products/thumbnails/' . $deletedImage))) {
                    @unlink(public_path('uploads/products/thumbnails/' . $deletedImage));
                }

                if (($key = array_search($deletedImage, $gallery_arr)) !== false) {
                    unset($gallery_arr[$key]);
                }
            }
            $gallery_arr = array_values($gallery_arr);
        }

        if ($request->hasFile('images')) {
            $files = $request->file('images');
            $counter = 1;
            foreach ($files as $file) {
                $gextension = $file->getClientOriginalExtension();
                $gimageName = $current_timestamp . '_' . $counter . '.' . $gextension;
                $this->resizeAndSaveImage($file, $gimageName, 'uploads/products', 579, 604);
                $this->resizeAndSaveImage($file, $gimageName, 'uploads/products/thumbnails', 270, 303);
                array_push($gallery_arr, $gimageName);
                $counter++;
            }
        }

        $product->images = !empty($gallery_arr) ? implode(',', $gallery_arr) : null;
        $product->save();
        app(ProductSync::class)->sync($product, $request->input('categories', []));

        return redirect()->route('admin.products')->with('success', 'Product updated successfully.');
    }

    public function productDelete($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image && File::exists(public_path('uploads/products/' . $product->image))) {
            @unlink(public_path('uploads/products/' . $product->image));
        }
        if ($product->image && File::exists(public_path('uploads/products/thumbnails/' . $product->image))) {
            @unlink(public_path('uploads/products/thumbnails/' . $product->image));
        }

        if ($product->images) {
            $gallery_images = explode(',', $product->images);
            foreach ($gallery_images as $galleryImage) {
                if ($galleryImage && File::exists(public_path('uploads/products/' . $galleryImage))) {
                    @unlink(public_path('uploads/products/' . $galleryImage));
                }
                if ($galleryImage && File::exists(public_path('uploads/products/thumbnails/' . $galleryImage))) {
                    @unlink(public_path('uploads/products/thumbnails/' . $galleryImage));
                }
            }
        }

        $product->delete();

        return redirect()->route('admin.products')->with('success', 'Product deleted successfully.');
    }

    public function productBulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:products,id'],
        ]);

        $ids = $validated['ids'];

        $products = Product::whereIn('id', $ids)->get();

        DB::transaction(function () use ($products) {
            foreach ($products as $product) {

                // Delete main image
                if ($product->image) {
                    $imagePath = public_path('uploads/products/' . $product->image);
                    $thumbnailPath = public_path('uploads/products/thumbnails/' . $product->image);

                    if (File::exists($imagePath)) {
                        File::delete($imagePath);
                    }

                    if (File::exists($thumbnailPath)) {
                        File::delete($thumbnailPath);
                    }
                }

                // Delete gallery images
                if ($product->images) {
                    $galleryImages = explode(',', $product->images);

                    foreach ($galleryImages as $galleryImage) {
                        $galleryImage = trim($galleryImage);

                        if (!$galleryImage) {
                            continue;
                        }

                        $imagePath = public_path('uploads/products/' . $galleryImage);
                        $thumbnailPath = public_path('uploads/products/thumbnails/' . $galleryImage);

                        if (File::exists($imagePath)) {
                            File::delete($imagePath);
                        }

                        if (File::exists($thumbnailPath)) {
                            File::delete($thumbnailPath);
                        }
                    }
                }

                // Delete product
                $product->delete();
            }
        });

        return back()->with(
            'success',
            count($products) . ' selected products deleted successfully.'
        );
    }

    public function productExport()
    {
        return Excel::download(new ProductExport, 'products.xlsx');
    }
}
