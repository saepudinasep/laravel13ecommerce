<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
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

            $lines = [];
            foreach ($items as $item) {
                $id = (int) $item['product_id'];
                $variantId = (int) ($item['variant_id'] ?? 0);
                $key = sprintf('%020d:%020d', $id, $variantId);
                $lines[$key] ??= ['id' => $id, 'variant_id' => $variantId, 'quantity' => 0, 'expected' => []];
                $lines[$key]['quantity'] += (int) $item['quantity'];
                if (isset($item['expected_price'])) {
                    $lines[$key]['expected'][] = (int) round($item['expected_price'] * 100);
                }
            }
            ksort($lines); // urutan kunci yang konsisten mencegah deadlock
            if (! $lines) {
                throw ValidationException::withMessages(['items' => 'The order must contain at least one product.']);
            }

            $subtotalCents = 0;
            $snapshots = [];
            foreach ($lines as ['id' => $id, 'variant_id' => $variantId, 'quantity' => $quantity, 'expected' => $expected]) {
                $product = Product::whereKey($id)->lockForUpdate()->first();
                $variant = $product?->variants()
                    ->when($variantId, fn($query) => $query->whereKey($variantId), fn($query) => $query->where('is_default', true))
                    ->lockForUpdate()->first();
                // Varian default mengikuti data di tabel products
                $source = $variant && ! $variant->is_default ? $variant : $product;

                if (
                    ! $product || ! $product->status || $product->stock_status !== 'instock'
                    || ($variantId && (! $variant || ! $variant->is_active))
                    || $quantity < 1 || $quantity > 100000 || $source->quantity < $quantity
                ) {
                    throw ValidationException::withMessages(['items' => 'A product is unavailable or has insufficient stock.']);
                }

                $price = $source->sale_price && $source->sale_price < $source->regular_price
                    ? $source->sale_price : $source->regular_price;
                [$whole, $fraction] = array_pad(explode('.', (string) $price, 2), 2, '0');
                $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
                foreach ($expected as $expectedPrice) {
                    if ($expectedPrice !== $cents) {
                        throw ValidationException::withMessages(['items' => 'A product price has changed. Remove it from your cart and add it again before checkout.']);
                    }
                }
                if ($cents > intdiv(99999999999999 - $subtotalCents, $quantity)) {
                    throw ValidationException::withMessages(['items' => 'The order total is outside the supported range.']);
                }
                $subtotalCents += $cents * $quantity;
                $stockAfter = $this->adjustStock($product, $variant, -$quantity);
                $snapshots[] = [$product, $variant, $quantity, $price, $stockAfter];
            }

            if ($quote !== null) {
                $currentQuote = app(ShippingService::class)->selectedQuote(collect($items), true);
                if ($currentQuote !== $quote) {
                    throw ValidationException::withMessages(['shipping' => 'Shipping has changed. Please select it again.']);
                }
            }
            $pricing = app(CartPricing::class);
            $discount = $pricing->discount($subtotalCents, $couponCode, true, $user->id);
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
            $order->shipping_service = $quote ? 'JNE ' . $quote['rate']['service'] : null;
            $order->shipping_destination = $quote['location']['label'] ?? null;
            $order->save();

            foreach ($snapshots as [$product, $variant, $quantity, $price, $stockAfter]) {
                $item = new OrderItem;
                $item->product_id = $product->id;
                $item->variant_id = $variant?->id;
                $item->variant_name = $variant?->name ?: null;
                $item->product_name = $variant?->name ? "{$product->name} ({$variant->name})" : $product->name;
                $item->unit_price = $price;
                $item->quantity = $quantity;
                $order->items()->save($item);
                InventoryMovement::record($product, $variant, -$quantity, $stockAfter, 'order', $order);
            }

            return $order;
        }, attempts: 3);
    }

    public function cancelLocked(Order $order): void
    {
        if ($order->status === 'cancelled') {
            return;
        }

        foreach ($order->items()->orderBy('product_id')->orderBy('variant_id')->get() as $item) {
            if ($item->product_id === null) {
                continue;
            }
            $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
            if (! $product) {
                continue;
            }
            $variant = $product->variants()
                ->when($item->variant_id, fn($query) => $query->whereKey($item->variant_id), fn($query) => $query->where('is_default', true))
                ->lockForUpdate()->first();
            // Varian sudah dihapus: stoknya tidak dikembalikan ke produk default
            if (! $item->variant_id && $item->variant_name) {
                continue;
            }
            $stockAfter = $this->adjustStock($product, $variant, $item->quantity);
            InventoryMovement::record($product, $variant, $item->quantity, $stockAfter, 'cancel', $order);
        }
        $order->status = 'cancelled';
        $order->save();
    }

    private function adjustStock(Product $product, ?ProductVariant $variant, int $change): int
    {
        if ($variant && ! $variant->is_default) {
            $variant->quantity += $change;
            $variant->saveQuietly(); // dicatat manual oleh pemanggil
        } else {
            $product->quantity += $change;
            $variant?->forceFill(['quantity' => $product->quantity])->saveQuietly();
        }

        $remaining = $product->quantity + $product->variants()
            ->where('is_default', false)->where('is_active', true)->sum('quantity');
        if ($remaining <= 0) {
            $product->stock_status = 'outofstock';
        } elseif ($change > 0 && $product->stock_status === 'outofstock') {
            $product->stock_status = 'instock';
        }
        $product->saveQuietly();

        return $variant && ! $variant->is_default ? $variant->quantity : (int) $product->quantity;
    }
}
