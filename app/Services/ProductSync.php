<?php

namespace App\Services;

use App\Models\Product;

class ProductSync
{
    /**
     * Create a new class instance.
     */
    /** Samakan varian default, galeri, dan kategori dengan data di tabel products. */
    public function sync(Product $product, array $extraCategoryIds = []): void
    {
        $product->variants()->updateOrCreate(['is_default' => true], [
            'sku' => $product->SKU,
            'regular_price' => $product->regular_price,
            'sale_price' => $product->sale_price ?: null,
            'quantity' => $product->quantity,
            'weight' => $product->weight,
        ]);

        $paths = array_values(array_filter(array_map('trim', explode(',', (string) $product->images))));
        $product->galleryImages()->whereNotIn('path', $paths)->delete();
        foreach ($paths as $order => $path) {
            $product->galleryImages()->updateOrCreate(['path' => $path], ['sort_order' => $order]);
        }

        $product->categories()->sync(array_unique(array_filter([$product->category_id, ...$extraCategoryIds])));
    }
}
