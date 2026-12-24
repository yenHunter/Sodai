<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class DashboardTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    private const DASHBOARD_PERMISSIONS = [
        'dashboard.view', 'order.view', 'product.view', 'customer.view',
        'report.view', 'review.view', 'refund.view',
    ];

    // ─────────────────────────────────────────────
    // ACCESS CONTROL
    // ─────────────────────────────────────────────

    public function test_guest_is_redirected_to_admin_login_from_the_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login.view'));
    }

    public function test_dashboard_hides_widgets_without_the_matching_permission(): void
    {
        $admin = $this->createAdminWithPermissions(['dashboard.view']);

        $response = $this->actingAsAdmin($admin)->get(route('admin.dashboard'));

        $response->assertOk();

        foreach (['Revenue (30 days)', 'Orders', 'Customers', 'Low / out of stock', 'Revenue trend', 'Top products', 'Recent orders', 'Low stock'] as $label) {
            $response->assertDontSee($label);
        }
    }

    // ─────────────────────────────────────────────
    // REAL DATA
    // ─────────────────────────────────────────────

    public function test_dashboard_passes_real_order_review_refund_and_customer_stats(): void
    {
        $admin = $this->createAdminWithPermissions(self::DASHBOARD_PERMISSIONS);

        $product = Product::factory()->create(['name' => 'Star Kettle']);
        $customer = User::factory()->create(['name' => 'Rina Customer']);

        Order::factory()->withStatus('pending')->create([
            'user_id' => $customer->id,
            'total_amount' => 60,
        ]);
        $delivered = Order::factory()->withStatus('delivered')->create([
            'user_id' => $customer->id,
            'total_amount' => 140,
            'order_number' => 'ORD-900001',
        ]);
        $cancelled = Order::factory()->withStatus('cancelled')->create([
            'user_id' => $customer->id,
            'total_amount' => 30,
        ]);

        OrderItem::factory()->create([
            'order_id' => $delivered->id,
            'product_id' => $product->id,
            'product_name' => 'Star Kettle',
            'quantity' => 4,
            'unit_price' => 35,
            'total_price' => 140,
        ]);

        $otherProduct = Product::factory()->create(['name' => 'Second Mug']);

        // One review per product, customer and order (unique key on reviews).
        Review::factory()->create([
            'product_id' => $product->id,
            'order_id' => $delivered->id,
            'user_id' => $customer->id,
            'status' => 'pending',
        ]);
        Review::factory()->create([
            'product_id' => $product->id,
            'order_id' => $cancelled->id,
            'user_id' => $customer->id,
            'status' => 'pending',
        ]);
        Review::factory()->create([
            'product_id' => $otherProduct->id,
            'order_id' => $delivered->id,
            'user_id' => $customer->id,
            'status' => 'approved',
        ]);

        Refund::factory()->create(['order_id' => $cancelled->id, 'status' => 'pending']);
        Refund::factory()->create(['order_id' => $cancelled->id, 'status' => 'approved']);

        $response = $this->actingAsAdmin($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewIs('admin.main.index')
            ->assertViewHas('orderStats', fn (array $stats) => $stats['total'] === 3
                && $stats['pending'] === 1
                && $stats['completed'] === 1
                && $stats['cancelled'] === 1)
            ->assertViewHas('reviewStats', fn (array $stats) => $stats['pending'] === 2 && $stats['approved'] === 1)
            ->assertViewHas('refundStats', fn (array $stats) => $stats['pending'] === 1 && $stats['total'] === 2)
            ->assertViewHas('customerCount', 1)
            ->assertViewHas('summary', fn (array $summary) => $summary['revenue_30d'] === 140.0
                && $summary['orders_30d'] === 1
                && $summary['items_30d'] === 4
                && $summary['best_seller_name'] === 'Star Kettle')
            ->assertSee('ORD-900001')
            ->assertSee('Rina Customer')
            ->assertSee('Star Kettle')
            ->assertSee('dashboardRevenueChart')
            ->assertDontSee('124.7K');
    }

    public function test_dashboard_shows_only_the_six_newest_orders(): void
    {
        $admin = $this->createAdminWithPermissions(self::DASHBOARD_PERMISSIONS);

        foreach (range(1, 8) as $i) {
            Order::factory()->withStatus('pending')->create([
                'order_number' => "ORD-NEW-{$i}",
                'created_at' => now()->subMinutes($i),
            ]);
        }

        $recentOrders = $this->actingAsAdmin($admin)
            ->get(route('admin.dashboard'))
            ->viewData('recentOrders');

        $this->assertCount(6, $recentOrders);
        $this->assertSame('ORD-NEW-1', $recentOrders->first()->order_number);
        $this->assertSame('ORD-NEW-6', $recentOrders->last()->order_number);
    }

    public function test_dashboard_revenue_trend_covers_the_last_30_days(): void
    {
        $admin = $this->createAdminWithPermissions(self::DASHBOARD_PERMISSIONS);

        Order::factory()->withStatus('delivered')->create(['total_amount' => 80]);
        Order::factory()->withStatus('shipped')->create([
            'total_amount' => 20,
            'created_at' => now()->subDays(4),
        ]);
        // Pending orders do not count as sales.
        Order::factory()->withStatus('pending')->create(['total_amount' => 999]);
        // Outside the 30-day window.
        Order::factory()->withStatus('delivered')->create([
            'total_amount' => 500,
            'created_at' => now()->subDays(45),
        ]);

        $trend = $this->actingAsAdmin($admin)
            ->get(route('admin.dashboard'))
            ->viewData('revenueTrend');

        $this->assertSame(now()->subDays(29)->toDateString(), $trend['from']);
        $this->assertSame(now()->toDateString(), $trend['to']);
        $this->assertCount(30, $trend['labels']);
        $this->assertCount(30, $trend['revenue']);
        $this->assertSame(80.0, $trend['revenue'][29]);
        $this->assertSame(20.0, $trend['revenue'][25]);
        $this->assertSame(100.0, (float) array_sum($trend['revenue']));
    }

    public function test_dashboard_ranks_the_top_five_products_of_the_last_30_days(): void
    {
        $admin = $this->createAdminWithPermissions(self::DASHBOARD_PERMISSIONS);
        $order = Order::factory()->withStatus('delivered')->create();

        foreach (range(1, 7) as $i) {
            $product = Product::factory()->create(['name' => "Product {$i}"]);
            OrderItem::factory()->create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => "Product {$i}",
                'quantity' => $i,
                'unit_price' => 10,
                'total_price' => $i * 10,
            ]);
        }

        $topProducts = $this->actingAsAdmin($admin)
            ->get(route('admin.dashboard'))
            ->viewData('topProducts');

        $this->assertCount(5, $topProducts);
        $this->assertSame('Product 7', $topProducts[0]->product_name);
        $this->assertSame('Product 3', $topProducts[4]->product_name);
    }

    public function test_dashboard_previews_five_low_stock_variants_most_critical_first(): void
    {
        $admin = $this->createAdminWithPermissions(self::DASHBOARD_PERMISSIONS);

        foreach (range(0, 6) as $stock) {
            $product = Product::factory()->create(['name' => "Stock {$stock}"]);
            $product->defaultVariant->update(['stock_quantity' => $stock, 'low_stock_threshold' => 10]);
        }

        $response = $this->actingAsAdmin($admin)->get(route('admin.dashboard'));

        $lowStock = $response->viewData('lowStock');

        $this->assertCount(5, $lowStock);
        $this->assertSame([0, 1, 2, 3, 4], $lowStock->pluck('stock_quantity')->all());
        $this->assertTrue($lowStock->first()['is_out_of_stock']);
        $response->assertViewHas('summary', fn (array $summary) => $summary['low_stock_count'] === 7);
    }
}
