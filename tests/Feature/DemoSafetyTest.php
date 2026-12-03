<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class DemoSafetyTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'demo.enabled' => true,
            'demo.notice' => 'Demo data — reset regularly.',
            'demo.credentials.password' => 'Demo#12345',
        ]);
    }

    // ─────────────────────────────────────────────
    // NOTICE AND CREDENTIALS
    // ─────────────────────────────────────────────

    public function test_the_storefront_shows_the_demo_notice_and_credentials(): void
    {
        $response = $this->get(route('visitor.index'));

        $response->assertOk();
        $response->assertSeeText('Demo data — reset regularly.');
        $response->assertSeeText('demo-admin@example.com');
        $response->assertSeeText('demo-customer@example.com');
        $response->assertSeeText('Demo#12345');
    }

    public function test_the_storefront_hides_the_notice_when_demo_mode_is_off(): void
    {
        config(['demo.enabled' => false]);

        $response = $this->get(route('visitor.index'));

        $response->assertOk();
        $response->assertDontSeeText('Demo data — reset regularly.');
        $response->assertDontSeeText('Demo#12345');
    }

    public function test_credentials_are_withheld_until_a_password_is_published(): void
    {
        // The banner still says this is a demo, but an operator who has not
        // published a shared password does not get one printed on the page.
        config(['demo.credentials.password' => null]);

        $response = $this->get(route('visitor.index'));

        $response->assertOk();
        $response->assertSeeText('Demo data — reset regularly.');
        $response->assertDontSeeText('demo-admin@example.com');
    }

    public function test_admin_pages_explain_what_the_demo_refuses(): void
    {
        $admin = $this->createAdminWithPermissions(['order.view']);

        $response = $this->actingAsAdmin($admin)->get(route('admin.ecommerce.order.index'));

        $response->assertOk();
        // The admin theme's inline scripts contain bare "<" characters that
        // make strip_tags() drop parts of the page, so assert on the markup.
        $response->assertSee('Demo data — reset regularly.', false);
        $response->assertSee('are disabled here', false);
    }

    // ─────────────────────────────────────────────
    // WRITE GUARD
    // ─────────────────────────────────────────────

    public function test_demo_mode_refuses_to_delete_a_product(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view', 'product.delete']);
        $product = Product::factory()->create();

        $this->actingAsAdmin($admin)
            ->delete(route('admin.ecommerce.product.destroy', $product))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_demo_mode_refuses_to_rewrite_the_shared_settings(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.company.update'), ['name' => 'Not the demo'])
            ->assertSessionHas('error');
    }

    public function test_demo_mode_still_allows_ordinary_edits(): void
    {
        $admin = $this->createAdminWithPermissions(['brand.view', 'brand.edit']);
        $brand = Brand::factory()->create(['is_active' => true]);

        $this->actingAsAdmin($admin)
            ->patch(route('admin.ecommerce.brand.toggle-status', $brand))
            ->assertSessionHas('success');

        $this->assertFalse($brand->fresh()->is_active);
    }

    public function test_deleting_still_works_with_demo_mode_off(): void
    {
        config(['demo.enabled' => false]);

        $admin = $this->createAdminWithPermissions(['product.view', 'product.delete']);
        $product = Product::factory()->create();

        $this->actingAsAdmin($admin)
            ->delete(route('admin.ecommerce.product.destroy', $product))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    // ─────────────────────────────────────────────
    // ABUSE LIMIT
    // ─────────────────────────────────────────────

    public function test_demo_mode_caps_admin_writes_per_ip(): void
    {
        config(['demo.write_limit' => 2]);

        $admin = $this->createAdminWithPermissions(['brand.view', 'brand.edit']);
        $brand = Brand::factory()->create();
        $url = route('admin.ecommerce.brand.toggle-status', $brand);

        $this->actingAsAdmin($admin)->patch($url);
        $this->actingAsAdmin($admin)->patch($url);

        $this->actingAsAdmin($admin)
            ->patchJson($url)
            ->assertStatus(429);
    }

    public function test_writes_are_not_capped_when_demo_mode_is_off(): void
    {
        config(['demo.enabled' => false, 'demo.write_limit' => 1]);

        $admin = $this->createAdminWithPermissions(['brand.view', 'brand.edit']);
        $brand = Brand::factory()->create();
        $url = route('admin.ecommerce.brand.toggle-status', $brand);

        $this->actingAsAdmin($admin)->patch($url);
        $this->actingAsAdmin($admin)->patch($url);

        $this->actingAsAdmin($admin)
            ->patchJson($url)
            ->assertStatus(302);
    }
}
