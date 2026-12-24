<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected static function booted(): void
    {
        static::created(fn(Product $product) => InventoryMovement::record(
            $product,
            null,
            (int) $product->quantity,
            (int) $product->quantity,
            'initial'
        ));

        static::updated(function (Product $product) {
            if ($product->wasChanged('quantity')) {
                $change = (int) $product->quantity - (int) $product->getOriginal('quantity');
                InventoryMovement::record($product, null, $change, (int) $product->quantity, 'manual');
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /** Hanya pembeli yang pesanannya sudah diterima. */
    public function canBeReviewedBy(User $user): bool
    {
        return OrderItem::where('product_id', $this->id)
            ->whereHas('order', fn($query) => $query->where('user_id', $user->id)->where('status', 'delivered'))
            ->exists();
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** Varian yang bisa dipilih pembeli (aktif dan punya ukuran atau warna). */
    public function sellableVariants()
    {
        return $this->variants()->where('is_active', true)->orderBy('id')->get()
            ->filter(fn(ProductVariant $variant) => $variant->name !== '')
            ->values();
    }

    /** Stok produk (varian default) ditambah stok varian aktif lainnya. */
    public function getTotalStockAttribute(): int
    {
        return (int) $this->quantity + (int) $this->variants
            ->where('is_default', false)->where('is_active', true)->sum('quantity');
    }

    public function galleryImages()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function setSalePriceAttribute($value): void
    {
        $this->attributes['sale_price'] = (float) $value > 0 ? $value : null;
    }
}
