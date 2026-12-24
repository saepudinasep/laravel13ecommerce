<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductVariantController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Product $product)
    {
        $product->variants()->create($this->validated($request, $product));

        return back()->with('success', 'Variant added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(ProductVariant $productVariant)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ProductVariant $productVariant)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product, ProductVariant $variant)
    {
        abort_unless($variant->product_id === $product->id, 404);

        // Varian default mengikuti form produk; di sini hanya ukuran dan warna
        $data = $variant->is_default
            ? $request->validateWithBag('variant', [
                'variant.size' => 'nullable|string|max:50',
                'variant.color' => 'nullable|string|max:50',
            ])['variant']
            : $this->validated($request, $product, $variant);

        $variant->update($data);

        return back()->with('success', 'Variant updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product, ProductVariant $variant)
    {
        abort_unless($variant->product_id === $product->id && ! $variant->is_default, 404);

        $variant->delete();

        return back()->with('success', 'Variant deleted successfully.');
    }

    private function validated(Request $request, Product $product, ?ProductVariant $variant = null): array
    {
        $data = $request->validateWithBag('variant', [
            'variant.sku' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_variants', 'sku')->ignore($variant?->id),
                Rule::unique('products', 'SKU'),
            ],
            'variant.size' => 'nullable|string|max:50|required_without:variant.color',
            'variant.color' => 'nullable|string|max:50',
            'variant.regular_price' => 'required|numeric|min:0',
            'variant.sale_price' => 'nullable|numeric|min:0|lt:variant.regular_price',
            'variant.quantity' => 'required|integer|min:0',
            'variant.weight' => 'required|integer|min:1|max:1000000',
        ])['variant'];

        $duplicate = $product->variants()
            ->where('size', $data['size'] ?? null)
            ->where('color', $data['color'] ?? null)
            ->when($variant, fn($query) => $query->whereKeyNot($variant->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['variant.size' => 'This size and color combination already exists.'])
                ->errorBag('variant');
        }

        return $data;
    }
}
