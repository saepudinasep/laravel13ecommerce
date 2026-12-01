<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_details_show_the_authenticated_users_profile(): void
    {
        $user = User::factory()->create(['name' => 'Account Owner', 'email' => 'owner@example.test', 'mobile' => '1234567890']);
        $other = User::factory()->create(['name' => 'Other Account', 'email' => 'other@example.test', 'mobile' => '1234567891']);

        $this->get(route('users.index', ['tab' => 'details']))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('users.index', ['tab' => 'details']))->assertOk()
            ->assertSee('id="details" class="account-tab-content"', false)
            ->assertSee('value="Account Owner"', false)
            ->assertSee('value="owner@example.test"', false)
            ->assertSee('value="1234567890"', false)
            ->assertDontSee($other->email)
            ->assertDontSee($user->password);
    }

    public function test_account_profile_update_preserves_validation_and_returns_to_details(): void
    {
        $user = User::factory()->create(['mobile' => '1234567890']);
        $other = User::factory()->create(['mobile' => '1234567891']);
        $details = route('users.index', ['tab' => 'details']);

        $this->actingAs($user)->from($details)->patch(route('profile.update'), [
            'name' => 'Updated Name', 'email' => $other->email, 'return_to' => 'account',
        ])->assertRedirect($details)->assertSessionHasErrors('email');
        $this->assertNotSame('Updated Name', $user->fresh()->name);

        $this->from($details)->patch(route('profile.update'), [
            'name' => 'Updated Name', 'email' => 'updated@example.test', 'return_to' => 'account',
        ])->assertRedirect($details)->assertSessionHasNoErrors()->assertSessionHas('status', 'profile-updated');
        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->assertSame('updated@example.test', $user->fresh()->email);
        $this->assertSame('1234567890', $user->fresh()->mobile);
        $this->assertNotSame('Updated Name', $other->fresh()->name);

        $this->from(route('profile.edit'))->patch(route('profile.update'), [
            'name' => 'Updated Name', 'email' => 'updated@example.test',
        ])->assertRedirect(route('profile.edit'));
    }

    public function test_account_password_update_checks_the_current_password(): void
    {
        $user = User::factory()->create(['mobile' => '1234567890']);
        $details = route('users.index', ['tab' => 'details']);
        $this->actingAs($user)->from($details)->put(route('password.update'), [
            'current_password' => 'wrong-password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect($details)->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->from($details)->put(route('password.update'), [
            'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect($details)->assertSessionHasNoErrors()->assertSessionHas('status', 'password-updated');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
