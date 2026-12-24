<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $mobile, string $type = 'USR', string $status = 'active'): User
    {
        return User::factory()->create([
            'mobile' => $mobile,
            'utype' => $type,
            'status' => $status,
        ]);
    }

    public function test_admin_can_list_search_and_filter_customers(): void
    {
        $admin = $this->user('0123456789', 'ADM');
        $customer = $this->user('081234567888', status: 'blocked');
        $other = $this->user('081234567887');

        $this->actingAs($admin)->get(route('admin.customers', [
            'search' => $customer->mobile,
            'status' => 'blocked',
        ]))->assertOk()
            ->assertSee($customer->email)
            ->assertDontSee($other->email)
            ->assertDontSee($admin->email);
    }

    public function test_admin_can_create_update_and_delete_customer(): void
    {
        $admin = $this->user('0123456789', 'ADM');
        $data = [
            'name' => 'Customer One',
            'email' => 'customer@example.com',
            'mobile' => '081234567888',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'active',
            'utype' => 'ADM',
        ];

        $this->actingAs($admin)->get(route('admin.customers.create'))->assertOk();
        $this->post(route('admin.customers.store'), $data)->assertRedirect(route('admin.customers'));
        $customer = User::where('email', $data['email'])->firstOrFail();
        $this->assertSame('USR', $customer->utype);
        $this->assertTrue(Hash::check('password123', $customer->password));

        $this->get(route('admin.customers.edit', $customer->id))->assertOk()->assertSee('Customer One');
        $this->put(route('admin.customers.update', $customer->id), [
            'name' => 'Customer Updated',
            'email' => 'updated@example.com',
            'mobile' => $data['mobile'],
            'password' => '',
            'password_confirmation' => '',
            'status' => 'blocked',
        ])->assertRedirect(route('admin.customers'));
        $customer->refresh();
        $this->assertSame('blocked', $customer->status);
        $this->assertSame('Customer Updated', $customer->name);
        $this->assertNull($customer->email_verified_at);
        $this->assertTrue(Hash::check('password123', $customer->password));

        $this->delete(route('admin.customers.destroy', $customer->id))->assertRedirect(route('admin.customers'));
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    }

    public function test_customer_validation_rejects_duplicate_contact_and_bad_status(): void
    {
        $admin = $this->user('0123456789', 'ADM');
        $customer = $this->user('081234567888');

        $this->actingAs($admin)->post(route('admin.customers.store'), [
            'name' => 'Duplicate',
            'email' => $customer->email,
            'mobile' => $customer->mobile,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'invalid',
        ])->assertSessionHasErrors(['email', 'mobile', 'status']);
    }

    public function test_non_admins_cannot_manage_customers_and_admin_accounts_are_excluded(): void
    {
        $admin = $this->user('0123456789', 'ADM');
        $customer = $this->user('081234567888');

        $this->actingAs($customer)->get(route('admin.customers'))->assertRedirect(route('login'));
        $this->actingAs($customer)->delete(route('admin.customers.destroy', $admin->id))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('admin.customers.edit', $admin->id))->assertNotFound();
        $this->delete(route('admin.customers.destroy', $admin->id))->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_blocked_customer_cannot_login_and_existing_session_is_logged_out(): void
    {
        $customer = $this->user('081234567888', status: 'blocked');

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($customer)->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_active_customer_can_login_and_new_registration_is_active(): void
    {
        $customer = $this->user('081234567888');

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($customer);
        $this->post(route('logout'));

        $this->post(route('register'), [
            'name' => 'New Customer',
            'email' => 'new@example.com',
            'mobile' => '081234567887',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'status' => 'active', 'utype' => 'USR']);
    }

    public function test_blocking_a_logged_in_customer_ends_their_session_on_the_next_request(): void
    {
        $customer = $this->user('081234567888');
        $this->post(route('login'), ['email' => $customer->email, 'password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($customer);

        User::whereKey($customer->id)->update(['status' => 'blocked']);
        Auth::forgetGuards();

        $this->get(route('dashboard'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
