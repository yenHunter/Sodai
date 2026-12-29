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
            $total += Order::where('status', 'pending')->count();

            Order::where('status', 'pending')
                ->latest()
                ->limit(self::PER_SOURCE)
                ->get(['id', 'order_number', 'created_at'])
                ->each(function (Order $order) use ($items) {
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
            $total += Refund::where('status', 'pending')->count();

            Refund::where('status', 'pending')
                ->latest()
                ->limit(self::PER_SOURCE)
                ->get(['id', 'refund_number', 'amount', 'created_at'])
                ->each(function (Refund $refund) use ($items) {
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
            $total += Review::pending()->count();

            Review::pending()
                ->with(['user:id,name', 'product:id,name'])
                ->latest()
                ->limit(self::PER_SOURCE)
                ->get()
                ->each(function (Review $review) use ($items) {
                    $items->push([
                        'icon' => 'star',
                        'color' => 'info',
                        'title' => 'New review from '.($review->user?->name ?? 'a customer'),
                        'text' => 'Waiting for moderation on '.($review->product?->name ?? 'a product'),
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
