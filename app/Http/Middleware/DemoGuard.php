<?php

namespace App\Http\Middleware;

use App\Support\DemoEnvironment;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a public demo's admin panel explorable without letting a visitor
 * destroy it.
 *
 * The demo admin is a super admin — visitors are meant to see roles, settings
 * and reports — so the restriction cannot be a permission: it has to be a
 * rule about what a write may do. Deletes are refused outright, and the
 * handful of writes that reshape the demo (settings, roles, the shared
 * account, CMS pages, CSV import) are refused by route name. Everything else
 * still works, which is the part worth showing: editing products, moving an
 * order through its statuses, approving a review.
 *
 * Writes are also capped per IP so a script cannot churn the catalog even
 * within those limits. With demo mode off this middleware does nothing.
 */
class DemoGuard
{
    /**
     * Writes a demo visitor may read but not perform. Matched against the
     * route name, so a wildcard covers the whole settings screens.
     */
    private const READ_ONLY_ROUTES = [
        'admin.settings.*',
        'admin.users.roles.*',
        'admin.users.store',
        'admin.users.update',
        'admin.users.toggle-status',
        'admin.users.profile.update',
        'admin.users.profile.password',
        'admin.users.profile.avatar.remove',
        'admin.two-factor.enable',
        'admin.two-factor.disable',
        'admin.ecommerce.product.import',
        'admin.cms.pages.update',
        'admin.system.failed-jobs.retry',
        'admin.system.failed-jobs.bulk-retry',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! DemoEnvironment::enabled() || $request->isMethodSafe()) {
            return $next($request);
        }

        if ($this->isLocked($request)) {
            return $this->refuse(
                $request,
                'This is a public demo, so deleting records and changing shared settings, roles or the demo account is disabled. Editing products and orders still works.',
                403,
            );
        }

        $key = 'demo-writes:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, DemoEnvironment::writeLimit())) {
            return $this->refuse(
                $request,
                'That is a lot of changes in a minute. Give it a moment and try again.',
                429,
            );
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }

    private function isLocked(Request $request): bool
    {
        if ($request->isMethod('DELETE')) {
            return true;
        }

        $name = $request->route()?->getName();

        if ($name === null) {
            return false;
        }

        foreach (self::READ_ONLY_ROUTES as $pattern) {
            if (Str::is($pattern, $name)) {
                return true;
            }
        }

        return false;
    }

    private function refuse(Request $request, string $message, int $status): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->with('error', $message);
    }
}
