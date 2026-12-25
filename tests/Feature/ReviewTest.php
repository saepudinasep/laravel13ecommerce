<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReviewImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_buyers_with_delivered_orders_can_review(): void
    {
        $product = new Product;
        $product->name = 'Ball';
        $product->slug = 'ball';
        $product->SKU = 'BALL-1';
        $product->description = 'Description';
        $product->regular_price = 1000;
        $product->save();

        $user = User::factory()->create();
        $this->actingAs($user)->post(route('reviews.store', $product->id), ['rating' => 5])->assertForbidden();

        $order = new Order;
        $order->reference = (string) Str::uuid();
        $order->user_id = $user->id;
        $order->shipping_name = 'Recipient';
        $order->shipping_phone = '081234567890';
        $order->shipping_address = 'Address';
        $order->subtotal = 1000;
        $order->tax = 0;
        $order->total = 1000;
        $order->status = 'delivered';
        $order->payment_status = 'paid';
        $order->save();

        $item = new OrderItem;
        $item->product_id = $product->id;
        $item->product_name = 'Ball';
        $item->unit_price = 1000;
        $item->quantity = 1;
        $order->items()->save($item);
        // $this->withoutExceptionHandling(); // tambahkan ini

        $this->post(route('reviews.store', $product->id), ['rating' => 5, 'comment' => 'Bagus'])->assertSessionHasNoErrors();
        $this->post(route('reviews.store', $product->id), ['rating' => 4])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseHas('reviews', ['user_id' => $user->id, 'rating' => 4]);

        $this->post(route('reviews.store', $product->id), [
            'rating' => 4,
            'images' => [UploadedFile::fake()->image('foto.jpg')],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('review_images', 1);
        File::delete(public_path('uploads/reviews/' . ReviewImage::value('path')));
    }
}
