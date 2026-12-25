<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use App\Services\CartPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CouponLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_limits_count_only_orders_that_are_not_cancelled(): void
    {
        $coupon = new Coupon;
        $coupon->forceFill([
            'code' => 'HEMAT',
            'type' => 'fixed',
            'value' => 10,
            'cart_value' => 0,
            'expiry_date' => now()->addDay()->toDateString(),
            'usage_per_user' => 1,
        ])->save();
        $user = User::factory()->create();

        $order = new Order;
        $order->forceFill([
            'reference' => (string) Str::uuid(),
            'user_id' => $user->id,
            'coupon_code' => 'HEMAT',
            'shipping_name' => 'A',
            'shipping_phone' => '081234567890',
            'shipping_address' => 'B',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 90,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ])->save();

        try {
            app(CartPricing::class)->discount(10000, 'HEMAT', false, $user->id);
            $this->fail('Coupon limit was not enforced.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon', $exception->errors());
        }

        $order->forceFill(['status' => 'cancelled'])->save();
        $this->assertSame(1000, app(CartPricing::class)->discount(10000, 'HEMAT', false, $user->id));
    }

    public function test_percent_discount_is_capped(): void
    {
        (new Coupon)->forceFill([
            'code' => 'DISKON50',
            'type' => 'percent',
            'value' => 50,
            'cart_value' => 0,
            'expiry_date' => now()->addDay()->toDateString(),
            'max_discount' => 100,
        ])->save();

        $this->assertSame(10000, app(CartPricing::class)->discount(100000, 'DISKON50'));
        $this->assertSame(5000, app(CartPricing::class)->discount(10000, 'DISKON50'));
    }

    public function test_inactive_or_not_yet_started_coupon_is_rejected(): void
    {
        $coupon = new Coupon;
        $coupon->forceFill([
            'code' => 'NANTI',
            'type' => 'fixed',
            'value' => 10,
            'cart_value' => 0,
            'expiry_date' => now()->addWeek()->toDateString(),
        ]);

        foreach ([['is_active' => false, 'starts_at' => null], ['is_active' => true, 'starts_at' => now()->addDay()->toDateString()]] as $state) {
            $coupon->forceFill($state)->save();

            try {
                app(CartPricing::class)->discount(10000, 'NANTI');
                $this->fail('Coupon should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('coupon', $exception->errors());
            }
        }
    }
}
