<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function create(User $user, array $items, array $shipping, ?string $couponCode = null, ?array $quote = null): Order
    {
        return DB::transaction(function () use ($user, $items, $shipping, $couponCode, $quote) {
            if (! StoreSetting::query()->whereKey(1)->lockForUpdate()->firstOrFail()->is_online) {
                throw ValidationException::withMessages(['store' => 'The store is currently offline and cannot accept new orders.']);
            }
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->utype !== 'USR' || $user->status !== 'active') {
                throw ValidationException::withMessages(['customer' => 'The customer must be an active customer.']);
            }

            $quantities = [];
            $expectedPrices = [];
            foreach ($items as $item) {
                $id = (int) $item['product_id'];
                $quantities[$id] = ($quantities[$id] ?? 0) + (int) $item['quantity'];
                if (isset($item['expected_price'])) {
                    $expectedPrices[$id][] = (int) round($item['expected_price'] * 100);
                }
            }
            ksort($quantities);
            if (! $quantities) {
                throw ValidationException::withMessages(['items' => 'The order must contain at least one product.']);
            }

            $subtotalCents = 0;
            $snapshots = [];
            foreach ($quantities as $id => $quantity) {
                $product = Product::whereKey($id)->lockForUpdate()->first();
                if (! $product || ! $product->status || $product->stock_status !== 'instock' || $quantity < 1 || $quantity > 100000 || $product->quantity < $quantity) {
                    throw ValidationException::withMessages(['items' => 'A product is unavailable or has insufficient stock.']);
                }

                $price = $product->sale_price && $product->sale_price < $product->regular_price
                    ? $product->sale_price : $product->regular_price;
                [$whole, $fraction] = array_pad(explode('.', (string) $price, 2), 2, '0');
                $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
                foreach ($expectedPrices[$id] ?? [] as $expectedPrice) {
                    if ($expectedPrice !== $cents) {
                        throw ValidationException::withMessages(['items' => 'A product price has changed. Remove it from your cart and add it again before checkout.']);
                    }
                }
                if ($cents > intdiv(99999999999999 - $subtotalCents, $quantity)) {
                    throw ValidationException::withMessages(['items' => 'The order total is outside the supported range.']);
                }
                $subtotalCents += $cents * $quantity;
                $snapshots[] = [$product, $quantity, $price];

                $product->quantity -= $quantity;
                if ($product->quantity === 0) {
                    $product->stock_status = 'outofstock';
                }
                $product->save();
            }

            if ($quote !== null) {
                $currentQuote = app(ShippingService::class)->selectedQuote(collect($items), true);
                if ($currentQuote !== $quote) {
                    throw ValidationException::withMessages(['shipping' => 'Shipping has changed. Please select it again.']);
                }
            }
            $pricing = app(CartPricing::class);
            $discount = $pricing->discount($subtotalCents, $couponCode, true);
            $totals = $pricing->totals($subtotalCents, $discount, (int) ($quote['rate']['cost'] ?? 0));
            $total = $totals['total'];
            if ($total < 1) {
                throw ValidationException::withMessages(['items' => 'The order total is outside the supported range.']);
            }

            $order = new Order;
            $order->reference = (string) Str::uuid();
            $order->user_id = $user->id;
            $order->shipping_name = $shipping['shipping_name'];
            $order->shipping_phone = $shipping['shipping_phone'];
            $order->shipping_address = $shipping['shipping_address'];
            $order->subtotal = number_format($subtotalCents / 100, 2, '.', '');
            $order->tax = number_format($totals['tax'], 2, '.', '');
            $order->total = $total;
            $order->coupon_code = $couponCode;
            $order->discount = number_format($totals['discount'], 2, '.', '');
            $order->shipping_cost = $totals['shipping'];
            $order->shipping_service = $quote ? 'JNE '.$quote['rate']['service'] : null;
            $order->shipping_destination = $quote['location']['label'] ?? null;
            $order->save();

            foreach ($snapshots as [$product, $quantity, $price]) {
                $item = new OrderItem;
                $item->product_id = $product->id;
                $item->product_name = $product->name;
                $item->unit_price = $price;
                $item->quantity = $quantity;
                $order->items()->save($item);
            }

            return $order;
        }, attempts: 3);
    }

    public function cancelLocked(Order $order): void
    {
        if ($order->status === 'cancelled') {
            return;
        }

        foreach ($order->items()->orderBy('product_id')->get() as $item) {
            if ($item->product_id === null) {
                continue;
            }
            $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
            if ($product) {
                $wasEmpty = $product->quantity === 0;
                $product->quantity += $item->quantity;
                if ($wasEmpty && $product->stock_status === 'outofstock') {
                    $product->stock_status = 'instock';
                }
                $product->save();
            }
        }
        $order->status = 'cancelled';
        $order->save();
    }
}
