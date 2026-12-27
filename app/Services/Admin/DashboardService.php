<?php

namespace App\Services\Admin;

use App\Models\Admin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Collects every number the admin dashboard shows in one pass.
 *
 * The permission checks here match the @admincan blocks in the view, so an
 * admin only pays for the queries of cards they can see. Each source is read
 * once: the 30-day sales rows feed the revenue trend and the revenue, order
 * and item cards; the top-products list also gives the best seller; and the
 * low-stock list gives both its count and the preview rows.
 */
class DashboardService
{
    /** Days covered by the revenue trend, the summary cards and top products. */
    public const TREND_DAYS = 30;

    public const RECENT_ORDERS = 6;

    public const TOP_PRODUCTS = 5;

    public const LOW_STOCK_PREVIEW = 5;

    public function __construct(
        private OrderService $orderService,
        private ReviewService $reviewService,
        private RefundService $refundService,
        private ReportService $reportService,
        private CustomerService $customerService,
    ) {}

    /**
     * Data for the dashboard view. Keys for widgets the admin cannot see are
     * null or empty, and their queries never run.
     *
     * @return array{
     *     orderStats: ?array,
     *     reviewStats: ?array,
     *     refundStats: ?array,
     *     summary: ?array,
     *     customerCount: ?int,
     *     recentOrders: Collection,
     *     topProducts: Collection,
     *     lowStock: Collection,
     *     revenueTrend: ?array
     * }
     */
    public function getData(Admin $admin): array
    {
        $canViewOrders = $admin->can('order.view');

        $data = [
            'orderStats' => $canViewOrders ? $this->orderService->getOrderStats() : null,
            'reviewStats' => $admin->can('review.view') ? $this->reviewService->getReviewStats() : null,
            'refundStats' => $admin->can('refund.view') ? $this->refundService->getRefundStats() : null,
            'customerCount' => $admin->can('customer.view') ? $this->customerService->getCustomerCount() : null,
            'recentOrders' => $canViewOrders
                ? $this->orderService->getRecentOrders(self::RECENT_ORDERS)
                : collect(),
            'summary' => null,
            'topProducts' => collect(),
            'lowStock' => collect(),
            'revenueTrend' => null,
        ];

        if ($admin->can('report.view')) {
            $data = array_merge($data, $this->getReportData());
        }

        return $data;
    }

    /**
     * Data for the report-gated widgets, read from a single 30-day window.
     *
     * @return array{summary: array, topProducts: Collection, lowStock: Collection, revenueTrend: array}
     */
    private function getReportData(): array
    {
        $from = now()->subDays(self::TREND_DAYS - 1)->toDateString();
        $to = now()->toDateString();

        $sales = $this->reportService->getSalesByDate($from, $to);
        $topProducts = $this->reportService->getTopProducts($from, $to, self::TOP_PRODUCTS);
        $lowStock = $this->reportService->getLowStockVariants();

        $bestSeller = $topProducts->first();

        return [
            'summary' => [
                'revenue_30d' => (float) $sales->sum('revenue'),
                'orders_30d' => (int) $sales->sum('orders_count'),
                'items_30d' => (int) $sales->sum('items_sold'),
                'low_stock_count' => $lowStock->count(),
                'best_seller_name' => $bestSeller?->product_name,
                'best_seller_qty' => (int) ($bestSeller->quantity ?? 0),
            ],
            'topProducts' => $topProducts,
            'lowStock' => $lowStock->take(self::LOW_STOCK_PREVIEW)->values(),
            'revenueTrend' => [
                'from' => $from,
                'to' => $to,
                'labels' => $sales->map(fn (array $day) => Carbon::parse($day['date'])->format('d M'))->values()->all(),
                'revenue' => $sales->map(fn (array $day) => round((float) $day['revenue'], 2))->values()->all(),
            ],
        ];
    }
}
