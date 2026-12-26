<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $mobile, string $type, string $createdAt): User
    {
        return User::factory()->create([
            'mobile' => $mobile,
            'utype' => $type,
            'created_at' => $createdAt,
        ]);
    }

    private function order(User $customer, string $date, string $paymentStatus, int $total, string $status = 'pending'): Order
    {
        $order = new Order;
        $order->reference = (string) Str::uuid();
        $order->user_id = $customer->id;
        $order->shipping_name = 'Recipient';
        $order->shipping_phone = '0123456789';
        $order->shipping_address = 'Address';
        $order->subtotal = $total;
        $order->tax = 0;
        $order->total = $total;
        $order->payment_status = $paymentStatus;
        $order->status = $status;
        $order->created_at = $date;
        $order->save();
        $this->addItem($order, 'Saved product');

        return $order;
    }

    private function addItem(Order $order, string $name): void
    {
        $item = new OrderItem;
        $item->product_name = $name;
        $item->unit_price = 1000;
        $item->quantity = 1;
        $order->items()->save($item);
    }

    private function product(string $name, string $date): void
    {
        $product = new Product;
        $product->name = $name;
        $product->slug = Str::slug($name);
        $product->SKU = Str::slug($name);
        $product->description = 'Description';
        $product->regular_price = 1000;
        $product->created_at = $date;
        $product->save();
    }

    public function test_dashboard_is_admin_only_and_handles_empty_data(): void
    {
        $this->get(route('admin.index'))->assertRedirect(route('login'));
        $customer = $this->user('0123456789', 'USR', '2026-12-01 00:00:00');
        $this->actingAs($customer)->get(route('admin.index'))->assertRedirect(route('login'));
        $customer->delete();
        $admin = $this->user('0123456788', 'ADM', '2026-12-01 00:00:00');
        $this->actingAs($admin)->get(route('admin.index'))->assertOk()
            ->assertViewHas('totalOrders', 0)
            ->assertViewHas('totalCustomers', 0)
            ->assertSee('Rp 0')->assertSee('No orders found.')
            ->assertSee('No previous month data')->assertSee(route('admin.index'));
    }

    public function test_dashboard_uses_paid_sales_monthly_creation_dates_and_recent_order_snapshots(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        $admin = $this->user('0123456789', 'ADM', '2026-11-01 00:00:00');
        $oldCustomer = $this->user('0123456788', 'USR', '2026-11-01 00:00:00');
        $blockedCustomer = $this->user('0123456787', 'USR', '2026-11-30 23:59:59');
        $blockedCustomer->forceFill(['status' => 'blocked'])->save();
        $newCustomer = $this->user('0123456786', 'USR', '2026-12-01 00:00:00');
        $this->product('Old product', '2026-11-30 23:59:59');
        $this->product('New product', '2026-12-01 00:00:00');

        $oldest = $this->order($oldCustomer, '2026-11-01 00:00:00', 'paid', 10000);
        $this->order($blockedCustomer, '2026-11-29 12:00:00', 'paid', 20000);
        $this->order($oldCustomer, '2026-11-30 23:59:59', 'unpaid', 5000);
        $this->order($newCustomer, '2026-12-01 00:00:00', 'paid', 60000, 'processing');
        $this->order($newCustomer, '2026-12-05 12:00:00', 'unpaid', 99999);
        $newest = $this->order($newCustomer, '2026-12-10 12:00:00', 'partial_refund', 100000, 'delivered');
        $this->addItem($newest, 'Another product');

        $response = $this->actingAs($admin)->get(route('admin.index'))->assertOk()
            ->assertViewHas('totalSales', fn($value) => (int) $value === 90000)
            ->assertViewHas('totalOrders', 6)
            ->assertViewHas('totalCustomers', 3)
            ->assertViewHas('totalProducts', 2)
            ->assertViewHas('newProducts', 1)
            ->assertViewHas('salesTrend', 100.0)
            ->assertViewHas('ordersTrend', 0.0)
            ->assertViewHas('customersTrend', -50.0)
            ->assertSee('Rp 90.000')->assertSeeSquished('+100.0% vs last month')->assertSeeSquished('-50.0% vs last month')
            ->assertSeeSquished('1 New this month')->assertSee('Saved product')->assertSee('+1 more')
            ->assertSee('Delivered')->assertSee('Processing')
            ->assertSee(route('admin.orders.show', $newest))->assertSee(route('admin.orders'));
        $this->assertCount(5, $response->viewData('recentOrders'));
        $this->assertNotContains($oldest->id, $response->viewData('recentOrders')->pluck('id'));
        $this->assertSame($newest->id, $response->viewData('recentOrders')->first()->id);
    }

    public function test_new_activity_without_previous_month_data_does_not_show_a_fabricated_percentage(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        $admin = $this->user('0123456789', 'ADM', '2026-12-01 00:00:00');
        $customer = $this->user('0123456788', 'USR', '2026-12-01 00:00:00');
        $this->order($customer, '2026-12-01 00:00:00', 'paid', 10000);

        $this->actingAs($admin)->get(route('admin.index'))->assertOk()
            ->assertViewHas('salesTrend', fn($value) => $value === null)
            ->assertViewHas('ordersTrend', fn($value) => $value === null)
            ->assertViewHas('customersTrend', fn($value) => $value === null)
            ->assertSee('No previous month data')
            ->assertDontSee('% vs last month')
            ->assertDontSee('href="dashboard.php"', false);
    }
}
