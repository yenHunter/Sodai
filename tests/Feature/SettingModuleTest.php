<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\Admin\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class SettingModuleTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_can_view_configuration_hub(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view']);

        $this->actingAsAdmin($admin)
            ->get(route('admin.settings.index'))
            ->assertOk();
    }

    public function test_admin_can_view_and_update_company_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.company.update'), [
                'name' => 'Sodai',
                'email' => 'hello@sodai.com',
                'phone' => '+8801700000000',
                'address' => 'Dhaka, Bangladesh',
                'currency' => 'BDT',
                'currency_symbol_position' => 'before',
                'timezone' => 'Asia/Dhaka',
            ])
            ->assertRedirect(route('admin.settings.company'));

        $this->assertEquals('Sodai', Setting::get('company', 'name'));
        $this->assertEquals('BDT', Setting::get('company', 'currency'));
    }

    public function test_company_page_symbol_position_labels_use_configured_currency(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        foreach (['BDT' => '৳', 'USD' => '$'] as $code => $symbol) {
            Setting::setMany('company', ['currency' => $code]);

            $this->actingAsAdmin($admin)
                ->get(route('admin.settings.company'))
                ->assertOk()
                ->assertSee("Before ({$symbol}100)")
                ->assertSee("After (100{$symbol})");
        }
    }

    public function test_company_settings_require_name_and_email(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.company.update'), [])
            ->assertSessionHasErrors(['name', 'email', 'phone', 'address', 'currency', 'timezone']);
    }

    public function test_admin_can_upload_logo_via_design_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.design.update'), [
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect(route('admin.settings.design'));

        $logoPath = Setting::get('design', 'logo');
        $this->assertNotNull($logoPath);
        Storage::disk('public')->assertExists($logoPath);
    }

    public function test_updating_design_without_new_file_keeps_existing_logo(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);
        Setting::setMany('design', ['logo' => 'settings/design/existing-logo.png'], ['logo' => 'image']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.design.update'), [
                'primary_color' => '#123456',
            ])
            ->assertRedirect(route('admin.settings.design'));

        $this->assertEquals('settings/design/existing-logo.png', Setting::get('design', 'logo'));
        $this->assertEquals('#123456', Setting::get('design', 'primary_color'));
    }

    public function test_removing_logo_clears_it(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        Storage::disk('public')->put('settings/design/old-logo.png', 'fake-content');
        Setting::setMany('design', ['logo' => 'settings/design/old-logo.png'], ['logo' => 'image']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.design.update'), [
                'remove_logo' => '1',
            ])
            ->assertRedirect(route('admin.settings.design'));

        $this->assertNull(Setting::get('design', 'logo'));
        Storage::disk('public')->assertMissing('settings/design/old-logo.png');
    }

    public function test_settings_are_cached_between_reads(): void
    {
        Setting::setMany('company', ['name' => 'Cached Co']);

        // First read populates the cache.
        $this->assertEquals('Cached Co', Setting::get('company', 'name'));

        // Directly mutate the DB row bypassing setMany() -> cache should still return old value.
        DB::table('settings')->where('group', 'company')->where('key', 'name')->update(['value' => 'Bypassed']);
        $this->assertEquals('Cached Co', Setting::get('company', 'name'));

        // After setMany() busts the cache, the new value is visible.
        Setting::setMany('company', ['name' => 'Updated Co']);
        $this->assertEquals('Updated Co', Setting::get('company', 'name'));
    }

    public function test_unauthenticated_user_is_redirected_from_settings_routes(): void
    {
        $this->get(route('admin.settings.index'))
            ->assertRedirect(route('admin.login.view'));
    }

    public function test_admin_can_update_shipping_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.shipping.update'), [
                'operation_areas' => ['Dhaka', 'Gazipur', 'Narayanganj'],
                'inside_area_charge' => 80,
                'outside_area_charge' => 130,
                'enable_free_shipping' => '1',
                'free_shipping_threshold' => 2000,
            ])
            ->assertRedirect(route('admin.settings.shipping'));

        $service = app(SettingService::class);
        $this->assertEquals(['Dhaka', 'Gazipur', 'Narayanganj'], $service->getOperationAreas());
    }

    public function test_shipping_requires_at_least_one_operation_area(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.shipping.update'), [
                'inside_area_charge' => 80,
                'outside_area_charge' => 130,
            ])
            ->assertSessionHasErrors('operation_areas');
    }

    public function test_shipping_charge_resolves_in_area_rate(): void
    {
        Setting::setMany('shipping', [
            'operation_areas' => json_encode(['Dhaka', 'Gazipur']),
            'inside_area_charge' => 80,
            'outside_area_charge' => 130,
        ]);

        $service = app(SettingService::class);

        $this->assertEquals(80.0, $service->resolveShippingCharge('Dhaka', 500));
        $this->assertEquals(80.0, $service->resolveShippingCharge('Uttara, Dhaka', 500));
        $this->assertEquals(80.0, $service->resolveShippingCharge('Gazipur', 500));
    }

    public function test_shipping_charge_resolves_out_of_area_rate(): void
    {
        Setting::setMany('shipping', [
            'operation_areas' => json_encode(['Dhaka']),
            'inside_area_charge' => 80,
            'outside_area_charge' => 130,
        ]);

        $service = app(SettingService::class);

        $this->assertEquals(130.0, $service->resolveShippingCharge('Chattogram', 500));
        $this->assertEquals(130.0, $service->resolveShippingCharge(null, 500));
    }

    public function test_admin_operating_from_multiple_cities_charges_in_area_for_any_of_them(): void
    {
        // Proves this isn't hardcoded to Dhaka — an admin operating out of
        // Chattogram and Sylhet gets the in-area rate for either city.
        Setting::setMany('shipping', [
            'operation_areas' => json_encode(['Chattogram', 'Sylhet']),
            'inside_area_charge' => 60,
            'outside_area_charge' => 150,
        ]);

        $service = app(SettingService::class);

        $this->assertEquals(60.0, $service->resolveShippingCharge('Chattogram', 500));
        $this->assertEquals(60.0, $service->resolveShippingCharge('Sylhet', 500));
        $this->assertEquals(150.0, $service->resolveShippingCharge('Dhaka', 500)); // Dhaka is now OUT of area
    }

    public function test_free_shipping_threshold_overrides_area_rates(): void
    {
        Setting::setMany('shipping', [
            'operation_areas' => json_encode(['Dhaka']),
            'inside_area_charge' => 80,
            'outside_area_charge' => 130,
            'enable_free_shipping' => '1',
            'free_shipping_threshold' => 1000,
        ]);

        $service = app(SettingService::class);

        $this->assertEquals(0.0, $service->resolveShippingCharge('Dhaka', 1200));
        $this->assertEquals(0.0, $service->resolveShippingCharge('Chattogram', 1000));
        $this->assertEquals(80.0, $service->resolveShippingCharge('Dhaka', 999)); // below threshold, still charged
    }

    public function test_no_operation_area_configured_always_charges_out_of_area_rate(): void
    {
        Setting::setMany('shipping', [
            'operation_areas' => json_encode([]),
            'inside_area_charge' => 80,
            'outside_area_charge' => 130,
        ]);

        $service = app(SettingService::class);

        $this->assertEquals(130.0, $service->resolveShippingCharge('Dhaka', 500));
    }

    public function test_admin_can_update_payment_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.payment.update'), [
                'cod_enabled' => '1',
                'bank_transfer_enabled' => '0',
            ])
            ->assertRedirect(route('admin.settings.payment'));

        $this->assertEquals('1', Setting::get('payment', 'cod_enabled'));
        $this->assertEquals('0', Setting::get('payment', 'bank_transfer_enabled'));
    }

    public function test_unchecked_boolean_settings_persist_as_false(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);
        Setting::setMany('inventory', ['hide_out_of_stock_products' => '1'], ['hide_out_of_stock_products' => 'boolean']);

        // Submitting the form WITHOUT the checkbox key present (browser behavior when unchecked)
        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.inventory.update'), [
                'default_low_stock_threshold' => 10,
            ])
            ->assertRedirect(route('admin.settings.inventory'));

        $this->assertEquals('0', Setting::get('inventory', 'hide_out_of_stock_products'));
    }

    public function test_admin_can_update_invoice_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.invoice.update'), [
                'invoice_prefix' => 'INV-2026-',
                'invoice_starting_number' => 5000,
            ])
            ->assertRedirect(route('admin.settings.invoice'));

        $this->assertEquals('INV-2026-', Setting::get('invoice', 'invoice_prefix'));
    }

    public function test_admin_can_update_order_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.order.update'), [
                'order_number_prefix' => 'ORD-',
                'auto_cancel_unpaid_hours' => 24,
            ])
            ->assertRedirect(route('admin.settings.order'));

        $this->assertEquals('24', Setting::get('order', 'auto_cancel_unpaid_hours'));
    }

    public function test_admin_can_update_tax_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.tax.update'), [
                'tax_enabled' => '1',
                'tax_label' => 'VAT',
                'tax_rate' => 15,
            ])
            ->assertRedirect(route('admin.settings.tax'));

        $this->assertEquals('15', Setting::get('tax', 'tax_rate'));
    }

    public function test_tax_rate_cannot_exceed_100(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.tax.update'), [
                'tax_rate' => 150,
            ])
            ->assertSessionHasErrors('tax_rate');
    }

    public function test_admin_can_update_notification_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'notify_new_order' => '1',
            ])
            ->assertRedirect(route('admin.settings.notification'));

        $this->assertEquals('alerts@sodai.com', Setting::get('notification', 'admin_alert_email'));
    }

    public function test_admin_can_update_queue_alert_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'queue_depth_threshold' => 250,
                'queue_alert_cooldown_minutes' => 30,
                'queue_monitor_queues' => 'database:default, database:emails',
                'queue_failed_jobs_sample_size' => 250,
            ])
            ->assertRedirect(route('admin.settings.notification'));

        $this->assertEquals('250', (string) Setting::get('notification', 'queue_depth_threshold'));
        $this->assertEquals('30', (string) Setting::get('notification', 'queue_alert_cooldown_minutes'));
        $this->assertEquals('database:default, database:emails', Setting::get('notification', 'queue_monitor_queues'));
        $this->assertEquals('250', (string) Setting::get('notification', 'queue_failed_jobs_sample_size'));
    }

    public function test_notification_settings_page_renders_saved_queue_alert_values(): void
    {
        Setting::setMany('notification', [
            'admin_alert_email' => 'alerts@sodai.com',
            'queue_depth_threshold' => '250',
            'queue_alert_cooldown_minutes' => '30',
            'queue_monitor_queues' => 'database:default, database:emails',
            'queue_failed_jobs_sample_size' => '175',
        ]);

        $admin = $this->createAdminWithPermissions(['setting.view']);

        $this->actingAsAdmin($admin)
            ->get(route('admin.settings.notification'))
            ->assertOk()
            ->assertSee('Queue Depth Threshold')
            ->assertSee('Queue Alert Cooldown (minutes)')
            ->assertSee('Monitored Queues')
            ->assertSee('Failed Jobs Sample Size')
            ->assertSee('name="queue_depth_threshold"', false)
            ->assertSee('value="250"', false)
            ->assertSee('name="queue_alert_cooldown_minutes"', false)
            ->assertSee('value="30"', false)
            ->assertSee('name="queue_monitor_queues"', false)
            ->assertSee('value="database:default, database:emails"', false)
            ->assertSee('name="queue_failed_jobs_sample_size"', false)
            ->assertSee('value="175"', false);
    }

    public function test_queue_alert_settings_must_be_positive(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'queue_depth_threshold' => 0,
            ])
            ->assertSessionHasErrors('queue_depth_threshold');

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'queue_alert_cooldown_minutes' => 0,
            ])
            ->assertSessionHasErrors('queue_alert_cooldown_minutes');

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'queue_failed_jobs_sample_size' => 0,
            ])
            ->assertSessionHasErrors('queue_failed_jobs_sample_size');
    }

    public function test_failed_jobs_sample_size_is_capped_at_five_thousand(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'queue_failed_jobs_sample_size' => 5001,
            ])
            ->assertSessionHasErrors('queue_failed_jobs_sample_size');

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'queue_failed_jobs_sample_size' => 5000,
            ])
            ->assertRedirect(route('admin.settings.notification'));

        $this->assertEquals('5000', (string) Setting::get('notification', 'queue_failed_jobs_sample_size'));
    }

    public function test_monitored_queues_must_use_connection_queue_format(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'queue_monitor_queues' => 'default, emails',
            ])
            ->assertSessionHasErrors('queue_monitor_queues');
    }

    public function test_notification_requires_valid_email(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'not-an-email',
            ])
            ->assertSessionHasErrors('admin_alert_email');
    }

    public function test_admin_can_update_abandoned_cart_reminder_settings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'abandoned_cart_enabled' => '1',
                'abandoned_cart_hours' => 48,
            ])
            ->assertRedirect(route('admin.settings.notification'));

        // Stored as '1'/'0' strings like every boolean setting; hours as string too.
        $this->assertEquals('1', Setting::get('notification', 'abandoned_cart_enabled'));
        $this->assertEquals('48', (string) Setting::get('notification', 'abandoned_cart_hours'));
    }

    public function test_abandoned_cart_toggle_unchecked_persists_as_false_with_default_hours(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        // Submit without the switch (unchecked checkboxes send nothing)
        // and without hours — the controller must store '0' and the 24h default.
        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
            ])
            ->assertRedirect(route('admin.settings.notification'));

        $this->assertEquals('0', Setting::get('notification', 'abandoned_cart_enabled'));
        $this->assertEquals('24', (string) Setting::get('notification', 'abandoned_cart_hours'));

        // The scheduled command reads this exact triple via the setting helper.
        $this->assertFalse((bool) setting('notification', 'abandoned_cart_enabled', '0'));
    }

    public function test_weekly_sales_summary_toggle_persists_as_strings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'weekly_sales_summary_enabled' => '1',
            ])
            ->assertRedirect(route('admin.settings.notification'));

        $this->assertEquals('1', Setting::get('notification', 'weekly_sales_summary_enabled'));

        // Unchecked checkboxes send nothing → controller must store '0'.
        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
            ])
            ->assertRedirect(route('admin.settings.notification'));

        $this->assertEquals('0', Setting::get('notification', 'weekly_sales_summary_enabled'));

        // The scheduled command reads this exact triple via the setting helper.
        $this->assertFalse((bool) setting('notification', 'weekly_sales_summary_enabled', '0'));
    }

    public function test_monthly_sales_summary_toggle_persists_as_strings(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'monthly_sales_summary_enabled' => '1',
            ])
            ->assertRedirect(route('admin.settings.notification'));

        $this->assertEquals('1', Setting::get('notification', 'monthly_sales_summary_enabled'));

        // Unchecked checkboxes send nothing → controller must store '0'.
        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
            ])
            ->assertRedirect(route('admin.settings.notification'));

        $this->assertEquals('0', Setting::get('notification', 'monthly_sales_summary_enabled'));

        // The scheduled command reads this exact triple via the setting helper.
        $this->assertFalse((bool) setting('notification', 'monthly_sales_summary_enabled', '0'));
    }

    public function test_abandoned_cart_hours_must_be_within_bounds(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'abandoned_cart_hours' => 0,
            ])
            ->assertSessionHasErrors('abandoned_cart_hours');

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.notification.update'), [
                'admin_alert_email' => 'alerts@sodai.com',
                'abandoned_cart_hours' => 1000,
            ])
            ->assertSessionHasErrors('abandoned_cart_hours');
    }

    public function test_admin_can_update_marketing_settings_across_two_groups(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.marketing.update'), [
                'meta_title' => 'Sodai — Shop Online',
                'facebook_url' => 'https://facebook.com/sodai',
            ])
            ->assertRedirect(route('admin.settings.marketing'));

        $this->assertEquals('Sodai — Shop Online', Setting::get('seo', 'meta_title'));
        $this->assertEquals('https://facebook.com/sodai', Setting::get('social', 'facebook_url'));
    }

    public function test_marketing_social_urls_must_be_valid(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.marketing.update'), [
                'facebook_url' => 'not-a-url',
            ])
            ->assertSessionHasErrors('facebook_url');
    }

    public function test_admin_can_upload_and_remove_og_image(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.marketing.update'), [
                'og_image' => UploadedFile::fake()->image('og.jpg'),
            ])
            ->assertRedirect(route('admin.settings.marketing'));

        $this->assertNotNull(Setting::get('seo', 'og_image'));

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.marketing.update'), [
                'remove_og_image' => '1',
            ])
            ->assertRedirect(route('admin.settings.marketing'));

        $this->assertNull(Setting::get('seo', 'og_image'));
    }

    public function test_admin_can_save_google_maps_embed_url(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.company.update'), [
                'name' => 'Sodai',
                'email' => 'hello@sodai.com',
                'phone' => '+8801700000000',
                'address' => 'Dhaka, Bangladesh',
                'currency' => 'BDT',
                'currency_symbol_position' => 'before',
                'timezone' => 'Asia/Dhaka',
                'map_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m12',
            ])
            ->assertRedirect(route('admin.settings.company'));

        $this->assertEquals(
            'https://www.google.com/maps/embed?pb=!1m14!1m12',
            Setting::get('company', 'map_embed_url')
        );
    }

    public function test_map_embed_url_must_be_a_google_maps_embed_link(): void
    {
        $admin = $this->createAdminWithPermissions(['setting.view', 'setting.edit']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.settings.company.update'), [
                'name' => 'Sodai',
                'email' => 'hello@sodai.com',
                'phone' => '+8801700000000',
                'address' => 'Dhaka, Bangladesh',
                'currency' => 'BDT',
                'currency_symbol_position' => 'before',
                'timezone' => 'Asia/Dhaka',
                'map_embed_url' => 'https://evil.example.com/not-a-map',
            ])
            ->assertSessionHasErrors('map_embed_url');
    }
}
