<?php

namespace Tests\Feature;

use App\Facades\Cart;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $mobile, string $type = 'ADM'): User
    {
        return User::factory()->create(['mobile' => $mobile, 'utype' => $type, 'password' => 'password']);
    }

    public function test_settings_and_avatar_are_restricted_to_admins(): void
    {
        $this->get(route('admin.settings'))->assertRedirect(route('login'));
        $this->put(route('admin.settings.store'), [])->assertRedirect(route('login'));
        $this->put(route('admin.settings.profile'), [])->assertRedirect(route('login'));
        $this->get(route('admin.settings.avatar'))->assertRedirect(route('login'));

        $customer = $this->user('0123456789', 'USR');
        $this->actingAs($customer);
        $this->get(route('admin.settings'))->assertRedirect(route('login'));
        $this->put(route('admin.settings.store'), [])->assertRedirect(route('login'));
        $this->put(route('admin.settings.profile'), [])->assertRedirect(route('login'));
        $this->get(route('admin.settings.avatar'))->assertRedirect(route('login'));
    }

    public function test_admin_can_update_profile_and_replace_private_photo(): void
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::fake('local');
        $admin = $this->user('0123456789');
        $admin->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($admin);

        $this->put(route('admin.settings.profile'), [
            'name' => 'New Admin',
            'email' => 'new@example.test',
            'mobile' => '098765432100',
            'avatar' => UploadedFile::fake()->image('photo.png'),
        ])->assertRedirect(route('admin.settings', ['tab' => 'profile']))->assertSessionHasNoErrors();
        $admin->refresh();
        $this->assertSame('New Admin', $admin->name);
        $this->assertSame('098765432100', $admin->mobile);
        $this->assertNull($admin->email_verified_at);
        $firstPhoto = $admin->avatar_path;
        $disk->assertExists($firstPhoto);
        $this->get(route('admin.settings.avatar'))->assertOk();
        $this->get(route('admin.settings'))->assertOk()->assertSee('value="New Admin"', false)
            ->assertSee(route('admin.settings.avatar'));

        $this->put(route('admin.settings.profile'), [
            'name' => 'New Admin',
            'email' => 'new@example.test',
            'mobile' => '098765432100',
            'avatar' => UploadedFile::fake()->image('replacement.jpg'),
        ])->assertSessionHasNoErrors();
        $disk->assertMissing($firstPhoto);
        $disk->assertExists($admin->fresh()->avatar_path);
        $otherAdmin = $this->user('0123456788');
        $this->actingAs($otherAdmin)->get(route('admin.settings.avatar'))->assertNotFound();
    }

    public function test_profile_validation_and_password_updates(): void
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::fake('local');
        $admin = $this->user('0123456789');
        $other = $this->user('0123456788', 'USR');
        $this->actingAs($admin);
        $this->from(route('admin.settings'))->put(route('admin.settings.profile'), [
            'name' => '',
            'email' => $other->email,
            'mobile' => $other->mobile,
            'avatar' => UploadedFile::fake()->create('file.txt', 1, 'text/plain'),
        ])->assertSessionHasErrors(['name', 'email', 'mobile', 'avatar']);
        $this->assertNull($admin->fresh()->avatar_path);
        $this->from(route('admin.settings', ['tab' => 'security']))->put(route('password.update'), [
            'current_password' => 'wrong',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
        $this->from(route('admin.settings', ['tab' => 'security']))->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('admin.settings', ['tab' => 'security']))->assertSessionHas('status', 'password-updated');
        $this->assertTrue(Hash::check('new-password', $admin->fresh()->password));
    }

    public function test_store_settings_are_validated_persisted_and_visible_without_sending_email(): void
    {
        Mail::fake();
        $admin = $this->user('0123456789');
        $this->actingAs($admin);
        $this->put(route('admin.settings.store'), [
            'name' => '',
            'is_online' => 'invalid',
            'order_notification_email' => 'invalid',
        ])->assertSessionHasErrors(['name', 'is_online', 'order_notification_email']);
        $this->put(route('admin.settings.store'), [
            'name' => 'My Store',
            'is_online' => '1',
            'order_notification_email' => 'orders@example.test',
        ])->assertRedirect(route('admin.settings', ['tab' => 'store']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'name' => 'My Store', 'is_online' => 1, 'order_notification_email' => 'orders@example.test']);
        $this->get(route('contact.index'))->assertOk()->assertSee('<title>Contact - My Store</title>', false)->assertSee('My Store All rights reserved.');
        $this->get(route('admin.settings', ['tab' => 'store']))->assertSee('IDR (Rp)')->assertSeeSquished('order email notifications are not active.');
        Mail::assertNothingSent();
    }

    public function test_offline_store_blocks_new_orders_but_not_existing_orders_and_can_reopen(): void
    {
        config(['services.midtrans.server_key' => 'test-key', 'services.midtrans.client_key' => 'test-client']);
        Mail::fake();
        $admin = $this->user('0123456789');
        $customer = $this->user('0123456788', 'USR');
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
        $items = [['product_id' => $product->id, 'quantity' => 1]];
        $shipping = ['shipping_name' => 'Customer', 'shipping_phone' => '0123456788', 'shipping_address' => 'Address'];
        $order = app(OrderService::class)->create($customer, $items, $shipping);

        $this->actingAs($admin)->put(route('admin.settings.store'), [
            'name' => 'Store',
            'is_online' => '0',
        ])->assertSessionHasNoErrors();
        $this->from(route('admin.orders.create'))->post(route('admin.orders.store'), [
            'user_id' => $customer->id,
            'items' => $items,
            ...$shipping,
        ])->assertSessionHasErrors('store');
        $this->actingAs($customer);
        Cart::instance('cart')->add($product->id, $product->name, 1, 10000);
        $this->get(route('checkout.create'))->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->post(route('checkout.store'), [
            'name' => 'Customer',
            'phone' => '0123456788',
            'postal_code' => '12345',
            'state' => 'Province',
            'city' => 'City',
            'address' => 'Address',
            'locality' => 'Locality',
        ])->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertCount(1, Cart::instance('cart')->content());
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(2, (int) $product->fresh()->quantity);
        $this->get(route('orders.show', $order))->assertOk();
        $this->get(route('contact.index'))->assertOk();
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'test-token']),
            'api.sandbox.midtrans.com/*' => Http::response([
                'order_id' => $order->reference,
                'gross_amount' => '11000.00',
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'currency' => 'IDR',
            ]),
        ]);
        $this->post(route('orders.pay', $order))->assertRedirect(route('orders.show', $order));
        $this->assertSame('test-token', $order->fresh()->snap_token);
        $payload = ['order_id' => $order->reference, 'gross_amount' => '11000.00', 'status_code' => '200'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'test-key');
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);

        $this->actingAs($admin)->put(route('admin.settings.store'), [
            'name' => 'Store',
            'is_online' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(StoreSetting::current()->is_online);
        app(OrderService::class)->create($customer, $items, $shipping);
        $this->assertDatabaseCount('orders', 2);
        Mail::assertNothingSent();
    }
}
