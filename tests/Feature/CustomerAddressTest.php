<?php

namespace Tests\Feature;

use App\Facades\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAddressTest extends TestCase
{
    use RefreshDatabase;

    private function address(string $name = 'Recipient'): array
    {
        return [
            'name' => $name, 'phone' => '1234567890', 'postal_code' => '12345',
            'state' => 'Province', 'city' => 'City', 'address' => 'House 10',
            'locality' => 'Main Road', 'landmark' => 'Near park',
        ];
    }

    private function product(): Product
    {
        $product = new Product;
        $product->name = 'Product';
        $product->slug = 'product';
        $product->description = 'Description';
        $product->regular_price = '10000.00';
        $product->SKU = 'SKU-1';
        $product->quantity = 3;
        $product->stock_status = 'instock';
        $product->status = true;
        $product->save();

        return $product;
    }

    public function test_billing_and_shipping_addresses_are_separate_and_private(): void
    {
        $customer = User::factory()->create(['mobile' => '1234567890', 'utype' => 'USR']);
        $other = User::factory()->create(['mobile' => '1234567891', 'utype' => 'USR']);
        $this->get(route('users.addresses.edit', 'shipping'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('users.addresses.edit', 'billing'))->assertOk();
        $this->put(route('users.addresses.update', 'billing'), array_merge($this->address(), ['city' => '']))
            ->assertSessionHasErrors('city');
        $this->assertSame(0, $customer->addresses()->count());
        $this->put(route('users.addresses.update', 'billing'), $this->address('Billing Person'))->assertRedirect();
        $this->put(route('users.addresses.update', 'shipping'), $this->address('Shipping Person'))->assertRedirect();
        $this->get(route('users.index', ['tab' => 'address']))->assertOk()
            ->assertSee('Billing Person')->assertSee('Shipping Person');
        $this->put(route('users.addresses.update', 'invalid'), $this->address())->assertNotFound();

        $this->actingAs($other)->get(route('users.addresses.edit', 'shipping'))->assertOk()
            ->assertDontSee('Shipping Person');
        $this->get(route('users.index', ['tab' => 'address']))->assertDontSee('Billing Person');
    }

    public function test_checkout_prefills_shipping_and_optionally_saves_without_changing_billing_or_old_orders(): void
    {
        $customer = User::factory()->create(['mobile' => '1234567890', 'utype' => 'USR']);
        $product = $this->product();
        $this->actingAs($customer)->put(route('users.addresses.update', 'billing'), $this->address('Billing Person'));
        $this->put(route('users.addresses.update', 'shipping'), $this->address('Saved Person'));
        Cart::instance('cart')->add($product->id, $product->name, 1, 10000);
        $this->selectTestShipping();
        $this->get(route('checkout.create'))->assertOk()->assertSee('Saved Person')->assertSee('Main Road');

        $temporary = $this->address('Temporary Person');
        $temporary['address'] = 'Temporary House';
        $this->post(route('checkout.store'), $temporary)->assertRedirect();
        $first = Order::firstOrFail();
        $this->assertSame('Saved Person', $customer->addresses()->where('type', 'shipping')->firstOrFail()->name);
        $this->get(route('orders.show', $first))->assertOk()->assertSee('Temporary House')->assertSee('Unpaid');

        Cart::instance('cart')->add($product->id, $product->name, 1, 10000);
        $this->selectTestShipping();
        $newAddress = $this->address('New Shipping Person');
        $newAddress['address'] = 'New House';
        $newAddress['save_address'] = '1';
        $this->post(route('checkout.store'), $newAddress)->assertRedirect();
        $this->assertSame('New Shipping Person', $customer->addresses()->where('type', 'shipping')->firstOrFail()->name);
        $this->assertSame('Billing Person', $customer->addresses()->where('type', 'billing')->firstOrFail()->name);
        $this->get(route('orders.show', $first))->assertSee('Temporary House')->assertDontSee('New House');
    }

    public function test_invalid_checkout_does_not_save_address_or_create_order(): void
    {
        $customer = User::factory()->create(['mobile' => '1234567890', 'utype' => 'USR']);
        $product = $this->product();
        $this->actingAs($customer);
        Cart::instance('cart')->add($product->id, $product->name, 10, 10000);
        $this->selectTestShipping();
        $this->post(route('checkout.store'), array_merge($this->address(), ['save_address' => '1']))
            ->assertSessionHasErrors('items');
        $this->assertSame(0, $customer->addresses()->count());
        $this->assertSame(0, Order::count());
        $this->assertSame(3, (int) $product->fresh()->quantity);
    }
}
