<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CartController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CmsPageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqCategoryController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OfferController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductCsvController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SystemLogController;
use App\Http\Controllers\Admin\SystemQueueController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Models\CmsPage;
use Illuminate\Support\Facades\Route;

// Guest
Route::middleware('guest:admin')->group(function () {
    Route::get('login', [AuthController::class, 'loginView'])->name('login.view');
    Route::post('login', [AuthController::class, 'loginAttempt'])->name('login.attempt');
    Route::get('forgot-password', [AuthController::class, 'forgotPasswordView'])->name('forgot-password.view');
    Route::post('forgot-password', [AuthController::class, 'forgotPasswordAttempt'])->name('forgot-password.attempt');
    Route::get('reset-password/{token}', [AuthController::class, 'resetPasswordView'])->name('reset-password.view');
    Route::post('reset-password', [AuthController::class, 'resetPasswordAttempt'])->name('reset-password.attempt');

    // Post-login TOTP challenge (admin is intentionally logged out here).
    Route::get('two-factor-challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [TwoFactorController::class, 'verifyChallenge'])
        ->name('two-factor.verify')
        ->middleware('throttle:5,5');
});

// Authenticated
Route::middleware(['auth.admin', 'prevent.back.history', 'demo.guard'])->group(function () {

    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('notifications/dismiss', [NotificationController::class, 'dismiss'])->name('notifications.dismiss');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Two-factor authentication management for the signed-in admin.
    Route::get('two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('two-factor', [TwoFactorController::class, 'enable'])->name('two-factor.enable')->middleware('throttle:10,1');
    Route::delete('two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable')->middleware('throttle:10,1');

    Route::prefix('ecommerce')->name('ecommerce.')->group(function () {
        // ── Categories: only roles with category permissions ──
        Route::middleware('permission:category.view')->prefix('categories')->name('category.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('/store', [CategoryController::class, 'store'])->name('store')->middleware('permission:category.create');
            Route::post('/{category}/update', [CategoryController::class, 'update'])->name('update')->middleware('permission:category.edit');
            Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy')->middleware('permission:category.delete');
            Route::delete('/', [CategoryController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:category.delete');
            Route::patch('/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:category.edit');
        });

        // ── Brands: only roles with brand permissions ──
        Route::middleware('permission:brand.view')->prefix('brands')->name('brand.')->group(function () {
            Route::get('/', [BrandController::class, 'index'])->name('index');
            Route::post('/store', [BrandController::class, 'store'])->name('store')->middleware('permission:brand.create');
            Route::post('/{brand}/update', [BrandController::class, 'update'])->name('update')->middleware('permission:brand.edit');
            Route::delete('/{brand}', [BrandController::class, 'destroy'])->name('destroy')->middleware('permission:brand.delete');
            Route::delete('/', [BrandController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:brand.delete');
            Route::patch('/{brand}/toggle-status', [BrandController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:brand.edit');
        });

        // — Products: only roles with product permissions —
        Route::middleware('permission:product.view')->prefix('products')->name('product.')->group(function () {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::get('/create', [ProductController::class, 'create'])->name('create');
            Route::post('/store', [ProductController::class, 'store'])->name('store')->middleware('permission:product.create');
            // Bulk destroy BEFORE /{product} wildcard — critical ordering
            Route::delete('/bulk-destroy', [ProductController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:product.delete');
            // Tag search BEFORE /{product} wildcard
            Route::get('/tags/search', [ProductController::class, 'searchTags'])->name('tags.search');
            // Product search for Select2 BEFORE /{product} wildcard
            Route::get('/search', [ProductController::class, 'search'])->name('search');
            // CSV bulk import/export BEFORE /{product} wildcard
            Route::get('/import-export', [ProductCsvController::class, 'index'])->name('import-export');
            Route::get('/export', [ProductCsvController::class, 'export'])->name('export');
            Route::get('/import-template', [ProductCsvController::class, 'template'])->name('import-template');
            Route::post('/import', [ProductCsvController::class, 'import'])->name('import')->middleware('permission:product.create');
            // Wildcard routes AFTER all static routes
            Route::get('/{product}', [ProductController::class, 'show'])->name('show');
            Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit')->middleware('permission:product.edit');
            Route::post('/{product}/update', [ProductController::class, 'update'])->name('update')->middleware('permission:product.edit');
            Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy')->middleware('permission:product.delete');
            Route::patch('/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:product.edit');
            Route::patch('/{product}/toggle-featured', [ProductController::class, 'toggleFeatured'])->name('toggle-featured')->middleware('permission:product.edit');
            // Image management AJAX endpoints
            Route::delete('/{product}/images/{image}', [ProductController::class, 'deleteImage'])->name('images.delete')->middleware('permission:product.edit');
            Route::patch('/{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])->name('images.set-primary')->middleware('permission:product.edit');
            Route::post('/{product}/images/reorder', [ProductController::class, 'reorderImages'])->name('images.reorder')->middleware('permission:product.edit');
            // Stock quick update
            Route::patch('/{product}/variants/{variant}/stock', [ProductController::class, 'updateStock'])->name('stock.update')->middleware('permission:product.edit');
            Route::get('/options/search', [ProductController::class, 'searchOptions'])->name('options.search');
        });

        // ── Orders ──
        Route::middleware('permission:order.view')->prefix('orders')->name('order.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::get('/create', [OrderController::class, 'create'])->name('create')->middleware('permission:order.create');
            Route::post('/store', [OrderController::class, 'store'])->name('store')->middleware('permission:order.create');

            // POS AJAX endpoints — must be BEFORE the {order} wildcard
            Route::get('/customers/search', [OrderController::class, 'searchCustomers'])->name('customers.search');
            Route::post('/customers/quick-create', [OrderController::class, 'quickCreateCustomer'])->name('customers.quick-create')->middleware('permission:order.create');
            Route::get('/customers/{customer}/address', [OrderController::class, 'getCustomerAddress'])->name('customers.address');
            Route::get('/products/search', [OrderController::class, 'searchProducts'])->name('products.search');
            // CSV export of the filtered index BEFORE the {order} wildcard
            Route::get('/export', [OrderController::class, 'export'])->name('export');

            Route::get('/preview-shipping', [OrderController::class, 'previewShippingCharge'])->name('preview-shipping');
            Route::get('/preview-tax', [OrderController::class, 'previewTax'])->name('preview-tax');
            Route::post('/apply-coupon', [OrderController::class, 'applyCoupon'])->name('apply-coupon');

            Route::get('/{order}', [OrderController::class, 'show'])->name('show');
            Route::get('/{order}/edit', [OrderController::class, 'edit'])->name('edit')->middleware('permission:order.edit');
            Route::post('/{order}/update', [OrderController::class, 'update'])->name('update')->middleware('permission:order.edit');
            Route::delete('/{order}', [OrderController::class, 'destroy'])->name('destroy')->middleware('permission:order.delete');

            Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])->name('status.update')->middleware('permission:order.update-status');
            Route::patch('/{order}/cancel', [OrderController::class, 'cancel'])->name('cancel')->middleware('permission:order.cancel');
        });

        // ── Customers ──
        Route::middleware('permission:customer.view')->prefix('customers')->name('customer.')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::post('/store', [CustomerController::class, 'store'])->name('store')->middleware('permission:customer.create');
            Route::post('/{customer}/update', [CustomerController::class, 'update'])->name('update')->middleware('permission:customer.edit');
            Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy')->middleware('permission:customer.delete');
            Route::delete('/', [CustomerController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:customer.delete');
            Route::patch('/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:customer.edit');
            Route::post('/{customer}/resend-set-password', [CustomerController::class, 'resendSetPassword'])->name('resend-set-password')->middleware('permission:customer.edit');
        });

        // ── Cart ──
        Route::middleware('permission:cart.view')->prefix('cart')->name('cart.')->group(function () {
            Route::get('/', [CartController::class, 'index'])->name('index');
            Route::get('/{cart}', [CartController::class, 'show'])->name('show');
            Route::delete('/{cart}', [CartController::class, 'destroy'])->name('destroy')->middleware('permission:cart.delete');
            Route::delete('/', [CartController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:cart.delete');
            Route::post('/{cart}/send-reminder', [CartController::class, 'sendReminder'])->name('send-reminder');
        });

        // ── Refunds ──
        Route::middleware('permission:refund.view')->prefix('refunds')->name('refund.')->group(function () {
            Route::get('/', [RefundController::class, 'index'])->name('index');
            Route::post('/store', [RefundController::class, 'store'])->name('store')->middleware('permission:refund.create');
            Route::post('/{refund}/update', [RefundController::class, 'update'])->name('update')->middleware('permission:refund.edit');
            Route::delete('/{refund}', [RefundController::class, 'destroy'])->name('destroy')->middleware('permission:refund.delete');
            Route::delete('/', [RefundController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:refund.delete');
            Route::patch('/{refund}/approve', [RefundController::class, 'approve'])->name('approve')->middleware('permission:refund.approve');
            Route::patch('/{refund}/reject', [RefundController::class, 'reject'])->name('reject')->middleware('permission:refund.approve');
        });

        // ── Attributes ──
        Route::middleware('permission:attribute.view')->prefix('attributes')->name('attribute.')->group(function () {
            Route::get('/', [AttributeController::class, 'index'])->name('index');
            Route::post('/{attribute}/update', [AttributeController::class, 'update'])->name('update')->middleware('permission:attribute.edit');
            Route::patch('/{attribute}/toggle-status', [AttributeController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:attribute.edit');
        });

        // ── Reviews ──
        Route::middleware('permission:review.view')->prefix('reviews')->name('review.')->group(function () {
            Route::get('/', [ReviewController::class, 'index'])->name('index');
            Route::patch('/{review}/approve', [ReviewController::class, 'approve'])->name('approve')->middleware('permission:review.approve');
            Route::patch('/{review}/reject', [ReviewController::class, 'reject'])->name('reject')->middleware('permission:review.approve');
            Route::delete('/{review}', [ReviewController::class, 'destroy'])->name('destroy')->middleware('permission:review.delete');
            Route::delete('/', [ReviewController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:review.delete');
        });

        // ── Coupons: only roles with coupon permissions ──
        Route::middleware('permission:coupon.view')->prefix('coupons')->name('coupon.')->group(function () {
            Route::get('/', [CouponController::class, 'index'])->name('index');
            Route::post('/store', [CouponController::class, 'store'])->name('store')->middleware('permission:coupon.create');
            Route::post('/{coupon}/update', [CouponController::class, 'update'])->name('update')->middleware('permission:coupon.edit');
            Route::delete('/{coupon}', [CouponController::class, 'destroy'])->name('destroy')->middleware('permission:coupon.delete');
            Route::delete('/', [CouponController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:coupon.delete');
            Route::patch('/{coupon}/toggle-status', [CouponController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:coupon.edit');
        });
    });

    Route::prefix('cms')->name('cms.')->group(function () {
        // ── Banners: only roles with banner permissions ──
        Route::middleware('permission:banner.view')->prefix('banners')->name('banner.')->group(function () {
            Route::get('/', [BannerController::class, 'index'])->name('index');
            Route::post('/store', [BannerController::class, 'store'])->name('store')->middleware('permission:banner.create');
            Route::post('/{banner}/update', [BannerController::class, 'update'])->name('update')->middleware('permission:banner.edit');
            Route::delete('/{banner}', [BannerController::class, 'destroy'])->name('destroy')->middleware('permission:banner.delete');
            Route::delete('/', [BannerController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:banner.delete');
            Route::patch('/{banner}/toggle-status', [BannerController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:banner.edit');
        });

        // ── Offers: only roles with offer permissions ──
        Route::middleware('permission:offer.view')->prefix('offers')->name('offer.')->group(function () {
            Route::get('/', [OfferController::class, 'index'])->name('index');
            Route::post('/store', [OfferController::class, 'store'])->name('store')->middleware('permission:offer.create');
            Route::post('/{offer}/update', [OfferController::class, 'update'])->name('update')->middleware('permission:offer.edit');
            Route::delete('/{offer}', [OfferController::class, 'destroy'])->name('destroy')->middleware('permission:offer.delete');
            Route::delete('/', [OfferController::class, 'bulkDestroy'])->name('bulk-destroy')->middleware('permission:offer.delete');
            Route::patch('/{offer}/toggle-status', [OfferController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:offer.edit');
        });

        // ── CMS Static Pages: only roles with cms permissions ──
        Route::middleware('permission:cms.view')->prefix('pages')->name('pages.')->group(function () {
            Route::get('/', [CmsPageController::class, 'index'])->name('index');
            Route::get('/{slug}/edit', [CmsPageController::class, 'edit'])->name('edit')->whereIn('slug', CmsPage::SLUGS);
            Route::post('/{slug}/update', [CmsPageController::class, 'update'])->name('update')->middleware('permission:cms.edit')->whereIn('slug', CmsPage::SLUGS);
        });

        // ── FAQs: category + FAQ management under one index page ──
        Route::middleware('permission:faq.view')->prefix('faq')->name('faq.')->group(function () {
            Route::get('/', [FaqCategoryController::class, 'index'])->name('index');

            // Categories
            Route::post('/categories', [FaqCategoryController::class, 'store'])->name('categories.store')->middleware('permission:faq.create');
            Route::post('/categories/{faq_category}', [FaqCategoryController::class, 'update'])->name('categories.update')->middleware('permission:faq.edit');
            Route::delete('/categories/{faq_category}', [FaqCategoryController::class, 'destroy'])->name('categories.destroy')->middleware('permission:faq.delete');
            Route::patch('/categories/{faq_category}/toggle-status', [FaqCategoryController::class, 'toggleStatus'])->name('categories.toggle-status')->middleware('permission:faq.edit');

            // FAQs
            Route::post('/items', [FaqController::class, 'store'])->name('items.store')->middleware('permission:faq.create');
            Route::post('/items/{faq}', [FaqController::class, 'update'])->name('items.update')->middleware('permission:faq.edit');
            Route::delete('/items/{faq}', [FaqController::class, 'destroy'])->name('items.destroy')->middleware('permission:faq.delete');
            Route::delete('/items', [FaqController::class, 'bulkDestroy'])->name('items.bulk-destroy')->middleware('permission:faq.delete');
            Route::patch('/items/{faq}/toggle-status', [FaqController::class, 'toggleStatus'])->name('items.toggle-status')->middleware('permission:faq.edit');
        });
    });

    // ── Reports: read-only analytics, view permission gates everything ──
    Route::middleware('permission:report.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/sales-by-date', [ReportController::class, 'salesByDate'])->name('sales-by-date');
        Route::get('/sales-by-date/export', [ReportController::class, 'exportSalesByDate'])->name('sales-by-date.export');
        Route::get('/top-products', [ReportController::class, 'topProducts'])->name('top-products');
        Route::get('/top-products/export', [ReportController::class, 'exportTopProducts'])->name('top-products.export');
        Route::get('/low-stock', [ReportController::class, 'lowStock'])->name('low-stock');
    });

    // ── Settings / Configuration ──
    Route::middleware('permission:setting.view')->prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');

        Route::get('/company', [SettingController::class, 'company'])->name('company');
        Route::post('/company', [SettingController::class, 'updateCompany'])->name('company.update')->middleware('permission:setting.edit');

        Route::get('/design', [SettingController::class, 'design'])->name('design');
        Route::post('/design', [SettingController::class, 'updateDesign'])->name('design.update')->middleware('permission:setting.edit');

        Route::get('/shipping', [SettingController::class, 'shipping'])->name('shipping');
        Route::post('/shipping', [SettingController::class, 'updateShipping'])->name('shipping.update')->middleware('permission:setting.edit');

        Route::get('/payment', [SettingController::class, 'payment'])->name('payment');
        Route::post('/payment', [SettingController::class, 'updatePayment'])->name('payment.update')->middleware('permission:setting.edit');

        Route::get('/inventory', [SettingController::class, 'inventory'])->name('inventory');
        Route::post('/inventory', [SettingController::class, 'updateInventory'])->name('inventory.update')->middleware('permission:setting.edit');

        Route::get('/invoice', [SettingController::class, 'invoice'])->name('invoice');
        Route::post('/invoice', [SettingController::class, 'updateInvoice'])->name('invoice.update')->middleware('permission:setting.edit');

        Route::get('/order', [SettingController::class, 'orderSettings'])->name('order');
        Route::post('/order', [SettingController::class, 'updateOrderSettings'])->name('order.update')->middleware('permission:setting.edit');

        Route::get('/tax', [SettingController::class, 'tax'])->name('tax');
        Route::post('/tax', [SettingController::class, 'updateTax'])->name('tax.update')->middleware('permission:setting.edit');

        Route::get('/notification', [SettingController::class, 'notification'])->name('notification');
        Route::post('/notification', [SettingController::class, 'updateNotification'])->name('notification.update')->middleware('permission:setting.edit');

        Route::get('/marketing', [SettingController::class, 'marketing'])->name('marketing');
        Route::post('/marketing', [SettingController::class, 'updateMarketing'])->name('marketing.update')->middleware('permission:setting.edit');
    });

    // ── System: operational tools, reached through `system.view` (super-admin only) ──
    Route::middleware('permission:system.view')->prefix('system')->name('system.')->group(function () {
        Route::get('queued-jobs', [SystemQueueController::class, 'index'])->name('queued-jobs.index');
        Route::get('logs', [SystemLogController::class, 'index'])->name('logs.index');
        Route::get('failed-jobs', [SystemQueueController::class, 'failed'])->name('failed-jobs.index');
        Route::post('failed-jobs/bulk-retry', [SystemQueueController::class, 'bulkRetry'])
            ->name('failed-jobs.bulk-retry');
        Route::post('failed-jobs/{uuid}/retry', [SystemQueueController::class, 'retry'])
            ->name('failed-jobs.retry');
    });

    // ── Admin Management: super-admin only ──
    Route::prefix('users')->name('users.')->group(function () {
        // ── Own Profile: static paths MUST come before {admin} wildcard routes below ──
        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [ProfileController::class, 'show'])->name('show');
            Route::get('/edit', [ProfileController::class, 'edit'])->name('edit');
            Route::post('/update', [ProfileController::class, 'update'])->name('update');
            Route::post('/password', [ProfileController::class, 'updatePassword'])->name('password');
            Route::post('/avatar/remove', [ProfileController::class, 'removeAvatar'])->name('avatar.remove');
        });

        Route::middleware('permission:admin.view')->group(function () {
            Route::get('/', [AdminController::class, 'index'])->name('index');
            Route::post('/store', [AdminController::class, 'store'])->name('store')->middleware('permission:admin.create');
            Route::post('/{admin}/update', [AdminController::class, 'update'])->name('update')->middleware('permission:admin.edit');
            Route::delete('/{admin}', [AdminController::class, 'destroy'])->name('destroy')->middleware('permission:admin.delete');
            Route::patch('/{admin}/toggle-status', [AdminController::class, 'toggleStatus'])->name('toggle-status')->middleware('permission:admin.edit');
        });

        // ── Role & Permission Management: super-admin only ──
        Route::middleware('permission:role.view')->group(function () {
            Route::prefix('roles')->name('roles.')->group(function () {
                Route::get('/', [RoleController::class, 'index'])->name('index');
                Route::post('/store', [RoleController::class, 'store'])->name('store')->middleware('permission:role.create');
                Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit')->middleware('permission:role.edit');
                Route::post('/{role}/update', [RoleController::class, 'update'])->name('update')->middleware('permission:role.edit');
                Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy')->middleware('permission:role.delete');
            });

            Route::get('/permissions', [RoleController::class, 'permissions'])->name('permissions.index');
        });
    });
});
