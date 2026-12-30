<?php

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds the admin topbar notification list from pending work relevant to the
 * signed-in admin's role and permitted by their permissions. Each admin also
 * has their own dismissed state, so hiding an item does not hide it from
 * other admins.
 *
 * Each source runs one query: a window count gives the full pending total
 * while the same query returns only the latest few rows to show.
 */
class TopbarNotificationService
{
    public const PER_SOURCE = 5;

    public const MAX_ITEMS = 8;

    /** Seeded roles that own each notification type. Permissions are checked too. */
    private const SOURCES = [
        'order' => [
            'permissions' => ['order.view'],
            'roles' => ['super-admin', 'manager', 'order-manager'],
        ],
        'refund' => [
            'permissions' => ['refund.view'],
            'roles' => ['super-admin', 'manager'],
        ],
        'review' => [
            'permissions' => ['review.view'],
            'roles' => ['super-admin', 'manager', 'support'],
        ],
        'low_stock' => [
            'permissions' => ['report.view', 'product.view'],
            'roles' => ['super-admin', 'manager'],
        ],
        'failed_job' => [
            'permissions' => ['system.view'],
            'roles' => ['super-admin'],
        ],
    ];

    /** Roles shipped by the seeder. Any other role is a custom role. */
    private const SEEDED_ROLES = [
        'super-admin',
        'manager',
        'order-manager',
        'content-editor',
        'support',
    ];

    /**
     * @return array{items: Collection<int, array<string, mixed>>, total: int}
     */
    public function forAdmin(Admin $admin): array
    {
        $items = collect();
        $total = 0;
        $roles = $admin->getRoleNames()->all();

        if ($this->canReceive($admin, $roles, 'order')) {
            $orders = $this->orderQuery($admin)
                ->select(['orders.id', 'orders.order_number', 'orders.created_at'])
                ->selectRaw('COUNT(*) OVER () as pending_total')
                ->orderByDesc('orders.created_at')
                ->limit(self::PER_SOURCE)
                ->get();

            $total += (int) ($orders->first()->pending_total ?? 0);

            $orders->each(function (Order $order) use ($items) {
                $items->push([
                    'type' => 'order',
                    'id' => $order->id,
                    'icon' => 'shopping-cart',
                    'color' => 'success',
                    'title' => 'New order #'.$order->order_number,
                    'text' => 'Waiting for confirmation',
                    'url' => route('admin.ecommerce.order.show', $order),
                    'time' => $order->created_at,
                ]);
            });
        }

        if ($this->canReceive($admin, $roles, 'refund')) {
            $refunds = $this->refundQuery($admin)
                ->select(['refunds.id', 'refunds.refund_number', 'refunds.amount', 'refunds.created_at'])
                ->selectRaw('COUNT(*) OVER () as pending_total')
                ->orderByDesc('refunds.created_at')
                ->limit(self::PER_SOURCE)
                ->get();

            $total += (int) ($refunds->first()->pending_total ?? 0);

            $refunds->each(function (Refund $refund) use ($items) {
                $items->push([
                    'type' => 'refund',
                    'id' => $refund->id,
                    'icon' => 'rotate-ccw',
                    'color' => 'warning',
                    'title' => 'Refund #'.$refund->refund_number,
                    'text' => 'Pending review for '.money($refund->amount),
                    'url' => route('admin.ecommerce.refund.index'),
                    'time' => $refund->created_at,
                ]);
            });
        }

        if ($this->canReceive($admin, $roles, 'review')) {
            $reviews = $this->reviewQuery($admin)
                ->select([
                    'reviews.id',
                    'reviews.created_at',
                    'users.name as reviewer_name',
                    'products.name as product_name',
                ])
                ->selectRaw('COUNT(*) OVER () as pending_total')
                ->orderByDesc('reviews.created_at')
                ->limit(self::PER_SOURCE)
                ->get();

            $total += (int) ($reviews->first()->pending_total ?? 0);

            $reviews->each(function (Review $review) use ($items) {
                $items->push([
                    'type' => 'review',
                    'id' => $review->id,
                    'icon' => 'star',
                    'color' => 'info',
                    'title' => 'New review from '.($review->reviewer_name ?? 'a customer'),
                    'text' => 'Waiting for moderation on '.($review->product_name ?? 'a product'),
                    'url' => route('admin.ecommerce.review.index'),
                    'time' => $review->created_at,
                ]);
            });
        }

        if ($this->canReceive($admin, $roles, 'low_stock')) {
            $lowStock = $this->lowStockQuery($admin)
                ->select([
                    'product_variants.id',
                    'product_variants.product_id',
                    'product_variants.stock_quantity',
                    'product_variants.updated_at',
                    'product_variants.created_at',
                    'products.name as product_name',
                ])
                ->selectRaw('COUNT(*) OVER () as pending_total')
                ->orderBy('product_variants.stock_quantity')
                ->limit(self::PER_SOURCE)
                ->get();

            $total += (int) ($lowStock->first()->pending_total ?? 0);

            $lowStock->each(function (ProductVariant $variant) use ($items) {
                $stock = (int) $variant->stock_quantity;

                $items->push([
                    'type' => 'low_stock',
                    'id' => $variant->id,
                    'icon' => 'triangle-alert',
                    'color' => $stock <= 0 ? 'danger' : 'warning',
                    'title' => 'Low stock: '.$variant->product_name,
                    'text' => $stock <= 0 ? 'Out of stock' : $stock.' left in stock',
                    'url' => route('admin.ecommerce.product.show', $variant->product_id),
                    'time' => $variant->updated_at ?? $variant->created_at,
                ]);
            });
        }

        if ($this->canReceive($admin, $roles, 'failed_job')) {
            $failedJobs = $this->failedJobQuery($admin)
                ->select(['failed_jobs.id', 'failed_jobs.queue', 'failed_jobs.payload', 'failed_jobs.failed_at'])
                ->selectRaw('COUNT(*) OVER () as pending_total')
                ->orderByDesc('failed_jobs.failed_at')
                ->orderByDesc('failed_jobs.id')
                ->limit(self::PER_SOURCE)
                ->get();

            $total += (int) ($failedJobs->first()->pending_total ?? 0);

            $failedJobs->each(function (object $job) use ($items) {
                $payload = json_decode((string) $job->payload, true);
                $class = is_array($payload) ? ($payload['displayName'] ?? $payload['job'] ?? null) : null;
                $name = is_string($class) && trim($class) !== ''
                    ? class_basename(trim($class))
                    : 'Unknown job';
                $queue = trim((string) $job->queue) ?: 'default';

                $items->push([
                    'type' => 'failed_job',
                    'id' => $job->id,
                    'icon' => 'triangle-alert',
                    'color' => 'danger',
                    'title' => 'Failed job: '.$name,
                    'text' => 'Queue: '.$queue,
                    'url' => route('admin.system.queued-jobs.index', ['tab' => 'failed']),
                    'time' => Carbon::parse($job->failed_at),
                ]);
            });
        }

        return [
            'items' => $items->sortByDesc('time')->take(self::MAX_ITEMS)->values(),
            'total' => $total,
        ];
    }

    /**
     * Dismiss every pending item the admin can currently receive, so the
     * topbar list and badge clear for this admin only. New items that arrive
     * later are not affected. Returns the number of items dismissed.
     */
    public function dismissAll(Admin $admin): int
    {
        $roles = $admin->getRoleNames()->all();
        $now = now();
        $rows = [];

        $sources = [
            'order' => fn () => $this->orderQuery($admin)->pluck('orders.id'),
            'refund' => fn () => $this->refundQuery($admin)->pluck('refunds.id'),
            'review' => fn () => $this->reviewQuery($admin)->pluck('reviews.id'),
            'low_stock' => fn () => $this->lowStockQuery($admin)->pluck('product_variants.id'),
            'failed_job' => fn () => $this->failedJobQuery($admin)->pluck('failed_jobs.id'),
        ];

        foreach ($sources as $type => $ids) {
            if (! $this->canReceive($admin, $roles, $type)) {
                continue;
            }

            foreach ($ids() as $id) {
                $rows[] = [
                    'admin_id' => $admin->id,
                    'notification_type' => $type,
                    'notification_id' => $id,
                    'dismissed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('admin_notification_dismissals')->insertOrIgnore($chunk);
        }

        return count($rows);
    }

    private function orderQuery(Admin $admin): Builder
    {
        $query = Order::where('status', 'pending');
        $this->excludeDismissed($query, $admin, 'order', 'orders.id');

        return $query;
    }

    private function refundQuery(Admin $admin): Builder
    {
        $query = Refund::where('status', 'pending');
        $this->excludeDismissed($query, $admin, 'refund', 'refunds.id');

        return $query;
    }

    private function reviewQuery(Admin $admin): Builder
    {
        $query = Review::query()
            ->where('reviews.status', 'pending')
            ->leftJoin('users', function ($join) {
                $join->on('users.id', '=', 'reviews.user_id')
                    ->whereNull('users.deleted_at');
            })
            ->leftJoin('products', function ($join) {
                $join->on('products.id', '=', 'reviews.product_id')
                    ->whereNull('products.deleted_at');
            });
        $this->excludeDismissed($query, $admin, 'review', 'reviews.id');

        return $query;
    }

    private function lowStockQuery(Admin $admin): Builder
    {
        $query = ProductVariant::query()
            ->join('products', function ($join) {
                $join->on('products.id', '=', 'product_variants.product_id')
                    ->where('products.is_active', true)
                    ->whereNull('products.deleted_at');
            })
            ->where('product_variants.is_active', true)
            ->where(function ($query) {
                $query->where('product_variants.stock_quantity', '<=', 0)
                    ->orWhere(function ($low) {
                        $low->where('product_variants.stock_quantity', '>', 0)
                            ->whereColumn('product_variants.stock_quantity', '<=', 'product_variants.low_stock_threshold');
                    });
            });
        $this->excludeDismissed($query, $admin, 'low_stock', 'product_variants.id');

        return $query;
    }

    private function failedJobQuery(Admin $admin): QueryBuilder
    {
        $query = DB::table('failed_jobs');
        $this->excludeDismissed($query, $admin, 'failed_job', 'failed_jobs.id');

        return $query;
    }

    /**
     * Every source permission is required. A seeded role must be listed for
     * the source; a custom role is allowed by its permissions.
     *
     * @param  list<string>  $roles
     */
    private function canReceive(Admin $admin, array $roles, string $source): bool
    {
        foreach (self::SOURCES[$source]['permissions'] as $permission) {
            if (! $admin->can($permission)) {
                return false;
            }
        }

        foreach ($roles as $role) {
            if (in_array($role, self::SOURCES[$source]['roles'], true)) {
                return true;
            }

            if (! in_array($role, self::SEEDED_ROLES, true)) {
                return true;
            }
        }

        return false;
    }

    private function excludeDismissed(Builder|QueryBuilder $query, Admin $admin, string $type, string $idColumn): void
    {
        $query->whereNotExists(function ($sub) use ($admin, $type, $idColumn) {
            $sub->selectRaw('1')
                ->from('admin_notification_dismissals')
                ->whereColumn('admin_notification_dismissals.notification_id', $idColumn)
                ->where('admin_notification_dismissals.admin_id', $admin->id)
                ->where('admin_notification_dismissals.notification_type', $type)
                ->whereNotNull('admin_notification_dismissals.dismissed_at');
        });
    }
}
