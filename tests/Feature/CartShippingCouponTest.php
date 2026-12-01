<?php

namespace Tests\Feature;

use App\Facades\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CartShippingCouponTest extends TestCase
{
    use RefreshDatabase;

    private function setupCart(): Product
    {
        config(['services.rajaongkir.key' => 'fake-key', 'services.rajaongkir.origin' => '12']);
        $user = User::factory()->create(['mobile' => '1234567890', 'utype' => 'USR']);
        $this->actingAs($user);
        $product = new Product;
        $product->name = 'Product';
        $product->slug = 'product';
        $product->description = 'Description';
        $product->regular_price = '10000.00';
        $product->SKU = 'SKU-1';
        $product->quantity = 10;
        $product->stock_status = 'instock';
        $product->status = true;
        $product->weight = 500;
        $product->save();
        Cart::instance('cart')->add($product->id, $product->name, 2, 10000);

        return $product;
    }

    private function coupon(string $type, string $value, string $minimum = '0', ?string $expiry = null): Coupon
    {
        $coupon = new Coupon;
        $coupon->code = 'PROMO';
        $coupon->type = $type;
        $coupon->value = $value;
        $coupon->cart_value = $minimum;
        $coupon->expiry_date = $expiry ?? now()->addDay()->toDateString();
        $coupon->save();

        return $coupon;
    }

    private function selectRate(): void
    {
        Http::fake([
            '*destination/province' => Http::response(['meta' => ['status' => 'success'], 'data' => [['id' => 1, 'name' => 'Province']]]),
            '*destination/city/1' => Http::response(['meta' => ['status' => 'success'], 'data' => [['id' => 2, 'name' => 'City']]]),
            '*destination/district/2' => Http::response(['meta' => ['status' => 'success'], 'data' => [['id' => 3, 'name' => 'District']]]),
            '*destination/sub-district/3' => Http::response(['meta' => ['status' => 'success'], 'data' => [['id' => 42, 'name' => 'Village', 'zip_code' => '12345']]]),
            '*calculate/domestic-cost' => Http::response(['meta' => ['status' => 'success'], 'data' => [[
                'code' => 'jne', 'service' => 'REG', 'cost' => 9000, 'etd' => '2-3 days',
            ]]]),
        ]);
        $this->getJson(route('cart.shipping.locations', 'province'))->assertOk()->assertJsonPath('data.0.name', 'Province');
        $this->getJson(route('cart.shipping.locations', ['level' => 'city', 'parent' => 1]))->assertOk()->assertJsonPath('data.0.name', 'City');
        $this->getJson(route('cart.shipping.locations', ['level' => 'district', 'parent' => 2]))->assertOk()->assertJsonPath('data.0.name', 'District');
        $this->getJson(route('cart.shipping.locations', ['level' => 'subdistrict', 'parent' => 3]))->assertOk()->assertJsonPath('data.0.zip_code', '12345');
        $this->post(route('cart.shipping.calculate'), ['province' => 1, 'city' => 2, 'district' => 3, 'subdistrict' => 42])->assertSessionHasNoErrors();
        $this->post(route('cart.shipping.select'), ['rate' => 0])->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'domestic-cost')
            && (int) $request['origin'] === 12 && (int) $request['destination'] === 42
            && (int) $request['weight'] === 1000 && $request['courier'] === 'jne');
    }

    private function address(): array
    {
        return [
            'name' => 'Recipient', 'phone' => '1234567890', 'postal_code' => '12345',
            'state' => 'Province', 'city' => 'City', 'address' => 'House 10', 'locality' => 'Main Road',
        ];
    }

    public function test_shipping_and_coupon_are_applied_to_order_and_payment(): void
    {
        $this->setupCart();
        $this->coupon('percent', '10');
        $this->selectRate();
        $this->post(route('cart.coupon.apply'), ['code' => 'PROMO'])->assertSessionHasNoErrors();
        $this->get(route('cart.index'))->assertOk()->assertSee('28.800')->assertSee('2.000,00');
        $this->get(route('checkout.create'))->assertOk()->assertSee('28.800');
        $this->post(route('checkout.store'), $this->address())->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertSame('2000.00', (string) $order->discount);
        $this->assertSame('1800.00', (string) $order->tax);
        $this->assertSame(9000, (int) $order->shipping_cost);
        $this->assertSame(28800, (int) $order->total);
        $this->assertSame('JNE REG', $order->shipping_service);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('28.800')->assertSee('District, Village');

        config(['services.midtrans.server_key' => 'fake-key', 'services.midtrans.client_key' => 'fake-client']);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'fake-token'])]);
        $this->post(route('orders.pay', $order))->assertRedirect();
        Http::assertSent(fn (Request $request) => (int) $request['transaction_details']['gross_amount'] === 28800);
    }

    public function test_coupon_expiry_minimum_and_fixed_discount_cap(): void
    {
        $this->setupCart();
        $coupon = $this->coupon('fixed', '30000', '20001');
        $this->post(route('cart.coupon.apply'), ['code' => 'PROMO'])->assertSessionHasErrors('coupon');
        $coupon->cart_value = 20000;
        $coupon->save();
        $this->post(route('cart.coupon.apply'), ['code' => 'PROMO'])->assertSessionHasNoErrors();
        $this->get(route('cart.index'))->assertOk()->assertSee('20.000,00');
        $coupon->expiry_date = now()->subDay()->toDateString();
        $coupon->save();
        $this->get(route('cart.index'))->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertNull(session('cart_coupon'));
    }

    public function test_invalid_percentage_coupon_is_rejected(): void
    {
        $this->setupCart();
        $this->coupon('percent', '100.01');
        $this->post(route('cart.coupon.apply'), ['code' => 'PROMO'])->assertSessionHasErrors('coupon');
        $this->assertNull(session('cart_coupon'));
    }

    public function test_shipping_cannot_be_used_after_weight_or_address_changes(): void
    {
        $product = $this->setupCart();
        $this->selectRate();
        $address = $this->address();
        $address['city'] = 'Other City';
        $this->post(route('checkout.store'), $address)->assertSessionHasErrors('shipping');
        $product->weight = 600;
        $product->save();
        $this->post(route('checkout.store'), $this->address())->assertSessionHasErrors('shipping');
        $this->assertSame(0, Order::count());
        $this->assertSame(10, (int) $product->fresh()->quantity);
    }

    public function test_changed_cart_and_expired_quote_must_be_recalculated(): void
    {
        $this->setupCart();
        $this->selectRate();
        $row = Cart::instance('cart')->content()->first()->rowId;
        $this->put(route('cart.update', $row), ['quantity' => 1])->assertSessionHasNoErrors();
        $this->post(route('checkout.store'), $this->address())->assertSessionHasErrors('shipping');
        $this->put(route('cart.update', $row), ['quantity' => 2])->assertSessionHasNoErrors();
        $this->post(route('checkout.store'), $this->address())->assertSessionHasErrors('shipping');
        $this->selectRate();
        $this->travel(31)->minutes();
        $this->post(route('checkout.store'), $this->address())->assertSessionHasErrors('shipping');
        $this->assertSame(0, Order::count());
    }

    public function test_coupon_is_revalidated_at_checkout_and_can_be_removed(): void
    {
        $this->setupCart();
        $coupon = $this->coupon('percent', '10');
        $this->selectRate();
        $this->post(route('cart.coupon.apply'), ['code' => 'PROMO'])->assertSessionHasNoErrors();
        $coupon->delete();
        $this->post(route('checkout.store'), $this->address())->assertSessionHasErrors('coupon');
        $this->assertSame(0, Order::count());
        $this->delete(route('cart.coupon.remove'))->assertSessionHasNoErrors();
        $this->post(route('checkout.store'), $this->address())->assertSessionHasNoErrors();
        $this->assertSame(31000, Order::firstOrFail()->total);
    }

    public function test_product_weight_is_required_and_saved_by_admin(): void
    {
        $admin = User::factory()->create(['mobile' => '1234567890', 'utype' => 'ADM']);
        $this->actingAs($admin);
        $data = [
            'name' => 'Widget', 'slug' => 'widget', 'description' => 'Description',
            'regular_price' => '10000', 'SKU' => 'WIDGET', 'quantity' => 3,
            'stock_status' => 'instock', 'status' => 1,
        ];
        $this->post(route('admin.product.store'), $data)->assertSessionHasErrors('weight');
        $this->post(route('admin.product.store'), $data + ['weight' => 0])->assertSessionHasErrors('weight');
        $this->post(route('admin.product.store'), $data + ['weight' => 750])->assertSessionHasNoErrors();
        $product = Product::where('SKU', 'WIDGET')->firstOrFail();
        $this->assertSame(750, (int) $product->weight);
        $this->put(route('admin.product.update', $product->id), $data + ['weight' => 1250])->assertSessionHasNoErrors();
        $this->assertSame(1250, (int) $product->fresh()->weight);
    }

    public function test_provider_failure_never_creates_a_free_quote(): void
    {
        $this->setupCart();
        Http::fake(['*' => Http::response([], 500)]);
        $this->getJson(route('cart.shipping.locations', 'province'))->assertStatus(502)->assertJsonPath('message', 'Unable to load shipping locations. Please try again.');
        $this->post(route('cart.shipping.calculate'), ['province' => 1, 'city' => 2, 'district' => 3, 'subdistrict' => 42])->assertSessionHas('error');
        $this->get(route('checkout.create'))->assertRedirect(route('cart.index'))->assertSessionHas('error');
    }

    public function test_inconsistent_hierarchy_is_rejected_before_fetching_rates(): void
    {
        $this->setupCart();
        Http::fake([
            '*destination/province' => Http::response(['meta' => ['status' => 'success'], 'data' => [['id' => 1, 'name' => 'Province']]]),
            '*destination/city/1' => Http::response(['meta' => ['status' => 'success'], 'data' => [['id' => 2, 'name' => 'City']]]),
        ]);
        $this->post(route('cart.shipping.calculate'), ['province' => 1, 'city' => 99, 'district' => 3, 'subdistrict' => 42])
            ->assertSessionHasErrors('shipping');
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'calculate/domestic-cost'));
        $this->assertSame(0, Order::count());
    }
}
