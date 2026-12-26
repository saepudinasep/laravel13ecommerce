<?php

namespace App\Http\Controllers;

use App\Facades\Cart;
use App\Http\Requests\AddressRequest;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\CartPricing;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\ShippingService;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use UnexpectedValueException;

class CheckoutController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('users.index', array_merge($request->only('page'), ['tab' => 'orders']));
    }

    public function create(Request $request, CartPricing $pricing, ShippingService $shipping): View|RedirectResponse
    {
        if ($request->user()->utype !== 'USR') {
            abort(403);
        }
        if (! StoreSetting::current()->is_online) {
            return redirect()->route('cart.index')->with('error', 'The store is currently offline and cannot accept new orders.');
        }
        $items = Cart::instance('cart')->content();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        try {
            $quote = $shipping->selectedQuote($items);
            $subtotalCents = (int) round(Cart::instance('cart')->subTotal() * 100);
            $discount = $pricing->discount($subtotalCents, session('cart_coupon'));
        } catch (ValidationException $exception) {
            return redirect()->route('cart.index')->with('error', $exception->getMessage());
        }
        $address = $request->user()->addresses()->where('type', 'shipping')->first();
        $totals = $pricing->totals($subtotalCents, $discount, (int) $quote['rate']['cost']);

        return view('order.checkout', compact('items', 'address', 'totals', 'quote'));
    }

    public function store(AddressRequest $request, OrderService $orders, ShippingService $shippingService): RedirectResponse
    {
        abort_unless($request->user()->utype === 'USR', 403);
        if (! StoreSetting::current()->is_online) {
            return redirect()->route('cart.index')->with('error', 'The store is currently offline and cannot accept new orders.');
        }
        $address = $request->validated();
        $quote = $shippingService->selectedQuote(Cart::instance('cart')->content());
        foreach (['state' => 'province_name', 'city' => 'city_name', 'postal_code' => 'zip_code'] as $field => $locationField) {
            if ($address[$field] !== (string) $quote['location'][$locationField]) {
                throw ValidationException::withMessages(['shipping' => 'The checkout address must match the selected shipping destination.']);
            }
        }
        $address['landmark'] ??= null;
        $request->validate(['save_address' => ['sometimes', 'boolean']]);
        $lines = [$address['address'], $address['locality'], $quote['location']['district_name'] . ', ' . $quote['location']['subdistrict_name'], $address['city'] . ', ' . $address['state'] . ' ' . $address['postal_code']];
        if (! empty($address['landmark'])) {
            $lines[] = $address['landmark'];
        }
        $shipping = [
            'shipping_name' => $address['name'],
            'shipping_phone' => $address['phone'],
            'shipping_address' => implode("\n", $lines),
        ];
        $items = Cart::instance('cart')->content()->map(fn($item) => [
            'product_id' => $item->id,
            'variant_id' => $item->options['variant_id'] ?? null,
            'quantity' => $item->qty,
            'expected_price' => $item->price,
        ])->values()->all();
        Validator::make(['items' => $items], [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.variant_id' => ['nullable', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.expected_price' => ['required', 'numeric', 'min:0'],
        ])->validate();

        $order = DB::transaction(function () use ($orders, $request, $items, $shipping, $address, $quote) {
            $order = $orders->create($request->user(), $items, $shipping, session('cart_coupon'), $quote);
            if ($request->boolean('save_address')) {
                $request->user()->addresses()->updateOrCreate(['type' => 'shipping'], $address);
            }

            return $order;
        }, attempts: 3);
        Cart::instance('cart')->destroy();
        session()->forget(['cart_coupon', 'cart_shipping_quote', 'shipping_locations', 'shipping_rates', 'shipping_rate_location', 'shipping_rate_cart', 'shipping_rate_origin', 'shipping_rate_expires']);

        return redirect()->route('orders.show', $order)->with('success', 'Order created. Continue to payment.');
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('order.order-placed-confirmation', ['order' => $order->load('items')]);
    }

    public function pay(Request $request, Order $order, MidtransService $midtrans): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        try {
            $midtrans->ensureConfigured();
            $shouldRequest = DB::transaction(function () use ($order) {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($order->status !== 'pending' || $order->payment_status !== 'unpaid') {
                    abort(409, 'This order cannot be paid.');
                }
                if ($order->created_at->lte(now()->subHours(config('shop.payment_expiry_hours')))) {
                    abort(409, 'The payment deadline for this order has passed.');
                }
                if ($order->snap_token) {
                    return false;
                }
                if ($order->payment_request_started_at) {
                    throw new DomainException('Payment request requires reconciliation.');
                }
                $order->payment_request_started_at = now();
                $order->save();

                return true;
            });
            if ($shouldRequest) {
                $token = $midtrans->createToken($order);
                DB::transaction(function () use ($order, $token) {
                    $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                    $order->snap_token = $token;
                    $order->save();
                });
            }
        } catch (ConnectionException | DomainException | RequestException | UnexpectedValueException $exception) {
            report($exception);

            return back()->with('error', 'Unable to start payment. Please contact the administrator before retrying.');
        }

        return redirect()->route('orders.show', $order);
    }

    public function received(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        DB::transaction(function () use ($order) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($fresh->status === 'shipped', 409, 'Order is not being shipped.');

            $fresh->status = 'delivered';
            $fresh->delivered_at = now();
            $fresh->save();
        });

        return back()->with('toast', 'Terima kasih, pesanan sudah diterima.');
    }
}
