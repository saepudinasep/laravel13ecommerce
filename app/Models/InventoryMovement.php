<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'product_id',
        'variant_id',
        'order_id',
        'user_id',
        'variant_name',
        'type',
        'quantity_change',
        'stock_after',
    ];

    public static function record(Product $product, ?ProductVariant $variant, int $change, int $after, string $type, ?Order $order = null): void
    {
        if ($change === 0) {
            return;
        }

        static::create([
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'variant_name' => $variant?->name ?: null,
            'order_id' => $order?->id,
            // 'user_id' => auth()->id(),
            'user_id' => Auth::id(),
            'type' => $type,
            'quantity_change' => $change,
            'stock_after' => $after,
        ]);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
