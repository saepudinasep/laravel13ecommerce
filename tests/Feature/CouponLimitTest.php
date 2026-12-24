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
            'code' => 'HEMAT', 'type' => 'fixed', 'value' => 10, 'cart_value' => 0,
            'expiry_date' => now()->addDay()->toDateString(), 'usage_per_user' => 1,
        ])->save();
        $user = User::factory()->create();

        $order = new Order;
        $order->forceFill([
            'reference' => (string) Str::uuid(), 'user_id' => $user->id, 'coupon_code' => 'HEMAT',
            'shipping_name' => 'A', 'shipping_phone' => '081234567890', 'shipping_address' => 'B',
            'subtotal' => 100, 'tax' => 0, 'total' => 90, 'status' => 'pending', 'payment_status' => 'unpaid',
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
}
