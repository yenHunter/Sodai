<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoResetCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Pinned like DemoCatalogSeederTest: the reset has to reproduce the
        // same catalog every night, so the assertions can be exact.
        config([
            'app.demo_date' => '2026-01-15 09:00:00',
            'app.demo_password' => null,
            'demo.enabled' => true,
        ]);
    }

    public function test_the_reset_rebuilds_what_a_visitor_changed(): void
    {
        $this->seedDemo();

        // The kind of damage the write guard still allows: renaming a product,
        // repricing a variant to one taka, emptying its stock, cancelling the
        // oldest order, deleting the reviews and changing the admin password.
        Product::where('slug', 'demo-kizen-stoneware-mug')->update(['name' => 'Defaced', 'is_active' => false]);
        ProductVariant::where('sku', 'DEMO-SOD-MUG-SAGE-350')->update(['price' => 1, 'stock_quantity' => 0]);
        Order::where('order_number', DemoCatalogSeeder::orderNumber(100001))->firstOrFail()->delete();
        Review::query()->delete();
        Admin::where('email', DemoCatalogSeeder::ADMIN_EMAIL)->firstOrFail()->update(['password' => 'changed-by-a-visitor']);

        $this->artisan('demo:reset', ['--force' => true])
            ->expectsOutputToContain('Demo reset complete')
            ->assertSuccessful();

        $this->assertSame(8, Product::whereIn('slug', DemoCatalogSeeder::productSlugs())->count());
        $this->assertSame(14, Order::whereIn('order_number', DemoCatalogSeeder::orderNumbers())->count());
        $this->assertSame(6, User::whereIn('email', DemoCatalogSeeder::customerEmails())->count());
        $this->assertSame(8, Review::count());

        $this->assertDatabaseHas('products', [
            'slug' => 'demo-kizen-stoneware-mug',
            'name' => 'Kizen Stoneware Mug',
            'is_active' => true,
        ]);
        $this->assertSame(1850.0, (float) ProductVariant::where('sku', 'DEMO-SOD-MUG-SAGE-350')->value('price'));
        $this->assertSame(34, (int) ProductVariant::where('sku', 'DEMO-SOD-MUG-SAGE-350')->value('stock_quantity'));
        $this->assertDatabaseHas('orders', ['order_number' => 'DEMO-ORD-100001']);

        // Both accounts sign in again with the documented password.
        $this->assertTrue(Hash::check('Demo#12345', (string) Admin::where('email', DemoCatalogSeeder::ADMIN_EMAIL)->value('password')));
        $this->assertTrue(Hash::check('Demo#12345', (string) User::where('email', DemoCatalogSeeder::CUSTOMER_EMAIL)->value('password')));
    }

    public function test_the_dry_run_reports_without_replacing_anything(): void
    {
        $this->seedDemo();
        Product::where('slug', 'demo-kizen-stoneware-mug')->update(['name' => 'Defaced']);

        $this->artisan('demo:reset', ['--dry-run' => true])
            ->expectsOutputToContain('Nothing was reset')
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['slug' => 'demo-kizen-stoneware-mug', 'name' => 'Defaced']);
        $this->assertSame(14, Order::whereIn('order_number', DemoCatalogSeeder::orderNumbers())->count());
    }

    public function test_a_deployment_that_is_not_a_demo_resets_nothing(): void
    {
        // The schedule entry exists everywhere; only DEMO_MODE may act on it.
        config(['demo.enabled' => false]);

        $this->seedDemo();
        Product::where('slug', 'demo-kizen-stoneware-mug')->update(['name' => 'Defaced']);

        $this->artisan('demo:reset', ['--force' => true])
            ->expectsOutputToContain('Demo mode is off')
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['slug' => 'demo-kizen-stoneware-mug', 'name' => 'Defaced']);
    }

    public function test_the_reset_fails_when_the_catalog_cannot_be_reseeded(): void
    {
        $this->seedDemo();

        // A production demo without SEED_DEMO_PASSWORD: demo:clear runs, then
        // the seeder refuses. That night has to be reported as a failure, not
        // as an empty but "successful" demo.
        $this->app['env'] = 'production';
        config(['app.demo_password' => null, 'demo.enabled' => true]);

        $this->artisan('demo:reset', ['--force' => true])->assertFailed();

        $this->assertSame(0, Product::whereIn('slug', DemoCatalogSeeder::productSlugs())->count());
    }

    public function test_the_reset_is_scheduled_nightly(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('demo:reset')
            ->assertSuccessful();
    }

    private function seedDemo(): void
    {
        $this->artisan('db:seed', ['--class' => DemoCatalogSeeder::class, '--force' => true])->assertSuccessful();
    }
}
