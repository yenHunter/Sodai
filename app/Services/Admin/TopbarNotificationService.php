<?php

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Refund;
use App\Models\Review;
use Illuminate\Support\Collection;

/**
 * Builds the admin topbar notification list from pending work the signed-in
 * admin is allowed to see. No new table is needed: every item links to an
 * existing screen that still needs action.
 *
 * Each source runs one query: a window count gives the full pending total
 * while the same query returns only the latest few rows to show.
 */
class TopbarNotificationService
{
    public const PER_SOURCE = 5;

    public const MAX_ITEMS = 8;

    /**
     * @return array{items: Collection<int, array<string, mixed>>, total: int}
     */
    public function forAdmin(Admin $admin): array
    {
        $items = collect();
        $total = 0;

        if ($admin->can('order.view')) {
            $orders = Order::where('status', 'pending')
                ->select(['id', 'order_number', 'created_at'])
                ->selectRaw('COUNT(*) OVER () as pending_total')
                ->orderByDesc('created_at')
                ->limit(self::PER_SOURCE)
                ->get();

            $total += (int) ($orders->first()->pending_total ?? 0);

            $orders->each(function (Order $order) use ($items) {
                $items->push([
                    'icon' => 'shopping-cart',
                    'color' => 'success',
                    'title' => 'New order #'.$order->order_number,
                    'text' => 'Waiting for confirmation',
                    'url' => route('admin.ecommerce.order.show', $order),
                    'time' => $order->created_at,
                ]);
            });
        }

        if ($admin->can('refund.view')) {
            $refunds = Refund::where('status', 'pending')
                ->select(['id', 'refund_number', 'amount', 'created_at'])
                ->selectRaw('COUNT(*) OVER () as pending_total')
                ->orderByDesc('created_at')
                ->limit(self::PER_SOURCE)
                ->get();

            $total += (int) ($refunds->first()->pending_total ?? 0);

            $refunds->each(function (Refund $refund) use ($items) {
                $items->push([
                    'icon' => 'rotate-ccw',
                    'color' => 'warning',
                    'title' => 'Refund #'.$refund->refund_number,
                    'text' => 'Pending review for '.money($refund->amount),
                    'url' => route('admin.ecommerce.refund.index'),
                    'time' => $refund->created_at,
                ]);
            });
        }

        if ($admin->can('review.view')) {
            $reviews = Review::query()
                ->where('reviews.status', 'pending')
                ->leftJoin('users', function ($join) {
                    $join->on('users.id', '=', 'reviews.user_id')
                        ->whereNull('users.deleted_at');
                })
                ->leftJoin('products', function ($join) {
                    $join->on('products.id', '=', 'reviews.product_id')
                        ->whereNull('products.deleted_at');
                })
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
                    'icon' => 'star',
                    'color' => 'info',
                    'title' => 'New review from '.($review->reviewer_name ?? 'a customer'),
                    'text' => 'Waiting for moderation on '.($review->product_name ?? 'a product'),
                    'url' => route('admin.ecommerce.review.index'),
                    'time' => $review->created_at,
                ]);
            });
        }

        return [
            'items' => $items->sortByDesc('time')->take(self::MAX_ITEMS)->values(),
            'total' => $total,
        ];
    }
}
