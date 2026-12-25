<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CartPricing
{
    public function discount(int $subtotalCents, ?string $code, bool $lock = false, ?int $userId = null): int
    {
        if ($code === null) {
            return 0;
        }

        $query = Coupon::where('code', $code);
        $coupon = ($lock ? $query->lockForUpdate() : $query)->first();
        if (
            ! $coupon || $coupon->expiry_date < now()->toDateString()
            || ($coupon->is_active !== null && ! $coupon->is_active)
            || ($coupon->starts_at && substr((string) $coupon->starts_at, 0, 10) > now()->toDateString())
            || $subtotalCents < (int) round((float) $coupon->cart_value * 100)
            || (float) $coupon->value < 0
            || ($coupon->type === 'percent' && (float) $coupon->value > 100)
            || ! in_array($coupon->type, ['fixed', 'percent'], true)
        ) {
            throw ValidationException::withMessages(['coupon' => 'This coupon is invalid, expired, or the minimum subtotal is not met.']);
        }

        $this->ensureUnderLimit($coupon, $lock, $userId ?? Auth::id());

        $value = (int) round((float) $coupon->value * 100);
        $discount = $coupon->type === 'fixed' ? $value : intdiv($subtotalCents * $value + 5000, 10000);

        // Batas potongan hanya berlaku untuk kupon persen
        if ($coupon->type === 'percent' && $coupon->max_discount !== null) {
            $discount = min($discount, (int) round((float) $coupon->max_discount * 100));
        }

        return min($subtotalCents, $discount);
    }

    /** Pesanan yang dibatalkan tidak dihitung, jadi kuotanya otomatis kembali. */
    private function ensureUnderLimit(Coupon $coupon, bool $lock, ?int $userId): void
    {
        $used = function (?int $user = null) use ($coupon, $lock) {
            $query = Order::where('coupon_code', $coupon->code)
                ->where('status', '!=', 'cancelled')
                ->when($user, fn($query) => $query->where('user_id', $user));

            return $lock ? $query->lockForUpdate()->pluck('id')->count() : $query->count();
        };

        if ($coupon->usage_limit !== null && $used() >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['coupon' => 'This coupon has reached its usage limit.']);
        }

        if ($userId && $coupon->usage_per_user !== null && $used($userId) >= $coupon->usage_per_user) {
            throw ValidationException::withMessages(['coupon' => 'You have already used this coupon.']);
        }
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
