@extends('admin.include.vertical', ['title' => 'Dashboard'])

@section('content')
    @include('admin.include.partials.page-title', ['subtitle' => 'Overview', 'title' => 'Dashboard'])

    {{-- ═══════════════════════════════════════════
         KEY NUMBERS
    ═══════════════════════════════════════════ --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xxl-4">
        @admincan('report.view')
            <div class="col">
                <a class="card card-h-100 text-reset text-decoration-none"
                    href="{{ route('admin.reports.sales-by-date') }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
                            <h3 class="mb-0">{{ money($summary['revenue_30d']) }}</h3>
                            <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                <span class="avatar-title bg-success-subtle text-success rounded-circle fs-24">
                                    <i data-lucide="banknote"></i>
                                </span>
                            </div>
                        </div>
                        <p class="mb-1 text-uppercase fs-xs fw-bold">Revenue (30 days)</p>
                        <p class="mb-0 text-muted fs-xs">
                            {{ $summary['orders_30d'] }} order{{ $summary['orders_30d'] === 1 ? '' : 's' }}
                            · {{ $summary['items_30d'] }} item{{ $summary['items_30d'] === 1 ? '' : 's' }} sold
                        </p>
                    </div>
                </a>
            </div>
        @endadmincan
        @admincan('order.view')
            <div class="col">
                <a class="card card-h-100 text-reset text-decoration-none"
                    href="{{ route('admin.ecommerce.order.index') }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
                            <h3 class="mb-0">{{ $orderStats['total'] }}</h3>
                            <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                <span class="avatar-title bg-primary-subtle text-primary rounded-circle fs-24">
                                    <i data-lucide="shopping-cart"></i>
                                </span>
                            </div>
                        </div>
                        <p class="mb-1 text-uppercase fs-xs fw-bold">Orders</p>
                        <p class="mb-0 text-muted fs-xs">
                            {{ $orderStats['pending'] }} pending · {{ $orderStats['completed'] }} delivered
                        </p>
                    </div>
                </a>
            </div>
        @endadmincan
        @admincan('customer.view')
            <div class="col">
                <a class="card card-h-100 text-reset text-decoration-none"
                    href="{{ route('admin.ecommerce.customer.index') }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
                            <h3 class="mb-0">{{ $customerCount }}</h3>
                            <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                <span class="avatar-title bg-info-subtle text-info rounded-circle fs-24">
                                    <i data-lucide="users"></i>
                                </span>
                            </div>
                        </div>
                        <p class="mb-1 text-uppercase fs-xs fw-bold">Customers</p>
                        <p class="mb-0 text-muted fs-xs">Registered customer accounts</p>
                    </div>
                </a>
            </div>
        @endadmincan
        @admincan('report.view')
            <div class="col">
                <a class="card card-h-100 text-reset text-decoration-none"
                    href="{{ route('admin.reports.low-stock') }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
                            <h3 class="mb-0">{{ $summary['low_stock_count'] }}</h3>
                            <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                <span class="avatar-title bg-danger-subtle text-danger rounded-circle fs-24">
                                    <i data-lucide="package-x"></i>
                                </span>
                            </div>
                        </div>
                        <p class="mb-1 text-uppercase fs-xs fw-bold">Low / out of stock</p>
                        <p class="mb-0 text-muted fs-xs">Active variants at or below threshold</p>
                    </div>
                </a>
            </div>
        @endadmincan
    </div>

    {{-- ═══════════════════════════════════════════
         NEEDS ATTENTION
    ═══════════════════════════════════════════ --}}
    @admincanany(['order.view', 'review.view', 'refund.view'])
        <div class="row row-cols-1 row-cols-md-3">
            @admincan('order.view')
                <div class="col">
                    <a class="card card-h-100 text-reset text-decoration-none"
                        href="{{ route('admin.ecommerce.order.index', ['status' => 'pending']) }}">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                    <span class="avatar-title bg-warning-subtle text-warning rounded-circle fs-24">
                                        <i data-lucide="hourglass"></i>
                                    </span>
                                </div>
                                <div>
                                    <h4 class="mb-1 fw-semibold">{{ $orderStats['pending'] }} pending order{{ $orderStats['pending'] === 1 ? '' : 's' }}</h4>
                                    <p class="mb-0 text-muted fs-xs">Waiting for confirmation or processing</p>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endadmincan
            @admincan('review.view')
                <div class="col">
                    <a class="card card-h-100 text-reset text-decoration-none"
                        href="{{ route('admin.ecommerce.review.index', ['status' => 'pending']) }}">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                    <span class="avatar-title bg-secondary-subtle text-secondary rounded-circle fs-24">
                                        <i data-lucide="star"></i>
                                    </span>
                                </div>
                                <div>
                                    <h4 class="mb-1 fw-semibold">{{ $reviewStats['pending'] }} review{{ $reviewStats['pending'] === 1 ? '' : 's' }} to moderate</h4>
                                    <p class="mb-0 text-muted fs-xs">{{ $reviewStats['approved'] }} approved so far</p>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endadmincan
            @admincan('refund.view')
                <div class="col">
                    <a class="card card-h-100 text-reset text-decoration-none"
                        href="{{ route('admin.ecommerce.refund.index', ['status' => 'pending']) }}">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                    <span class="avatar-title bg-danger-subtle text-danger rounded-circle fs-24">
                                        <i data-lucide="rotate-ccw"></i>
                                    </span>
                                </div>
                                <div>
                                    <h4 class="mb-1 fw-semibold">{{ $refundStats['pending'] }} refund{{ $refundStats['pending'] === 1 ? '' : 's' }} to review</h4>
                                    <p class="mb-0 text-muted fs-xs">{{ $refundStats['total'] }} request{{ $refundStats['total'] === 1 ? '' : 's' }} in total</p>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endadmincan
        </div>
    @endadmincanany

    {{-- ═══════════════════════════════════════════
         REVENUE TREND + TOP PRODUCTS (30 DAYS)
    ═══════════════════════════════════════════ --}}
    @admincan('report.view')
        <div class="row">
            <div class="col-xxl-8">
                <div class="card">
                    <div class="card-header justify-content-between align-items-center border-dashed">
                        <div>
                            <h4 class="card-title mb-0">Revenue trend</h4>
                            <p class="text-muted fs-xs mb-0">{{ $revenueTrend['from'] }} to {{ $revenueTrend['to'] }}</p>
                        </div>
                        <a class="btn btn-sm btn-light" href="{{ route('admin.reports.sales-by-date') }}">Full report</a>
                    </div>
                    <div class="card-body">
                        <div id="dashboardRevenueChart"
                            data-labels="{{ json_encode($revenueTrend['labels']) }}"
                            data-revenue="{{ json_encode($revenueTrend['revenue']) }}"
                            data-currency="{{ currency_symbol() }}">
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xxl-4">
                <div class="card">
                    <div class="card-header justify-content-between align-items-center border-dashed">
                        <h4 class="card-title mb-0">Top products</h4>
                        <a class="link-primary fs-xs" href="{{ route('admin.reports.top-products') }}">View all</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-custom table-centered table-hover w-100 mb-0">
                                <thead class="bg-light align-middle bg-opacity-25 thead-sm">
                                    <tr class="text-uppercase fs-xxs">
                                        <th>Product</th>
                                        <th class="text-center">Sold</th>
                                        <th class="text-end">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($topProducts as $item)
                                        <tr>
                                            <td>
                                                <span class="fw-semibold">{{ $item->product_name }}</span>
                                                @if ($item->variant_options)
                                                    <span class="text-muted fs-xs d-block">{{ $item->variant_options }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center"><span class="badge badge-soft-primary">{{ $item->quantity }}</span></td>
                                            <td class="text-end">{{ money($item->revenue) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">No product sales in the last 30 days.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endadmincan

    {{-- ═══════════════════════════════════════════
         RECENT ORDERS + LOW STOCK
    ═══════════════════════════════════════════ --}}
    @admincanany(['order.view', 'report.view'])
        <div class="row">
            @admincan('order.view')
                <div class="col-xxl-7">
                    <div class="card">
                        <div class="card-header justify-content-between align-items-center border-dashed">
                            <h4 class="card-title mb-0">Recent orders</h4>
                            <a class="link-primary fs-xs" href="{{ route('admin.ecommerce.order.index') }}">View all orders</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-centered table-hover w-100 mb-0">
                                    <thead class="bg-light align-middle bg-opacity-25 thead-sm">
                                        <tr class="text-uppercase fs-xxs">
                                            <th>Order #</th>
                                            <th>Customer</th>
                                            <th>Date</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($recentOrders as $order)
                                            <tr>
                                                <td class="text-nowrap">
                                                    <a class="link-reset fw-semibold"
                                                        href="{{ route('admin.ecommerce.order.show', $order) }}">
                                                        #{{ $order->order_number }}
                                                    </a>
                                                </td>
                                                <td>
                                                    <span class="text-nowrap fs-sm">{{ $order->user?->name ?? '—' }}</span>
                                                    <span class="text-muted fs-xs d-block text-nowrap">{{ $order->shipping_email }}</span>
                                                </td>
                                                <td class="text-nowrap">
                                                    {{ $order->created_at->format('d M, Y') }}
                                                    <small class="text-muted d-block">{{ $order->created_at->format('h:i A') }}</small>
                                                </td>
                                                <td class="text-nowrap">{{ money($order->total_amount) }}</td>
                                                <td class="text-nowrap">
                                                    <span class="badge {{ $order->status_badge_class }} fs-xxs">{{ ucfirst($order->status) }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">No orders yet.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endadmincan
            @admincan('report.view')
                <div class="col-xxl-5">
                    <div class="card">
                        <div class="card-header justify-content-between align-items-center border-dashed">
                            <h4 class="card-title mb-0">Low stock</h4>
                            <a class="link-primary fs-xs" href="{{ route('admin.reports.low-stock') }}">View all</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-centered table-hover w-100 mb-0">
                                    <thead class="bg-light align-middle bg-opacity-25 thead-sm">
                                        <tr class="text-uppercase fs-xxs">
                                            <th>Product</th>
                                            <th class="text-center">Stock</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($lowStock as $row)
                                            <tr>
                                                <td>
                                                    <a class="link-reset fw-semibold"
                                                        href="{{ route('admin.ecommerce.product.show', $row['product']) }}">
                                                        {{ $row['product']->name }}
                                                    </a>
                                                    @if ($row['variant']->options_label)
                                                        <span class="text-muted fs-xs d-block">{{ $row['variant']->options_label }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge {{ $row['is_out_of_stock'] ? 'badge-soft-danger' : 'badge-soft-warning' }}">
                                                        {{ $row['stock_quantity'] }}
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    @if ($row['is_out_of_stock'])
                                                        <span class="text-danger fw-semibold fs-xs">Out of stock</span>
                                                    @else
                                                        <span class="text-warning fw-semibold fs-xs">Low stock</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-4">
                                                    All variants are sufficiently stocked.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endadmincan
        </div>
    @endadmincanany

    @include('admin.include.partials.footer-scripts')
@endsection

@section('scripts')
    @vite(['resources/js/pages/admin-main-dashboard.js'])
@endsection
