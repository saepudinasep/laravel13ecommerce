<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

class CartPricing
{
    public function discount(int $subtotalCents, ?string $code, bool $lock = false): int
    {
        if ($code === null) {
            return 0;
        }

        $query = Coupon::where('code', $code);
        $coupon = ($lock ? $query->lockForUpdate() : $query)->first();
        if (! $coupon || $coupon->expiry_date < now()->toDateString()
            || $subtotalCents < (int) round((float) $coupon->cart_value * 100)
            || (float) $coupon->value < 0
            || ($coupon->type === 'percent' && (float) $coupon->value > 100)
            || ! in_array($coupon->type, ['fixed', 'percent'], true)) {
            throw ValidationException::withMessages(['coupon' => 'This coupon is invalid, expired, or the minimum subtotal is not met.']);
        }

        $value = (int) round((float) $coupon->value * 100);
        $discount = $coupon->type === 'fixed' ? $value : intdiv($subtotalCents * $value + 5000, 10000);

        return min($subtotalCents, $discount);
    }

    public function totals(int $subtotalCents, int $discountCents, int $shipping): array
    {
        $discounted = $subtotalCents - $discountCents;
        $goodsTotal = intdiv($discounted * 11 + 500, 1000);

        return [
            'subtotal' => $subtotalCents / 100,
            'discount' => $discountCents / 100,
            'tax' => ($goodsTotal * 100 - $discounted) / 100,
            'shipping' => $shipping,
            'total' => $goodsTotal + $shipping,
        ];
    }
}
