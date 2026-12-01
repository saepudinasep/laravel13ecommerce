<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_submit_a_contact_message(): void
    {
        $this->get(route('contact.index'))->assertOk()
            ->assertSee(route('contact.store'))
            ->assertDontSee('info@surfsidemedia.in');

        $this->post(route('contact.store'), [
            'name' => 'Guest', 'email' => 'guest@example.test', 'subject' => 'Product question',
            'phone' => '0123456789', 'message' => 'Is this available?',
        ])->assertRedirect(route('contact.index'))->assertSessionHas('success', 'Your message has been received.');
        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Guest', 'email' => 'guest@example.test', 'subject' => 'Product question',
            'phone' => '0123456789', 'message' => 'Is this available?',
        ]);
    }

    public function test_message_validation_preserves_input_and_does_not_store_invalid_data(): void
    {
        $this->from(route('contact.index'))->post(route('contact.store'), [
            'name' => '', 'email' => 'invalid', 'subject' => str_repeat('a', 256),
            'phone' => str_repeat('1', 31), 'message' => '',
        ])->assertRedirect(route('contact.index'))->assertSessionHasErrors(['name', 'email', 'subject', 'phone', 'message']);
        $this->get(route('contact.index'))->assertOk()->assertSee('value="invalid"', false);
        $this->assertDatabaseCount('contact_messages', 0);

        $this->post(route('contact.store'), [
            'name' => 'Guest', 'email' => 'guest@example.test', 'message' => str_repeat('a', 5001),
        ])->assertSessionHasErrors('message');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_contact_form_prefills_the_logged_in_user_and_optional_fields_can_be_empty(): void
    {
        $user = User::factory()->create(['name' => 'Customer', 'email' => 'customer@example.test', 'mobile' => '0123456789']);
        $this->actingAs($user)->get(route('contact.index'))->assertOk()
            ->assertSee('value="Customer"', false)
            ->assertSee('value="customer@example.test"', false)
            ->assertSee('value="0123456789"', false);
        $this->post(route('contact.store'), [
            'name' => 'Customer', 'email' => 'customer@example.test', 'message' => 'Hello',
        ])->assertRedirect(route('contact.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contact_messages', ['email' => 'customer@example.test', 'subject' => null, 'phone' => null]);
    }

    public function test_only_admins_can_view_messages_and_contents_are_escaped(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Guest', 'email' => 'guest@example.test', 'message' => '<script>alert(1)</script>',
        ])->assertRedirect(route('contact.index'));
        $message = ContactMessage::firstOrFail();
        $this->get(route('admin.contact-messages.index'))->assertRedirect(route('login'));
        $this->get(route('admin.contact-messages.show', $message))->assertRedirect(route('login'));

        $customer = User::factory()->create(['mobile' => '0123456789', 'utype' => 'USR']);
        $admin = User::factory()->create(['mobile' => '0123456788', 'utype' => 'ADM']);
        $this->actingAs($customer)->get(route('admin.contact-messages.index'))->assertRedirect(route('login'));
        $this->get(route('admin.contact-messages.show', $message))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('admin.contact-messages.index'))->assertOk()->assertSee('guest@example.test');
        $this->get(route('admin.contact-messages.show', $message))->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_contact_submission_is_rate_limited(): void
    {
        $data = ['name' => 'Guest', 'email' => 'guest@example.test', 'message' => 'Hello'];
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('contact.store'), $data)->assertRedirect(route('contact.index'));
        }
        $this->post(route('contact.store'), $data)->assertStatus(429);
        $this->assertDatabaseCount('contact_messages', 5);
    }
}
