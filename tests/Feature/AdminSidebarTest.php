<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

/**
 * The sidebar is the affordance layer: it must not offer a link whose route
 * answers 403. These tests render the real partial for admins with different
 * roles and compare what is drawn against what the routes actually allow.
 */
class AdminSidebarTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    /** Routes a support agent may open, and therefore must see. */
    private const SUPPORT_ALLOWED = [
        'admin.dashboard',
        'admin.ecommerce.order.index',
        'admin.ecommerce.customer.index',
        'admin.ecommerce.review.index',
    ];

    /** Routes a support agent is refused, and therefore must not see. */
    private const SUPPORT_FORBIDDEN = [
        'admin.ecommerce.product.index',
        'admin.ecommerce.category.index',
        'admin.ecommerce.brand.index',
        'admin.ecommerce.cart.index',
        'admin.ecommerce.refund.index',
        'admin.ecommerce.coupon.index',
        'admin.ecommerce.attribute.index',
        'admin.reports.index',
        'admin.cms.banner.index',
        'admin.cms.offer.index',
        'admin.cms.pages.index',
        'admin.cms.faq.index',
        'admin.users.index',
        'admin.users.roles.index',
        'admin.users.permissions.index',
        'admin.settings.index',
    ];

    private function supportAdmin(): Admin
    {
        // Use the seeded role rather than a synthetic one: the point is what a
        // real support account sees.
        $this->ensurePermissionsSeeded();

        $admin = Admin::factory()->create(['is_active' => true]);
        $admin->assignRole('support');

        return $admin;
    }

    private function sidebar(Admin $admin)
    {
        return $this->actingAsAdmin($admin)->view('admin.include.partials.sidenav');
    }

    /**
     * Match the full href, not the bare URL: /admin/users is a prefix of
     * /admin/users/profile, so a substring assertion would be ambiguous.
     */
    private function linkTo(string $route): string
    {
        return 'href="'.route($route).'"';
    }

    public function test_support_admin_sees_only_the_links_its_routes_allow(): void
    {
        $admin = $this->supportAdmin();
        $sidebar = $this->sidebar($admin);

        foreach (self::SUPPORT_ALLOWED as $route) {
            $sidebar->assertSee($this->linkTo($route), false);
        }

        foreach (self::SUPPORT_FORBIDDEN as $route) {
            $sidebar->assertDontSee($this->linkTo($route), false);
        }

        // The own-profile link needs no permission, so it survives — and the
        // "Settings" heading stays with it while "Users", "Roles" and
        // "Permissions" disappear from underneath.
        $sidebar->assertSee($this->linkTo('admin.users.profile.show'), false);
        $sidebar->assertSee('>Settings</li>', false);

        // A heading with nothing left under it is hidden with its items.
        $sidebar->assertDontSee('>CMS</li>', false);
    }

    public function test_every_link_the_support_sidebar_hides_really_is_forbidden(): void
    {
        $admin = $this->supportAdmin();

        foreach (self::SUPPORT_FORBIDDEN as $route) {
            $this->actingAsAdmin($admin)
                ->get(route($route))
                ->assertForbidden();
        }

        foreach (self::SUPPORT_ALLOWED as $route) {
            $this->actingAsAdmin($admin)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_super_admin_still_sees_the_whole_navigation(): void
    {
        $sidebar = $this->sidebar($this->createSuperAdmin());

        foreach ([
            'admin.ecommerce.product.index',
            'admin.ecommerce.category.index',
            'admin.ecommerce.brand.index',
            'admin.ecommerce.order.index',
            'admin.ecommerce.customer.index',
            'admin.ecommerce.cart.index',
            'admin.ecommerce.refund.index',
            'admin.ecommerce.coupon.index',
            'admin.ecommerce.review.index',
            'admin.ecommerce.attribute.index',
            'admin.reports.index',
            'admin.cms.banner.index',
            'admin.cms.offer.index',
            'admin.cms.pages.index',
            'admin.cms.faq.index',
            'admin.users.index',
            'admin.users.roles.index',
            'admin.users.permissions.index',
            'admin.users.profile.show',
            'admin.settings.index',
            'admin.system.queued-jobs.index',
            'admin.system.logs.index',
        ] as $route) {
            $sidebar->assertSee($this->linkTo($route), false);
        }

        $sidebar->assertSee('>CMS</li>', false);
        $sidebar->assertSee('>Settings</li>', false);
    }

    public function test_sidebar_offers_no_template_demo_pages(): void
    {
        // The UBold demo pages (email, chat, file manager) were never wired to
        // shop data; offering them from the menu made "every link works" false.
        foreach ([$this->supportAdmin(), $this->createSuperAdmin()] as $admin) {
            $sidebar = $this->sidebar($admin);

            foreach ([
                '/apps/email/inbox',
                '/apps/email/details',
                '/apps/email/compose',
                '/apps/chat',
                '/apps/file-manager',
            ] as $url) {
                $sidebar->assertDontSee('href="'.url($url).'"', false);
            }

            $sidebar->assertDontSee('>CRM</li>', false);
            $sidebar->assertDontSee('File Manager', false);
        }
    }

    public function test_navigation_follows_a_single_granted_view_permission(): void
    {
        // A role that can only read abandoned carts: the Cart item appears on
        // its own, without dragging the rest of the ecommerce menu with it.
        $admin = $this->createAdminWithPermissions(['cart.view'], 'cart-viewer');

        $sidebar = $this->sidebar($admin);

        $sidebar->assertSee($this->linkTo('admin.ecommerce.cart.index'), false);
        $sidebar->assertSee('>Ecommerce</li>', false);

        foreach ([
            'admin.ecommerce.product.index',
            'admin.ecommerce.category.index',
            'admin.ecommerce.order.index',
            'admin.ecommerce.coupon.index',
            'admin.reports.index',
            'admin.settings.index',
        ] as $route) {
            $sidebar->assertDontSee($this->linkTo($route), false);
        }
    }
}
