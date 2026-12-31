<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class AdminBrandingTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    public function test_admin_login_uses_bundled_logos_without_design_settings(): void
    {
        $response = $this->get(route('admin.login.view'));

        $response->assertOk();
        $response->assertSee(asset('images/logo-black.png'), false);
        $response->assertSee(asset('images/logo-sodai-white.png'), false);
    }

    public function test_configured_logos_are_used_on_admin_login_and_panel(): void
    {
        Setting::setMany('design', [
            'logo' => 'settings/design/light-logo.png',
            'logo_dark' => 'settings/design/dark-logo.png',
        ]);

        $login = $this->get(route('admin.login.view'));

        $login->assertOk();
        $login->assertSee(asset('storage/settings/design/light-logo.png'), false);
        $login->assertSee(asset('storage/settings/design/dark-logo.png'), false);
        $login->assertDontSee(asset('images/logo-black.png'), false);
        $login->assertDontSee(asset('images/logo-sodai-white.png'), false);

        $admin = $this->createAdminWithPermissions(['dashboard.view']);

        $dashboard = $this->actingAsAdmin($admin)->get(route('admin.dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee(asset('storage/settings/design/light-logo.png'), false);
        $dashboard->assertSee(asset('storage/settings/design/dark-logo.png'), false);
        $dashboard->assertDontSee(asset('images/logo-black.png'), false);
        $dashboard->assertDontSee(asset('images/logo-sodai-white.png'), false);
        $dashboard->assertDontSee(asset('images/logo-sodai-mark-dark.png'), false);
        $dashboard->assertDontSee(asset('images/logo-sodai-mark-white.png'), false);
    }

    public function test_one_configured_logo_keeps_the_other_bundled_default(): void
    {
        Setting::setMany('design', [
            'logo_dark' => 'settings/design/dark-logo.png',
        ]);

        $response = $this->get(route('admin.login.view'));

        $response->assertOk();
        $response->assertSee(asset('images/logo-black.png'), false);
        $response->assertSee(asset('storage/settings/design/dark-logo.png'), false);
        $response->assertDontSee(asset('images/logo-sodai-white.png'), false);
    }
}
