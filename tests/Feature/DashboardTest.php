<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class DashboardTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    private const DASHBOARD_PERMISSIONS = [
        'dashboard.view', 'order.view', 'product.view', 'customer.view',
        'report.view', 'review.view', 'refund.view',
    ];

    /** Queries for a full dashboard: permission checks, each widget once, layout and design settings, one topbar notification query per source. */
    private const FULL_QUERY_BUDGET = 22;

    /** Queries for an admin who can open the dashboard but sees no widget: permission checks plus the design settings read for the admin logo. */
    private const EMPTY_QUERY_BUDGET = 5;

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

    public function test_topbar_notification_bell_replaces_customizer_and_lists_pending_work(): void
    {
        $admin = $this->createAdminWithPermissions(['dashboard.view', 'order.view', 'refund.view', 'review.view'], 'manager');
        $customer = User::factory()->create(['name' => 'Nadia Customer']);
        $order = Order::factory()->withStatus('pending')->create(['user_id' => $customer->id]);
        $refund = Refund::factory()->create(['order_id' => $order->id, 'status' => 'pending']);
        Review::factory()->create([
            'user_id' => $customer->id,
            'product_id' => Product::factory()->create(['name' => 'Tea Pot'])->id,
            'status' => 'pending',
        ]);

        $this->actingAsAdmin($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="notification-dropdown-people"', false)
            ->assertSee('New order #'.$order->order_number)
            ->assertSee('Refund #'.$refund->refund_number)
            ->assertSee('New review from Nadia Customer')
            ->assertSee('Waiting for moderation on Tea Pot')
            ->assertDontSee('btn-theme-setting', false)
            ->assertDontSee('theme-settings-offcanvas', false)
            ->assertDontSee('Admin Customizer');
    }

    public function test_topbar_notifications_are_role_specific(): void
    {
        $customer = User::factory()->create(['name' => 'Rina Reviewer']);
        $order = Order::factory()->withStatus('pending')->create();
        $refund = Refund::factory()->create(['order_id' => $order->id, 'status' => 'pending']);
        $review = Review::factory()->create([
            'user_id' => $customer->id,
            'product_id' => Product::factory()->create(['name' => 'Rice Cooker'])->id,
            'status' => 'pending',
        ]);

        $orderManager = $this->createAdminWithPermissions(['dashboard.view', 'order.view'], 'order-manager');
        $support = $this->createAdminWithPermissions(['dashboard.view', 'order.view', 'review.view'], 'support');

        $this->actingAsAdmin($orderManager)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New order #'.$order->order_number)
            ->assertDontSee('Refund #'.$refund->refund_number)
            ->assertDontSee('New review from Rina Reviewer');

        $this->actingAsAdmin($support)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New review from Rina Reviewer')
            ->assertSee('Waiting for moderation on Rice Cooker')
            ->assertDontSee('New order #'.$order->order_number)
            ->assertDontSee('Refund #'.$refund->refund_number);
    }

    public function test_topbar_notifications_follow_permissions_for_custom_roles(): void
    {
        $order = Order::factory()->withStatus('pending')->create();
        $refund = Refund::factory()->create(['order_id' => $order->id, 'status' => 'pending']);
        $review = Review::factory()->create(['status' => 'pending']);
        $customRoleAdmin = $this->createAdminWithPermissions(['dashboard.view', 'order.view'], 'custom-ops');

        $this->actingAsAdmin($customRoleAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New order #'.$order->order_number)
            ->assertDontSee('Refund #'.$refund->refund_number)
            ->assertDontSee('New review from');

        $customRoleAdmin = $this->createAdminWithPermissions(
            ['dashboard.view', 'order.view', 'refund.view', 'review.view'],
            'custom-ops'
        );

        $this->actingAsAdmin($customRoleAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New order #'.$order->order_number)
            ->assertSee('Refund #'.$refund->refund_number)
            ->assertSee('New review from');
    }

    public function test_topbar_shows_low_stock_only_for_roles_with_report_and_product_permissions(): void
    {
        $product = Product::factory()->create(['name' => 'Almost Gone Kettle']);
        $variant = $product->defaultVariant;
        $variant->update(['stock_quantity' => 2, 'low_stock_threshold' => 5]);

        $manager = $this->createAdminWithPermissions(
            ['dashboard.view', 'report.view', 'product.view'],
            'manager'
        );

        $this->actingAsAdmin($manager)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Low stock: Almost Gone Kettle')
            ->assertSee('2 left in stock');

        // Seeded content-editor is not on the low-stock role list even with both permissions.
        $editor = $this->createAdminWithPermissions(
            ['dashboard.view', 'report.view', 'product.view'],
            'content-editor'
        );

        $this->actingAsAdmin($editor)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Low stock: Almost Gone Kettle');

        // A custom role gets the source when it has both permissions.
        $custom = $this->createAdminWithPermissions(
            ['dashboard.view', 'report.view', 'product.view'],
            'inventory-ops'
        );

        $this->actingAsAdmin($custom)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Low stock: Almost Gone Kettle');

        // A custom role with only one of the two permissions gets nothing.
        $partial = $this->createAdminWithPermissions(
            ['dashboard.view', 'product.view'],
            'catalog-ops'
        );

        $this->actingAsAdmin($partial)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Low stock: Almost Gone Kettle');

        $this->actingAsAdmin($manager)
            ->post(route('admin.notifications.dismiss'), ['type' => 'low_stock', 'id' => $variant->id])
            ->assertRedirect();

        $this->actingAsAdmin($manager)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Low stock: Almost Gone Kettle');

        $this->actingAsAdmin($custom)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Low stock: Almost Gone Kettle');
    }

    public function test_topbar_shows_failed_jobs_only_for_admins_with_system_view(): void
    {
        $this->recordFailedJob('App\\Mail\\Customer\\PaymentConfirmationMail', 'emails');

        $superAdmin = $this->createSuperAdmin();
        $customRoleAdmin = $this->createAdminWithPermissions(['dashboard.view', 'system.view'], 'ops-role');
        $manager = $this->createAdminWithPermissions(['dashboard.view', 'system.view'], 'manager');
        $withoutPermission = $this->createAdminWithPermissions(['dashboard.view'], 'ops-role-readonly');

        $this->actingAsAdmin($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Failed job: PaymentConfirmationMail')
            ->assertSee('Queue: emails');

        // A custom role gets the source by its system.view permission.
        $this->actingAsAdmin($customRoleAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Failed job: PaymentConfirmationMail');

        // A seeded role not on the failed-job role list gets nothing, even with the permission.
        $this->actingAsAdmin($manager)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Failed job: PaymentConfirmationMail');

        $this->actingAsAdmin($withoutPermission)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Failed job: PaymentConfirmationMail');
    }

    public function test_topbar_failed_job_query_runs_once_per_source(): void
    {
        foreach (range(1, 7) as $i) {
            $this->recordFailedJob('App\\Jobs\\Job'.$i, 'default', now()->subMinutes($i));
        }

        $superAdmin = $this->createSuperAdmin();
        $queries = $this->countDashboardQueries($superAdmin);
        $failedJobQueries = $queries->filter(
            fn (array $query) => str_contains($query['query'], 'from "failed_jobs"')
        );

        $this->assertCount(1, $failedJobQueries, "Failed-job notifications must run one query:\n".$queries->pluck('query')->implode("\n"));
    }

    public function test_failed_job_dismissal_and_mark_all_as_read_apply_per_admin(): void
    {
        $firstId = $this->recordFailedJob('App\\Jobs\\FirstFailure', 'emails');
        $secondId = $this->recordFailedJob('App\\Jobs\\SecondFailure', 'default');
        $adminA = $this->createSuperAdmin();
        $adminB = $this->createSuperAdmin();

        $this->actingAsAdmin($adminA)
            ->post(route('admin.notifications.dismiss'), ['type' => 'failed_job', 'id' => $firstId])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_notification_dismissals', [
            'admin_id' => $adminA->id,
            'notification_type' => 'failed_job',
            'notification_id' => $firstId,
        ]);

        $this->actingAsAdmin($adminA)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Failed job: FirstFailure')
            ->assertSee('Failed job: SecondFailure');

        $this->actingAsAdmin($adminB)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Failed job: FirstFailure')
            ->assertSee('Failed job: SecondFailure');

        $this->actingAsAdmin($adminA)
            ->from(route('admin.dashboard'))
            ->post(route('admin.notifications.read-all'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('admin_notification_dismissals', [
            'admin_id' => $adminA->id,
            'notification_type' => 'failed_job',
            'notification_id' => $secondId,
        ]);

        $this->actingAsAdmin($adminA)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('No new notifications.');

        // A later failed job still shows for the same admin.
        $this->recordFailedJob('App\\Jobs\\LaterFailure', 'emails');

        $this->actingAsAdmin($adminA)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Failed job: LaterFailure')
            ->assertDontSee('Failed job: SecondFailure');
    }

    public function test_dismissed_notification_is_hidden_only_for_that_admin(): void
    {
        $order = Order::factory()->withStatus('pending')->create();
        $adminA = $this->createAdminWithPermissions(['dashboard.view', 'order.view'], 'order-manager');
        $adminB = $this->createAdminWithPermissions(['dashboard.view', 'order.view'], 'order-manager');

        $this->actingAsAdmin($adminA)
            ->post(route('admin.notifications.dismiss'), ['type' => 'order', 'id' => $order->id])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_notification_dismissals', [
            'admin_id' => $adminA->id,
            'notification_type' => 'order',
            'notification_id' => $order->id,
        ]);

        $this->actingAsAdmin($adminA)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('New order #'.$order->order_number)
            ->assertSee('No new notifications.');

        $this->actingAsAdmin($adminB)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New order #'.$order->order_number);
    }

    public function test_mark_all_as_read_hides_all_current_items_only_for_that_admin(): void
    {
        $permissions = ['dashboard.view', 'order.view', 'refund.view', 'review.view', 'report.view', 'product.view'];
        $adminA = $this->createAdminWithPermissions($permissions, 'manager');
        $adminB = $this->createAdminWithPermissions($permissions, 'manager');

        $customer = User::factory()->create(['name' => 'Mila Reader']);
        $order = Order::factory()->withStatus('pending')->create(['user_id' => $customer->id]);
        $refund = Refund::factory()->create(['order_id' => $order->id, 'status' => 'pending']);
        $review = Review::factory()->create([
            'user_id' => $customer->id,
            'product_id' => Product::factory()->create(['name' => 'Mark All Mug'])->id,
            'status' => 'pending',
        ]);
        $variant = Product::factory()->create(['name' => 'Mark All Kettle'])->defaultVariant;
        $variant->update(['stock_quantity' => 1, 'low_stock_threshold' => 5]);

        $this->actingAsAdmin($adminA)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Mark all as read')
            ->assertSee('New order #'.$order->order_number)
            ->assertSee('Refund #'.$refund->refund_number)
            ->assertSee('New review from Mila Reader')
            ->assertSee('Low stock: Mark All Kettle');

        $this->actingAsAdmin($adminA)
            ->post(route('admin.notifications.read-all'))
            ->assertRedirect();

        foreach (['order' => $order->id, 'refund' => $refund->id, 'review' => $review->id, 'low_stock' => $variant->id] as $type => $id) {
            $this->assertDatabaseHas('admin_notification_dismissals', [
                'admin_id' => $adminA->id,
                'notification_type' => $type,
                'notification_id' => $id,
            ]);
        }

        $this->actingAsAdmin($adminA)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('00 Notifications')
            ->assertSee('No new notifications.')
            ->assertDontSee('Mark all as read')
            ->assertDontSee('New order #'.$order->order_number)
            ->assertDontSee('Refund #'.$refund->refund_number)
            ->assertDontSee('New review from Mila Reader')
            ->assertDontSee('Low stock: Mark All Kettle');

        $this->actingAsAdmin($adminB)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New order #'.$order->order_number)
            ->assertSee('Refund #'.$refund->refund_number)
            ->assertSee('New review from Mila Reader')
            ->assertSee('Low stock: Mark All Kettle');

        // Items that arrive after the action still show for the same admin.
        $newOrder = Order::factory()->withStatus('pending')->create(['user_id' => $customer->id]);

        $this->actingAsAdmin($adminA)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New order #'.$newOrder->order_number)
            ->assertDontSee('New order #'.$order->order_number);
    }

    public function test_mark_all_as_read_only_dismisses_sources_the_admin_can_receive(): void
    {
        $admin = $this->createAdminWithPermissions(['dashboard.view', 'order.view'], 'order-manager');
        $order = Order::factory()->withStatus('pending')->create();
        $refund = Refund::factory()->create(['order_id' => $order->id, 'status' => 'pending']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.notifications.read-all'))
            ->assertRedirect();

        $this->assertDatabaseHas('admin_notification_dismissals', [
            'admin_id' => $admin->id,
            'notification_type' => 'order',
            'notification_id' => $order->id,
        ]);
        $this->assertDatabaseMissing('admin_notification_dismissals', [
            'admin_id' => $admin->id,
            'notification_type' => 'refund',
            'notification_id' => $refund->id,
        ]);
    }

    public function test_topbar_notifications_respect_admin_permissions(): void
    {
        $admin = $this->createAdminWithPermissions(['dashboard.view']);
        Order::factory()->withStatus('pending')->create();

        $this->actingAsAdmin($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('No new notifications.')
            ->assertDontSee('Waiting for confirmation');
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

    // ─────────────────────────────────────────────
    // QUERY BUDGET
    // ─────────────────────────────────────────────

    public function test_dashboard_runs_a_fixed_number_of_queries_with_all_widgets(): void
    {
        $this->seedDashboardRecords();
        $admin = $this->createAdminWithPermissions(self::DASHBOARD_PERMISSIONS, 'manager');

        $queries = $this->countDashboardQueries($admin);

        $this->assertSame(
            self::FULL_QUERY_BUDGET,
            $queries->count(),
            "Dashboard query budget changed:\n".$queries->pluck('query')->implode("\n")
        );
    }

    public function test_dashboard_skips_queries_for_widgets_the_admin_cannot_see(): void
    {
        $this->seedDashboardRecords();
        $admin = $this->createAdminWithPermissions(['dashboard.view']);

        $queries = $this->countDashboardQueries($admin);
        $sql = $queries->pluck('query')->implode("\n");

        $this->assertSame(
            self::EMPTY_QUERY_BUDGET,
            $queries->count(),
            "Dashboard ran widget queries without permissions:\n".$sql
        );

        // The admin layout reads the design settings once for the logo; no widget table may be queried.
        foreach (['orders', 'reviews', 'refunds', 'users', 'products', 'product_variants'] as $table) {
            $this->assertStringNotContainsString('from "'.$table.'"', $sql);
        }
    }

    public function test_dashboard_only_queries_the_widgets_that_need_order_permission(): void
    {
        $this->seedDashboardRecords();
        $admin = $this->createAdminWithPermissions(['dashboard.view', 'order.view']);

        $sql = $this->countDashboardQueries($admin)->pluck('query')->implode("\n");

        $this->assertStringContainsString('from "orders"', $sql);

        // The recent-orders table formats totals with money(), so the currency
        // settings query is expected here; no other widget may query.
        foreach (['reviews', 'refunds', 'products', 'product_variants'] as $table) {
            $this->assertStringNotContainsString('from "'.$table.'"', $sql);
        }
    }

    private function recordFailedJob(string $jobClass, string $queue = 'emails', ?\DateTimeInterface $failedAt = null): int
    {
        return DB::table('failed_jobs')->insertGetId([
            'uuid' => (string) str()->uuid(),
            'connection' => 'database',
            'queue' => $queue,
            'payload' => json_encode([
                'displayName' => $jobClass,
                'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
            ]),
            'exception' => "RuntimeException: SMTP connection failed\nStack trace: #0 {main}",
            'failed_at' => $failedAt ?? now(),
        ]);
    }

    private function countDashboardQueries(Admin $admin): Collection
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $this->actingAsAdmin($admin)->get(route('admin.dashboard'))->assertOk();
        } finally {
            $queries = collect(DB::getQueryLog());
            DB::disableQueryLog();
        }

        return $queries;
    }

    private function seedDashboardRecords(): void
    {
        $product = Product::factory()->create(['name' => 'Budget Kettle']);

        foreach (range(1, 7) as $i) {
            $customer = User::factory()->create();
            $order = Order::factory()->withStatus('delivered')->create(['user_id' => $customer->id]);

            OrderItem::factory()->create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => 'Budget Kettle',
                'quantity' => 1,
                'unit_price' => 10,
                'total_price' => 10,
            ]);

            Order::factory()->withStatus('pending')->create(['user_id' => $customer->id]);

            Review::factory()->create([
                'product_id' => $product->id,
                'order_id' => $order->id,
                'user_id' => $customer->id,
                'status' => 'pending',
            ]);

            Refund::factory()->create(['order_id' => $order->id, 'status' => 'pending']);
        }

        foreach (range(0, 6) as $stock) {
            $lowStockProduct = Product::factory()->create(['name' => "Stock {$stock}"]);
            $lowStockProduct->defaultVariant->update(['stock_quantity' => $stock, 'low_stock_threshold' => 10]);
        }
    }
}
