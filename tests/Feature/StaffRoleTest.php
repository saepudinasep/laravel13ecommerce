<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_has_limited_admin_access(): void
    {
        $this->actingAs(User::factory()->create(['utype' => 'STF']));

        foreach (['admin.products', 'admin.orders'] as $route) {
            $this->get(route($route))->assertOk();
        }

        foreach (['admin.coupons', 'admin.customers', 'admin.banners', 'admin.reports', 'admin.reports.export'] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        $this->put('/admin/setting/store', [])->assertForbidden();
        $this->get('/admin')->assertRedirect(route('admin.orders'));
    }
}
