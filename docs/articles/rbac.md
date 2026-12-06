# Practical RBAC in a Laravel admin panel: 66 permissions, five roles, and the UI that drifts

The first real permission question on an e-commerce admin panel is never "can this person log
in". It is: *may this person change an order's status without being able to delete it, or
open the settings page?* Answer that for a support agent, an order manager and a content
editor and you have a permission model. Answer it with `is_admin` and you have a boolean that
will be wrong within a month.

Sodai runs its whole admin panel on Spatie's `laravel-permission`, with **66 permissions
across 20 groups and 5 roles**, enforced at the route and reflected in the UI. This is how the
pieces fit, what it costs, and the one place where the affordance layer had already drifted
from the rules.

## Permissions are a schema, not a list

The permission names are the closest thing the admin panel has to an API: routes, buttons and
tests all refer to them by string, so they are defined in one place and created idempotently.

```php
// database/seeders/RolePermissionSeeder.php
$permissions = [
    'dashboard.view',

    // Products
    'product.view',
    'product.create',
    'product.edit',
    'product.delete',

    // Orders
    'order.view',
    'order.create',
    'order.edit',
    'order.update-status',
    'order.cancel',
    'order.delete',
    // …
];

foreach ($permissions as $permission) {
    Permission::firstOrCreate([
        'name' => $permission,
        'guard_name' => 'admin',
    ]);
}
```

Three decisions are baked into those fifteen lines:

**`resource.verb`, always both.** `order.update-status` exists as its own permission instead
of being folded into `order.edit`, because "change the status of an order" is the single most
common thing a support agent needs and the thing you least want to hand out with full order
editing. The same logic gives `refund.approve` next to `refund.edit`, and `customer.ban` next
to `customer.edit`.

**The seeder is the source of truth, and it is idempotent.** `firstOrCreate` means running it
on an existing install adds the new permissions without touching the old rows —
`php artisan db:seed --class=RolePermissionSeeder --force` is the upgrade step, and the
sidebar keeps hiding a new permission's menu item until it runs. It also means renaming a
permission in the seeder silently orphans the old row, which is the trade you make for not
writing a migration per permission.

**The list is grouped by domain, not by controller.** 20 groups (`product`, `order`,
`refund`, `setting`, `cms`, …) — the same grouping the role editor renders as a matrix, and
the same one a reviewer scans to answer "what can this role do".

## Roles are starting points, not restrictions

Five roles ship with the app, and each one is a job description rather than a permission
level:

| Role | What it is for | What it deliberately lacks |
|---|---|---|
| `super-admin` | the owner | nothing — it short-circuits every check |
| `manager` | runs the shop day to day | `role.*`, admin-user management, `setting.edit` |
| `order-manager` | orders and customers | products, coupons, settings, refunds |
| `content-editor` | catalogue and CMS copy | orders, customers, refunds, settings |
| `support` | answers questions | everything except viewing orders and customers, and moderating reviews |

`manager` is the interesting one: it gets almost every permission in the list, and the few it
does not get are the ones that would let it grant itself more. A role editor that can rewrite
roles is a privilege-escalation screen, so `role.*` and the admin-user permissions stay with
the super admin only.

Roles are also not where enforcement happens. Spatie will happily let you check a role name in
a controller, and every time you do, the rule moves somewhere a reviewer cannot see it next to
the route. Sodai checks permissions; roles only exist to assign them in bulk.

## One guard per identity table

Sodai has two identity models with two guards: `customer` on `User`, `admin` on `Admin`. Every
permission above is created with `guard_name = 'admin'`, which means a customer session has no
permission rows it could ever match:

```php
$manager = Role::firstOrCreate([
    'name' => 'manager',
    'guard_name' => 'admin',       // not the default web guard
]);

$manager->givePermissionTo([...]);
```

This is the same decision as the two tables themselves: the failure mode of a shared users
table is that one missing `where('is_admin', false)` hands a customer a staff session. With a
separate guard, the permission check cannot resolve for a customer principal at all. It also
means the role editor's permission list is filtered by guard when it saves:

```php
// app/Services/Admin/RoleService.php
$permissions = Permission::where('guard_name', 'admin')
    ->whereIn('id', $permissionIds)
    ->get();

$role->syncPermissions($permissions);
```

Without that `where`, a request carrying a customer-side permission id would attach a
permission the admin guard can never use — harmless until someone "fixes" the guard check.

## Enforce on the route, once per action

Every admin route sits inside an authenticated group, and then inside a domain group that
requires the *view* permission, with each write adding its own:

```php
// routes/admin.php
Route::middleware(['auth.admin', 'prevent.back.history', 'demo.guard'])->group(function () {

    Route::prefix('ecommerce')->name('ecommerce.')->group(function () {

        Route::middleware('permission:category.view')
            ->prefix('categories')->name('category.')->group(function () {

                Route::get('/', [CategoryController::class, 'index'])->name('index');

                Route::post('/store', [CategoryController::class, 'store'])
                    ->name('store')->middleware('permission:category.create');

                Route::delete('/{category}', [CategoryController::class, 'destroy'])
                    ->name('destroy')->middleware('permission:category.delete');

                Route::patch('/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])
                    ->name('toggle-status')->middleware('permission:category.edit');
            });
    });
});
```

There are 112 `permission:` usages across the file, and the pattern is deliberate: the group
answers "can you see this section", each route answers "can you do this thing". A new write
route added inside the group inherits the view check and nothing else, which is why the
per-action middleware is on the route and not in a controller `__construct` — it is visible in
the same diff as the route that needs it.

The order inside that outer group matters too. `demo.guard` runs before any `permission:`
middleware, so a demo visitor's refused write is refused for the reason "this is a demo"
rather than for a reason that depends on their role — the error message never leaks whether a
permission exists.

## The middleware is nine lines of policy

Spatie ships its own `permission:` middleware. Sodai registers a replacement under the same
alias:

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'permission' => CheckAdminPermission::class,
    ]);
})
```

```php
// app/Http/Middleware/CheckAdminPermission.php
public function handle(Request $request, Closure $next, string ...$permissions): Response
{
    $admin = auth('admin')->user();

    if ($admin->hasRole('super-admin')) {
        return $next($request);
    }

    foreach ($permissions as $permission) {
        if ($admin->hasPermissionTo($permission, 'admin')) {
            return $next($request);
        }
    }

    if ($request->expectsJson()) {
        return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
    }

    abort(403, 'You do not have permission to access this page.');
}
```

Three things it buys over the package version:

1. **Super admin short-circuits.** The seeder gives `super-admin` every permission anyway, but
   the short-circuit means a permission added tomorrow works for the owner before the seeder is
   re-run on that install. The alternative — an owner who cannot reach a page until someone
   redeploys a seeder — is a bad failure mode for a single-operator shop.
2. **Any-of semantics, without the pipe syntax.** The permissions arrive as variadic
   arguments, so `permission:review.view,review.approve` passes on either. Every route in the
   repo asks for one permission today; the shape is there for the case that needs two.
3. **Different refusal for JSON.** The admin panel's AJAX endpoints get a 403 with a message;
   a page request gets Laravel's 403 page. One behaviour per transport, no controller branch.

## The affordance layer, and where it has already drifted

Hiding a button is not security. Hiding a button you may not press is still worth doing,
because a support agent who can see "Delete" and gets a 403 on click learns to distrust the
screen.

A hundred and twelve `@admincan` blocks and three `@admincanany` group headings across 19
admin views do that, through two directives registered in `AppServiceProvider`:

```php
Blade::directive('admincan', function ($permission) {
    return "<?php if(auth('admin')->check() && auth('admin')->user()->can({$permission})): ?>";
});
Blade::directive('endadmincan', function () {
    return '<?php endif; ?>';
});
```

So a row-level action reads:

```blade
{{-- resources/views/admin/ecommerce/review/index.blade.php --}}
@admincan('review.approve')
    @if ($review->status !== 'approved')
        <form action="{{ route('admin.ecommerce.review.approve', $review) }}" method="POST" class="d-inline">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-default btn-icon btn-sm rounded-circle text-success"
                title="Approve">
                <i class="fs-lg" data-lucide="check"></i>
            </button>
        </form>
    @endif
@endadmincan
```

The permission string is in the route *and* in the Blade block, which is the cost: they can
disagree, and nothing fails when they do. The save is that they are written in the same
feature commit, and the route is the one that decides — the Blade block is only a mirror.

**The sidebar reads the same strings.** Every item in `sidenav.blade.php` is wrapped in
`@admincan` with the permission its route enforces, and the collapsible groups use
`@admincanany` so a heading disappears with its last item. A support agent — dashboard,
orders, customers, reviews — sees six links instead of the full navigation, and the profile
survives because that route checks no permission at all. The queue and log tools carry their
own `system.view` permission rather than a role check hidden in Blade. `AdminSidebarTest` pins both directions: it
renders the partial as the seeded support role and asserts the absent hrefs, then requests
each hidden route and asserts 403, so a menu that offers a locked page fails the suite. The
caveat is that it is still a second list — a new route whose menu item is not wrapped stays
invisible to the test until someone adds it.

## Protecting the editor itself

A role editor is a place where a small mistake becomes a permanent one, so `RoleService`
refuses three things:

```php
public const PROTECTED_ROLES = ['super-admin'];

public function updatePermissions(Role $role, array $permissionIds): Role
{
    if (in_array($role->name, self::PROTECTED_ROLES)) {
        throw new \Exception('The super-admin role has all permissions by default and cannot be modified.');
    }
    // …
}

public function delete(Role $role): bool
{
    if (in_array($role->name, self::PROTECTED_ROLES)) {
        throw new \Exception('This is a protected system role and cannot be deleted.');
    }

    if (Admin::role($role->name)->exists()) {
        throw new \Exception('Cannot delete a role that is currently assigned to one or more admins.');
    }

    return $role->delete();
}
```

Editing `super-admin` is how a shop locks itself out of its own admin panel. Deleting a role
that is still assigned is how a support agent loses every permission mid-shift with no way for
anyone but the owner to notice. Both are cheap to refuse and expensive to debug.

## Testing permissions is cheap if the seeder is the fixture

The test helper seeds the real `RolePermissionSeeder`, then creates an admin with a throwaway
role holding exactly the permissions a test needs:

```php
protected function createAdminWithPermissions(array $permissions = [], string $roleName = 'test-role'): Admin
{
    $this->ensurePermissionsSeeded();

    $admin = Admin::factory()->create(['is_active' => true]);

    $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'admin']);
    $role->syncPermissions($permissions);
    $admin->assignRole($role);

    return $admin;
}
```

Which makes the negative case three lines:

```php
public function test_admin_without_permission_cannot_view_category_index(): void
{
    $admin = $this->createAdminWithPermissions([]);

    $this->actingAsAdmin($admin)
        ->get(route('admin.ecommerce.category.index'))
        ->assertForbidden();
}
```

Ten module tests carry an `assertForbidden()` like that. They are the tests that fail when
someone deletes a `permission:` middleware from a route group — the positive tests ("an admin
with `category.view` can open the index") pass either way.

Because the seeder runs from the fixture, the tests also fail when a permission is renamed and
a route still asks for the old name: `hasPermissionTo` on a permission that does not exist
throws, and Spatie's cache is forgotten at the top of the seeder, so the test run sees the
same rows the deployed seeder would.

## Lessons

1. **Granularity follows the screen you are protecting, not the table.** `order.update-status`
   exists because a support desk needs it without `order.edit`; `refund.approve` because
   approving money is not the same act as drafting a refund.
2. **Check permissions, not role names.** A role check in a controller is a rule nobody can
   grep for from the route file.
3. **One guard per identity table.** If a customer principal can never resolve an admin
   permission, half the possible privilege bugs are not a matter of code review.
4. **Super admin is a short-circuit, not just a role.** Otherwise every new permission is a
   deploy away from locking the owner out of the page it protects.
5. **The UI mirror is worth having and worth distrusting.** The Blade blocks make the panel
   honest — the sidebar among them now — but none of them are security, and the sidebar is
   the cautionary example: the routes were right for months while the menu still offered
   links that answered 403.
6. **Test the refusal, not only the permission.** The 403 tests are the ones that catch a
   removed middleware; the happy-path tests cannot.

## What I would change

- **Permission names as constants or an enum.** Today they are strings in three places: the
  seeder, the routes and the Blade blocks. A `Permission::PRODUCT_EDIT`-style enum would make a
  typo a static error instead of a silently-failing `@admincan` block.
- **The sweep is there; the allowlist is the soft spot.** `AdminPermissionSweepTest` now
  walks the router and fails when an admin route mounts without `permission:`, and it also
  checks that every permission string a route names exists in the seeder — a typo used to
  make a route unreachable for everyone except the super admin. The remaining risk is the
  small self-service allowlist (dashboard, own profile, two-factor, logout): the test
  asserts it names only real routes, but a reviewer still has to reject a new entry added to
  silence the sweep.
- **A rendered-menu test per role.** `AdminSidebarTest` covers support, super-admin and one
  single-permission role; a new role needs a line there, or the menu can drift from the
  routes again. Testing the two lists against each other beats trusting that they were
  written in the same commit.

## Try it

```bash
git clone https://github.com/yenHunter/Sodai.git
cd Sodai
composer run setup
php artisan storage:link
php artisan demo:seed
composer run dev
```

Sign in at `/admin/login` as `demo-admin@example.com` / `Demo#12345` (super admin), open
**Users → Roles**, and look at the `manager` matrix: 55 of the 66 permissions ticked, `role.*`
and the admin-user permissions not. Then create a role with only `order.view`, assign it to a new admin,
and watch the order list open while the delete button never renders.

- **Repository:** [github.com/yenHunter/Sodai](https://github.com/yenHunter/Sodai)
- **The variant-modelling article:** [`docs/articles/variant-modeling.md`](https://github.com/yenHunter/Sodai/blob/main/docs/articles/variant-modeling.md)
- **The case study:** [`docs/case-study.md`](https://github.com/yenHunter/Sodai/blob/main/docs/case-study.md)

---

I'm **Firoz Ebna Jobaier**, a PHP and Laravel developer. Sodai is my open-source single-vendor
shop — storefront, admin panel, 505 tests — and the place where I work out how much structure
a feature actually needs. Find me on [GitHub](https://github.com/yenHunter) or
[LinkedIn](https://www.linkedin.com/in/firoz-ebna-jobaier).
