<?php

namespace Tests\Feature;

use App\Facades\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_survives_logout_and_is_restored_on_login(): void
    {
        $product = new Product;
        $product->name = 'Ball';
        $product->slug = 'ball';
        $product->SKU = 'BALL-1';
        $product->description = 'Description';
        $product->regular_price = 1000;
        $product->quantity = 5;
        $product->save();

        $user = User::factory()->create();
        $this->actingAs($user);
        Cart::instance('cart')->add($product->id, $product->name, 2, 1000);

        $this->post('/logout');
        $this->assertSame(0, Cart::instance('cart')->count());

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertSame(2, Cart::instance('cart')->count());
    }
}
