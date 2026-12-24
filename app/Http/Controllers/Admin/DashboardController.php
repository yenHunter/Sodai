<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\CustomerService;
use App\Services\Admin\OrderService;
use App\Services\Admin\RefundService;
use App\Services\Admin\ReportService;
use App\Services\Admin\ReviewService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /** Days covered by the revenue trend and the report summary. */
    private const TREND_DAYS = 30;

    private const RECENT_ORDERS = 6;

    private const TOP_PRODUCTS = 5;

    private const LOW_STOCK_PREVIEW = 5;

    public function __construct(
        private OrderService $orderService,
        private ReviewService $reviewService,
        private RefundService $refundService,
        private ReportService $reportService,
        private CustomerService $customerService,
    ) {}

    public function index()
    {
        $admin = Auth::guard('admin')->user();

        $from = now()->subDays(self::TREND_DAYS - 1)->toDateString();
        $to = now()->toDateString();

        $sales = $this->reportService->getSalesByDate($from, $to);

        return view('admin.main.index', [
            'admin' => $admin,
            'orderStats' => $this->orderService->getOrderStats(),
            'reviewStats' => $this->reviewService->getReviewStats(),
            'refundStats' => $this->refundService->getRefundStats(),
            'summary' => $this->reportService->getIndexSummary(),
            'customerCount' => $this->customerService->getCustomerCount(),
            'recentOrders' => $this->orderService->getRecentOrders(self::RECENT_ORDERS),
            'topProducts' => $this->reportService->getTopProducts($from, $to, self::TOP_PRODUCTS),
            'lowStock' => $this->reportService->getLowStockVariants()->take(self::LOW_STOCK_PREVIEW)->values(),
            'revenueTrend' => [
                'from' => $from,
                'to' => $to,
                'labels' => $sales->map(fn (array $day) => Carbon::parse($day['date'])->format('d M'))->values()->all(),
                'revenue' => $sales->map(fn (array $day) => round((float) $day['revenue'], 2))->values()->all(),
            ],
        ]);
    }
}
