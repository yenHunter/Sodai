@extends('admin.include.vertical', ['title' => 'Dashboard'])

@section('content')
    @include('admin.include.partials.page-title', ['subtitle' => 'Overview', 'title' => 'Dashboard'])

    <div class="row row-cols-xxl-4 row-cols-md-2 row-cols-1">
        @admincan('order.view')
            <div class="col">
                <a class="card h-100 text-reset text-decoration-none" href="{{ route('admin.ecommerce.order.index') }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                <span class="avatar-title bg-primary-subtle text-primary rounded-circle fs-24">
                                    <i data-lucide="shopping-cart"></i>
                                </span>
                            </div>
                            <div class="text-end">
                                <h4 class="mb-1 fw-semibold">Orders</h4>
                                <p class="mb-0 text-muted fs-xs">Review, update and refund orders</p>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endadmincan
        @admincan('product.view')
            <div class="col">
                <a class="card h-100 text-reset text-decoration-none" href="{{ route('admin.ecommerce.product.index') }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                <span class="avatar-title bg-success-subtle text-success rounded-circle fs-24">
                                    <i data-lucide="package"></i>
                                </span>
                            </div>
                            <div class="text-end">
                                <h4 class="mb-1 fw-semibold">Products</h4>
                                <p class="mb-0 text-muted fs-xs">Catalog, variants and stock</p>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endadmincan
        @admincan('customer.view')
            <div class="col">
                <a class="card h-100 text-reset text-decoration-none" href="{{ route('admin.ecommerce.customer.index') }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                <span class="avatar-title bg-info-subtle text-info rounded-circle fs-24">
                                    <i data-lucide="users"></i>
                                </span>
                            </div>
                            <div class="text-end">
                                <h4 class="mb-1 fw-semibold">Customers</h4>
                                <p class="mb-0 text-muted fs-xs">Accounts, addresses and orders</p>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endadmincan
        @admincan('report.view')
            <div class="col">
                <a class="card h-100 text-reset text-decoration-none" href="{{ route('admin.reports.index') }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="avatar fs-60 avatar-img-size flex-shrink-0">
                                <span class="avatar-title bg-warning-subtle text-warning rounded-circle fs-24">
                                    <i data-lucide="chart-line"></i>
                                </span>
                            </div>
                            <div class="text-end">
                                <h4 class="mb-1 fw-semibold">Reports</h4>
                                <p class="mb-0 text-muted fs-xs">Sales, top products and low stock</p>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endadmincan
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title mb-2">This page is deliberately thin</h4>
                    <p class="text-muted mb-0">
                        It used to show a template's demo storefront — invented sales totals, orders and
                        inventory that belonged to no shop. The real numbers are computed on demand in
                        <a href="{{ route('admin.reports.index') }}">Reports</a>; KPI widgets for this page
                        are still on the roadmap.
                    </p>
                </div>
            </div>
        </div>
    </div>

    @include('admin.include.partials.footer-scripts')
@endsection
