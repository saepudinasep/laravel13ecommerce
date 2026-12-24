<?php

namespace App\Http\Controllers;

use App\Facades\Cart;
use App\Models\Product;
use App\Services\CartPricing;
use App\Services\ShippingService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

class CartController extends Controller
{
    public function index(CartPricing $pricing, ShippingService $shipping)
    {
        $cart = Cart::instance('cart');
        $subtotal = (int) round($cart->subTotal() * 100);
        try {
            $discount = $pricing->discount($subtotal, session('cart_coupon'));
        } catch (ValidationException $exception) {
            session()->forget('cart_coupon');

            return redirect()->route('cart.index')->with('error', $exception->getMessage());
        }
        $quote = null;
        if (session()->has('cart_shipping_quote')) {
            try {
                $quote = $shipping->selectedQuote($cart->content());
            } catch (ValidationException $exception) {
                session()->forget('cart_shipping_quote');

                return redirect()->route('cart.index')->with('error', $exception->getMessage());
            }
        }
        $totals = $pricing->totals($subtotal, $discount, (int) ($quote['rate']['cost'] ?? 0));

        return view('cart.index', compact('totals', 'quote'));
    }

    public function applyCoupon(Request $request, CartPricing $pricing)
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:255']]);
        $code = trim($validated['code']);
        $pricing->discount((int) round(Cart::instance('cart')->subTotal() * 100), $code);
        session(['cart_coupon' => $code]);

        return redirect()->route('cart.index')->with('success', 'Coupon applied.');
    }

    public function removeCoupon()
    {
        session()->forget('cart_coupon');

        return redirect()->route('cart.index')->with('success', 'Coupon removed.');
    }

    public function shippingLocations(Request $request, string $level, ShippingService $shipping)
    {
        $validated = $request->validate([
            'parent' => [$level === 'province' ? 'nullable' : 'required', 'integer', 'min:1'],
        ]);
        try {
            $locations = $shipping->locations($level, isset($validated['parent']) ? (int) $validated['parent'] : null);
        } catch (ConnectionException | RequestException | UnexpectedValueException $exception) {
            report($exception);

            return response()->json(['message' => 'Unable to load shipping locations. Please try again.'], 502);
        }

        return response()->json(['data' => $locations]);
    }

    public function calculateShipping(Request $request, ShippingService $shipping)
    {
        $validated = $request->validate([
            'province' => ['required', 'integer', 'min:1'],
            'city' => ['required', 'integer', 'min:1'],
            'district' => ['required', 'integer', 'min:1'],
            'subdistrict' => ['required', 'integer', 'min:1'],
        ]);
        $cart = $shipping->cartSignature(Cart::instance('cart')->content());
        session()->forget(['shipping_rates', 'shipping_rate_location', 'cart_shipping_quote']);
        try {
            $location = $shipping->destination($validated);
            $rates = $shipping->rates((int) $location['id'], $cart['weight']);
        } catch (ConnectionException | RequestException | UnexpectedValueException $exception) {
            report($exception);

            return redirect()->route('cart.index')->with('error', 'Unable to calculate shipping. Please try again.');
        }
        session(['shipping_rates' => $rates, 'shipping_rate_location' => $location, 'shipping_rate_cart' => $cart, 'shipping_rate_origin' => (string) config('services.rajaongkir.origin'), 'shipping_rate_expires' => now()->addMinutes(30)->timestamp]);

        return redirect()->route('cart.index')->with($rates ? 'success' : 'error', $rates ? 'Select a JNE service.' : 'No JNE service is available for this destination.');
    }

    public function selectShipping(Request $request, ShippingService $shipping)
    {
        $validated = $request->validate(['rate' => ['required', 'integer', 'min:0']]);
        $rate = session('shipping_rates', [])[$validated['rate']] ?? null;
        $location = session('shipping_rate_location');
        $cart = session('shipping_rate_cart');
        if (
            ! $rate || ! $location || ! $cart || session('shipping_rate_expires', 0) < now()->timestamp
            || session('shipping_rate_origin') !== (string) config('services.rajaongkir.origin')
            || $cart['signature'] !== $shipping->cartSignature(Cart::instance('cart')->content())['signature']
        ) {
            throw ValidationException::withMessages(['shipping' => 'Please calculate shipping again.']);
        }
        session(['cart_shipping_quote' => [
            'location' => $location,
            'rate' => $rate,
            'signature' => $cart['signature'],
            'origin' => (string) config('services.rajaongkir.origin'),
            'expires' => session('shipping_rate_expires'),
        ]]);
        session()->forget(['shipping_rates', 'shipping_rate_location', 'shipping_rate_cart', 'shipping_rate_origin', 'shipping_rate_expires']);

        return redirect()->route('cart.index')->with('success', 'Shipping updated.');
    }

    public function add_to_cart(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'variant_id' => 'nullable|integer',
        ]);

        // Ambil produk dari database
        $product = Product::where('status', '1')
            ->findOrFail($validated['product_id']);

        $choices = $product->sellableVariants();
        $variant = null;
        if ($choices->isNotEmpty()) {
            $variant = $choices->firstWhere('id', (int) ($validated['variant_id'] ?? 0));
            if (! $variant) {
                return back()->with('error', 'Please choose a size or color.');
            }
        }

        // Varian default mengikuti data di tabel products
        $source = $variant && ! $variant->is_default ? $variant : $product;

        $price = ($source->sale_price && $source->sale_price < $source->regular_price)
            ? $source->sale_price
            : $source->regular_price;

        $options = $variant ? ['variant_id' => $variant->id] : [];
        $rowId = md5((string) $product->id . serialize($options));
        $inCart = (int) (Cart::instance('cart')->content()->get($rowId)->qty ?? 0);

        if ($product->stock_status !== 'instock' || $inCart + $validated['quantity'] > $source->quantity) {
            return back()->with('error', 'Not enough stock for this product.');
        }

        // Tambahkan produk ke keranjang
        Cart::instance('cart')
            ->add(
                $product->id,
                $variant ? "{$product->name} ({$variant->name})" : $product->name,
                (int) $validated['quantity'],
                (float) $price,
                $options
            )
            ->associate(Product::class);

        return back()->with('success', 'Product added to cart successfully.');
    }

    public function update_cart(Request $request, string $rowId)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $updated = Cart::instance('cart')->update(
            $rowId,
            (int) $validated['quantity']
        );

        if (!$updated) {
            return back()->with('error', 'Cart item not found.');
        }

        return back()->with('success', 'Cart updated successfully.');
    }

    public function remove_from_cart(string $rowId)
    {
        if (!Cart::instance('cart')->content()->has($rowId)) {
            return back()->with('error', 'Cart item not found.');
        }

        Cart::instance('cart')->remove($rowId);

        return back()->with('success', 'Product removed from cart.');
    }

    public function clear_cart()
    {
        Cart::instance('cart')->destroy();
        session()->forget(['cart_coupon', 'cart_shipping_quote', 'shipping_rates', 'shipping_rate_location', 'shipping_rate_cart', 'shipping_rate_origin', 'shipping_rate_expires', 'shipping_locations']);

        return back()->with('success', 'Cart cleared successfully.');
    }
}
