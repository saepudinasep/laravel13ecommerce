<?php

namespace Tests\Feature;

use App\Facades\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $mobile = '1234567890', string $type = 'USR'): User
    {
        return User::factory()->create(['mobile' => $mobile, 'utype' => $type]);
    }

    private function product(int $quantity = 3): Product
    {
        $product = new Product;
        $product->name = 'Product';
        $product->slug = 'product';
        $product->description = 'Description';
        $product->regular_price = '10000.00';
        $product->SKU = 'SKU-1';
        $product->quantity = $quantity;
        $product->stock_status = 'instock';
        $product->status = true;
        $product->save();

        return $product;
    }

    private function createOrder(User $customer, Product $product, int $quantity = 2): Order
    {
        return app(OrderService::class)->create($customer, [['product_id' => $product->id, 'quantity' => $quantity]], [
            'shipping_name' => 'Recipient',
            'shipping_phone' => '1234567890',
            'shipping_address' => 'Address',
        ]);
    }

    private function checkoutAddress(): array
    {
        return [
            'name' => 'Recipient',
            'phone' => '1234567890',
            'postal_code' => '12345',
            'state' => 'Province',
            'city' => 'City',
            'address' => 'House 10',
            'locality' => 'Main Road',
            'landmark' => 'Near park',
        ];
    }

    public function test_checkout_reserves_stock_and_uses_server_price_and_tax(): void
    {
        $customer = $this->customer();
        $product = $this->product();
        $this->actingAs($customer);
        Cart::instance('cart')->add($product->id, $product->name, 2, 10000);
        $this->selectTestShipping();

        $this->get(route('checkout.create'))->assertOk()->assertSee('22.000');
        $this->post(route('checkout.store'), $this->checkoutAddress())->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(22000, (int) $order->total);
        $this->assertSame(1, (int) $product->fresh()->quantity);
        $this->assertSame(2, (int) $order->items->first()->quantity);
        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee('22.000')->assertSee('House 10')->assertSee('Main Road')
            ->assertSee('City, Province 12345')->assertSee('Unpaid')->assertSeeSquished('Prepare payment');
        $this->get(route('orders.index'))->assertRedirect(route('users.index', ['tab' => 'orders']));
        $this->get(route('users.index', ['tab' => 'orders']))->assertOk()->assertSee('#ORD-' . $order->id);
    }

    public function test_my_account_orders_are_private_paginated_and_open_in_orders_tab(): void
    {
        $customer = $this->customer();
        $other = $this->customer('1234567891');
        $product = $this->product(20);
        $orders = collect();
        for ($i = 0; $i < 13; $i++) {
            $orders->push($this->createOrder($customer, $product, 1));
        }
        $otherOrder = $this->createOrder($other, $product, 1);
        $this->get(route('users.index', ['tab' => 'orders']))->assertRedirect(route('login'));
        $this->actingAs($customer);
        $this->get(route('users.index', ['tab' => 'orders']))->assertOk()
            ->assertSee('id="orders" class="account-tab-content"', false)
            ->assertSee('#ORD-' . $orders->last()->id)
            ->assertDontSee('#ORD-' . $orders->first()->id . '</td>', false)
            ->assertDontSee('#ORD-' . $otherOrder->id . '</td>', false)
            ->assertSee('tab=orders&amp;page=2', false);
        $this->get(route('users.index', ['tab' => 'orders', 'page' => 2]))->assertOk()
            ->assertSee('id="orders" class="account-tab-content"', false)
            ->assertSee('#ORD-' . $orders->first()->id)
            ->assertDontSee('#ORD-' . $otherOrder->id . '</td>', false);
        $this->get(route('orders.index', ['page' => 2]))
            ->assertRedirect(route('users.index', ['page' => 2, 'tab' => 'orders']));
        $this->get(route('users.index', ['tab' => 'address']))->assertOk()
            ->assertSee('id="address" class="account-tab-content"', false);
    }

    public function test_empty_orders_tab_shows_an_empty_state(): void
    {
        $this->actingAs($this->customer())
            ->get(route('users.index', ['tab' => 'orders']))
            ->assertOk()->assertSee('No orders yet.');
    }

    public function test_changed_price_or_insufficient_stock_does_not_create_order(): void
    {
        $customer = $this->customer();
        $product = $this->product(1);
        $this->actingAs($customer);
        Cart::instance('cart')->add($product->id, $product->name, 2, 10000);
        $this->selectTestShipping();
        $data = $this->checkoutAddress();
        $this->post(route('checkout.store'), $data)->assertSessionHasErrors('items');
        $this->assertSame(0, Order::count());
        $this->assertSame(1, (int) $product->fresh()->quantity);

        Cart::instance('cart')->destroy();
        Cart::instance('cart')->add($product->id, $product->name, 1, 9000);
        $this->selectTestShipping();
        $this->post(route('checkout.store'), $data)->assertSessionHasErrors('items');
        $this->assertSame(0, Order::count());
    }

    public function test_fractional_rupiah_total_rounds_consistently(): void
    {
        $customer = $this->customer();
        $product = $this->product();
        $product->regular_price = '99.99';
        $product->save();
        $this->actingAs($customer);
        Cart::instance('cart')->add($product->id, $product->name, 1, 99.99);
        $this->selectTestShipping();

        $this->get(route('checkout.create'))->assertOk()->assertSee('10,01')->assertSee('110');
        $this->post(route('checkout.store'), $this->checkoutAddress())->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame('10.01', $order->tax);
        $this->assertSame(110, (int) $order->total);
    }

    public function test_admin_can_create_and_cancel_unpaid_order_but_not_delete_its_customer(): void
    {
        $admin = $this->customer('1234567891', 'ADM');
        $customer = $this->customer();
        $product = $this->product();
        $this->actingAs($admin)->get(route('admin.orders.create'))->assertOk();
        $this->post(route('admin.orders.store'), [
            'user_id' => $customer->id,
            'shipping_name' => 'Recipient',
            'shipping_phone' => '1234567890',
            'shipping_address' => 'Address',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame('outofstock', $product->fresh()->stock_status);
        $this->get(route('admin.orders'))->assertOk()->assertSee($customer->name);
        $this->get(route('admin.orders.show', $order))->assertOk();
        $this->delete(route('admin.customers.destroy', $customer->id))->assertSessionHasErrors('customer');
        $this->put(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(3, (int) $product->fresh()->quantity);
        $this->assertSame('instock', $product->fresh()->stock_status);
        $this->put(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertSame(3, (int) $product->fresh()->quantity);
    }

    public function test_midtrans_notification_is_verified_and_idempotent(): void
    {
        config(['services.midtrans.server_key' => 'test-key', 'services.midtrans.client_key' => 'test-client']);
        $customer = $this->customer();
        $product = $this->product();
        $order = $this->createOrder($customer, $product);
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'test-token']),
            'api.sandbox.midtrans.com/*' => Http::response([
                'order_id' => $order->reference,
                'gross_amount' => '22000.00',
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'currency' => 'IDR',
            ]),
        ]);
        $this->actingAs($customer)->post(route('orders.pay', $order))->assertRedirect(route('orders.show', $order));
        $this->assertSame('test-token', $order->fresh()->snap_token);
        $this->get(route('orders.show', $order))->assertOk()->assertSeeSquished('Pay with Midtrans Sandbox')->assertSee('test-token');
        $this->actingAs($this->customer('1234567891', 'ADM'))->put(route('admin.orders.update', $order), ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
        $payload = ['order_id' => $order->reference, 'gross_amount' => '22000.00', 'status_code' => '200'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'test-key');
        $this->postJson(route('midtrans.notification'), array_merge($payload, ['signature_key' => str_repeat('0', 128)]))->assertForbidden();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'settlement']);
        $this->assertSame(1, (int) $product->fresh()->quantity);
        $this->put(route('admin.orders.update', $order), ['status' => 'processing'])->assertSessionHasNoErrors();
        $this->assertSame('processing', $order->fresh()->status);
    }

    public function test_confirmed_expiry_restores_stock_once_and_private_orders_are_protected(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);
        $customer = $this->customer();
        $other = $this->customer('1234567891');
        $product = $this->product();
        $order = $this->createOrder($customer, $product);
        $this->actingAs($other)->get(route('orders.show', $order))->assertNotFound();
        $this->get(route('admin.orders'))->assertRedirect(route('login'));
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([
            'order_id' => $order->reference,
            'gross_amount' => '22000.00',
            'transaction_status' => 'expire',
            'currency' => 'IDR',
            'status_code' => '200',
        ])]);
        $payload = ['order_id' => $order->reference, 'gross_amount' => '22000.00', 'status_code' => '200'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'test-key');
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(3, (int) $product->fresh()->quantity);
        $this->actingAs($customer)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertAuthenticatedAs($customer);
    }

    public function test_uncertain_payment_request_cannot_be_cancelled_or_retried(): void
    {
        config(['services.midtrans.server_key' => 'test-key', 'services.midtrans.client_key' => 'test-client']);
        $customer = $this->customer();
        $admin = $this->customer('1234567891', 'ADM');
        $product = $this->product();
        $order = $this->createOrder($customer, $product);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([], 503)]);

        $this->actingAs($customer)->post(route('orders.pay', $order))->assertSessionHas('error');
        $this->assertNotNull($order->fresh()->payment_request_started_at);
        $this->post(route('orders.pay', $order))->assertSessionHas('error');
        Http::assertSentCount(1);
        $this->actingAs($admin)->put(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertSame(1, (int) $product->fresh()->quantity);
    }

    public function test_verified_mismatched_amount_does_not_mark_order_paid(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);
        $order = $this->createOrder($this->customer(), $this->product());
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([
            'order_id' => $order->reference,
            'gross_amount' => '100.00',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'currency' => 'IDR',
        ])]);
        $payload = ['order_id' => $order->reference, 'gross_amount' => '100.00', 'status_code' => '200'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'test-key');
        $this->postJson(route('midtrans.notification'), $payload)->assertUnprocessable();
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }
}
