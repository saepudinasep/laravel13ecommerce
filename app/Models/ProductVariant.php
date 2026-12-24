<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'size',
        'color',
        'regular_price',
        'sale_price',
        'quantity',
        'weight',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'quantity' => 'integer',
            'weight' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Stok varian default sudah dicatat lewat model Product
        static::created(function (ProductVariant $variant) {
            if (! $variant->is_default) {
                InventoryMovement::record($variant->product, $variant, $variant->quantity, $variant->quantity, 'initial');
            }
        });

        static::updated(function (ProductVariant $variant) {
            if (! $variant->is_default && $variant->wasChanged('quantity')) {
                $change = $variant->quantity - (int) $variant->getOriginal('quantity');
                InventoryMovement::record($variant->product, $variant, $change, $variant->quantity, 'manual');
            }
        });

        static::deleting(function (ProductVariant $variant) {
            InventoryMovement::record($variant->product, $variant, -$variant->quantity, 0, 'removed');
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getNameAttribute(): string
    {
        return implode(' / ', array_filter([$this->size, $this->color]));
    }

    public function getPriceAttribute(): string
    {
        return (float) $this->sale_price > 0 ? $this->sale_price : $this->regular_price;
    }

    public function setSalePriceAttribute($value): void
    {
        $this->attributes['sale_price'] = (float) $value > 0 ? $value : null;
    }
}
