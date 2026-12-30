<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

/**
 * The route file is the only place that can decide access, so every route on
 * the admin guard must say which permission it needs. This walks the router at
 * runtime — a new route with no `permission:` middleware fails the build
 * instead of quietly being open to every signed-in admin.
 */
class AdminPermissionSweepTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    /**
     * Routes an admin may always reach as themselves: signing out, the landing
     * page, the two-factor controls, their own profile and their own
     * notification dismissals. None of them touch shop data, and requiring a
     * permission would lock people out of their own account or notifications.
     * Everything else must carry `permission:`.
     */
    private const SELF_SERVICE_ROUTES = [
        'admin.logout',
        'admin.dashboard',
        'admin.two-factor.show',
        'admin.two-factor.enable',
        'admin.two-factor.disable',
        'admin.users.profile.show',
        'admin.users.profile.edit',
        'admin.users.profile.update',
        'admin.users.profile.password',
        'admin.users.profile.avatar.remove',
        'admin.notifications.dismiss',
        'admin.notifications.read-all',
    ];

    /** @return Route[] */
    private function adminRoutes(): array
    {
        return collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array('auth.admin', $route->middleware(), true))
            ->values()
            ->all();
    }

    /** @return string[] the `permission:` middleware on a route, group ones included */
    private function permissionMiddleware(Route $route): array
    {
        return array_values(array_filter(
            $route->middleware(),
            fn (string $middleware) => str_starts_with($middleware, 'permission:')
        ));
    }

    public function test_every_admin_route_declares_a_permission(): void
    {
        $routes = $this->adminRoutes();

        // If the guard is dropped or the sweep stops finding routes, fail loudly
        // rather than reporting a clean sweep over nothing.
        $this->assertGreaterThanOrEqual(60, count($routes), 'auth.admin route coverage unexpectedly shrank.');

        $unguarded = [];

        foreach ($routes as $route) {
            if ($this->permissionMiddleware($route) !== []) {
                continue;
            }

            if (in_array($route->getName(), self::SELF_SERVICE_ROUTES, true)) {
                continue;
            }

            $unguarded[] = sprintf(
                '%s [%s %s]',
                $route->getName() ?? '(unnamed)',
                implode('|', array_diff($route->methods(), ['HEAD'])),
                $route->uri()
            );
        }

        $this->assertSame(
            [],
            $unguarded,
            "Admin routes reachable without a permission check (add `permission:…` or, if it is self-service, add it to SELF_SERVICE_ROUTES):\n  ".implode("\n  ", $unguarded)
        );
    }

    public function test_the_self_service_allowlist_does_not_rot(): void
    {
        $names = array_map(fn (Route $route) => $route->getName(), $this->adminRoutes());

        foreach (self::SELF_SERVICE_ROUTES as $name) {
            $this->assertContains(
                $name,
                $names,
                "Allowlisted route [{$name}] no longer exists — remove it from SELF_SERVICE_ROUTES."
            );
        }
    }

    public function test_every_permission_named_by_a_route_exists_in_the_seeder(): void
    {
        $this->ensurePermissionsSeeded();

        $missing = [];

        foreach ($this->adminRoutes() as $route) {
            foreach ($this->permissionMiddleware($route) as $middleware) {
                // Guard against the variadic form: permission:a,b
                foreach (explode(',', substr($middleware, strlen('permission:'))) as $permission) {
                    $permission = trim($permission);

                    if ($permission === '') {
                        continue;
                    }

                    if (! Permission::where('name', $permission)->where('guard_name', 'admin')->exists()) {
                        $missing[] = "{$permission} (on {$route->getName()})";
                    }
                }
            }
        }

        $this->assertSame(
            [],
            array_values(array_unique($missing)),
            "Routes require permissions the seeder never creates — those routes are unreachable for every non-super-admin:\n  ".implode("\n  ", array_unique($missing))
        );
    }

    public function test_the_system_tools_are_behind_their_own_permission(): void
    {
        foreach ([
            'admin.system.queued-jobs.index',
            'admin.system.logs.index',
            'admin.system.failed-jobs.index',
            'admin.system.failed-jobs.bulk-retry',
            'admin.system.failed-jobs.retry',
        ] as $name) {
            $route = RouteFacade::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Expected route [{$name}] to exist.");
            $this->assertContains(
                'permission:system.view',
                $route->middleware(),
                "System route [{$name}] must require system.view, not just an in-controller check."
            );
        }
    }

    /**
     * The UBold demo pages were closure routes in web.php with no auth at all:
     * /apps (including the fake ecommerce and CRM screens), /ui, /layouts,
     * /tables, /form, /charts, /icons, /pages, /plugins, /maps, /error, /auth,
     * /auth-split and the four dashboard screens. They were deleted rather than
     * guarded, because none of them is wired to shop data. This keeps a
     * copy-pasted demo route from coming back.
     */
    public function test_the_template_demo_routes_are_gone(): void
    {
        $prefixes = [
            'apps/', 'ui/', 'layouts/', 'tables/', 'form/', 'charts/', 'icons/', 'pages/',
            'plugins/', 'maps/', 'error/', 'auth/', 'auth-split/',
        ];
        $exact = ['widgets', 'configuration', 'index', 'landing', 'dashboard/projects'];

        $registered = [];

        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            $uri = $route->uri();

            foreach ($prefixes as $prefix) {
                if (str_starts_with($uri, $prefix)) {
                    $registered[] = $uri;
                    break;
                }
            }

            if (in_array($uri, $exact, true)) {
                $registered[] = $uri;
            }
        }

        $this->assertSame(
            [],
            $registered,
            "Template demo pages must not be served again — delete the route rather than guarding it:\n  ".implode("\n  ", $registered)
        );
    }
}
