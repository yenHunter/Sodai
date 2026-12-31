<?php

namespace App\Providers;

use App\Listeners\SendQueueBusyAlert;
use App\Support\DemoEnvironment;
use App\View\Composers\CartComposer;
use App\View\Composers\StorefrontNavComposer;
use App\View\Composers\TopbarNotificationComposer;
use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // A demo deployment must never deliver real email, whatever the .env
        // says. See config/demo.php and docs/demo-mode.md.
        DemoEnvironment::enforce();

        // ─────────────────────────────────────────────
        // CUSTOM BLADE DIRECTIVES FOR ADMIN PERMISSIONS
        // ─────────────────────────────────────────────

        // @admincan('permission.name')
        Blade::directive('admincan', function ($permission) {
            return "<?php if(auth('admin')->check() && auth('admin')->user()->can({$permission})): ?>";
        });

        // @endadmincan
        Blade::directive('endadmincan', function () {
            return '<?php endif; ?>';
        });

        // @admincanany(['perm1', 'perm2'])
        Blade::directive('admincanany', function ($permissions) {
            return "<?php if(auth('admin')->check() && auth('admin')->user()->canAny({$permissions})): ?>";
        });

        // @endadmincanany
        Blade::directive('endadmincanany', function () {
            return '<?php endif; ?>';
        });

        // @adminrole('role-name')
        Blade::directive('adminrole', function ($role) {
            return "<?php if(auth('admin')->check() && auth('admin')->user()->hasRole({$role})): ?>";
        });

        // @endadminrole
        Blade::directive('endadminrole', function () {
            return '<?php endif; ?>';
        });

        View::composer(['visitor.include.header', 'visitor.pages.cart'], CartComposer::class);
        View::composer('admin.include.partials.topbar', TopbarNotificationComposer::class);
        View::composer(
            ['visitor.include.header', 'visitor.include.category-sidebar'],
            StorefrontNavComposer::class
        );

        // The scheduled queue:monitor command emits this when a queue exceeds
        // its threshold; the listener emails the store notification address.
        Event::listen(QueueBusy::class, SendQueueBusyAlert::class);
    }
}
