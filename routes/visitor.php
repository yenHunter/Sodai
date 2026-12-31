<?php

use App\Http\Controllers\Visitor\AccountController;
use App\Http\Controllers\Visitor\AddressController;
use App\Http\Controllers\Visitor\AuthController;
use App\Http\Controllers\Visitor\CartController;
use App\Http\Controllers\Visitor\CheckoutController;
use App\Http\Controllers\Visitor\CmsPageController;
use App\Http\Controllers\Visitor\ContactController;
use App\Http\Controllers\Visitor\FaqController;
use App\Http\Controllers\Visitor\HomeController;
use App\Http\Controllers\Visitor\OrderConfirmController;
use App\Http\Controllers\Visitor\OrderController;
use App\Http\Controllers\Visitor\ProductController;
use App\Http\Controllers\Visitor\ReviewController;
use App\Http\Controllers\Visitor\TrackOrderController;
use App\Http\Controllers\Visitor\WishlistController;
use Illuminate\Support\Facades\Route;

// ── Landing Page ──
Route::get('/', [HomeController::class, 'index'])->name('index');
Route::get('about', [HomeController::class, 'about'])->name('about');
Route::get('offers', [HomeController::class, 'offer'])->name('offers');
Route::get('faq', [FaqController::class, 'index'])->name('faq');

// ── Contact (public form; throttled because every submission sends mail) ──
Route::get('contact', [ContactController::class, 'index'])->name('contact');
Route::post('contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:5,1');

// ── Product Catalog (public) ──
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/category/{category:slug}', [ProductController::class, 'byCategory'])->name('products.category');

// ── Checkout (guest or authenticated, gated by allow_guest_checkout setting) ──
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
// Throttled: order placement and especially coupon validation are
// brute-force targets (coupon code enumeration).
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->middleware('throttle:20,1');
Route::post('/checkout/apply-coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.apply-coupon')->middleware('throttle:20,1');
Route::get('/order-confirm', [OrderConfirmController::class, 'show'])->name('order-confirm');

// ── Order Tracking (public; the order number + checkout email are the secret) ──
Route::get('/track-order', [TrackOrderController::class, 'index'])->name('track-order');
Route::post('/track-order', [TrackOrderController::class, 'lookup'])
    ->name('track-order.lookup')
    ->middleware('throttle:10,1');

// ── CMS Static Pages (public) ──
Route::get('/privacy-policy', [CmsPageController::class, 'show'])->name('privacy-policy')->defaults('slug', 'privacy-policy');
Route::get('/terms-conditions', [CmsPageController::class, 'show'])->name('terms-conditions')->defaults('slug', 'terms-conditions');
Route::get('/shipping-policy', [CmsPageController::class, 'show'])->name('shipping-policy')->defaults('slug', 'shipping-policy');
Route::get('/return-refund-policy', [CmsPageController::class, 'show'])->name('return-refund-policy')->defaults('slug', 'return-refund-policy');

// ── Cart (guest or authenticated — uses session_id for guests) ──
Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/add', [CartController::class, 'add'])->name('add')->middleware('throttle:60,1');
    Route::patch('/{cartItem}', [CartController::class, 'update'])->name('update')->middleware('throttle:60,1');
    Route::delete('/{cartItem}', [CartController::class, 'destroy'])->name('destroy')->middleware('throttle:60,1');
});

// ── Guest Only ──
Route::middleware('guest:customer')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.attempt')->middleware('throttle:10,1');

    Route::get('/forgot-password', [AuthController::class, 'forgotPasswordView'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgotPasswordAttempt'])->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'resetPasswordView'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPasswordAttempt'])->name('password.update')->middleware('throttle:10,1');
});

// ── Authenticated Customer ──
Route::middleware('auth.customer')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', [AccountController::class, 'show'])->name('show');
        Route::post('/update', [AccountController::class, 'update'])->name('update');
        Route::post('/password', [AccountController::class, 'updatePassword'])->name('password');
        Route::post('/avatar/remove', [AccountController::class, 'removeAvatar'])->name('avatar.remove');

        Route::prefix('addresses')->name('addresses.')->group(function () {
            Route::get('/', [AddressController::class, 'index'])->name('index');
            Route::post('/store', [AddressController::class, 'store'])->name('store')->middleware('throttle:30,1');
            Route::post('/{address}/update', [AddressController::class, 'update'])->name('update')->middleware('throttle:30,1');
            Route::delete('/{address}', [AddressController::class, 'destroy'])->name('destroy')->middleware('throttle:30,1');
            Route::patch('/{address}/set-default', [AddressController::class, 'setDefault'])->name('set-default')->middleware('throttle:30,1');
        });

        Route::prefix('orders')->name('orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');

            // Static path BEFORE the {order} wildcard.
            Route::post('/{order}/cancel', [OrderController::class, 'cancel'])->name('cancel');

            Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        });

        Route::prefix('wishlist')->name('wishlist.')->group(function () {
            Route::get('/', [WishlistController::class, 'index'])->name('index');
            Route::post('/{product}/toggle', [WishlistController::class, 'toggle'])->name('toggle')->middleware('throttle:30,1');
            Route::delete('/{product}', [WishlistController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('cart')->name('cart.')->group(function () {
            Route::get('/', [CartController::class, 'index'])->name('index');
            Route::post('/add', [CartController::class, 'add'])->name('add');
            Route::patch('/{cartItem}', [CartController::class, 'update'])->name('update');
            Route::delete('/{cartItem}', [CartController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('reviews')->name('reviews.')->group(function () {
            Route::get('/', [ReviewController::class, 'index'])->name('index');
            Route::post('/store', [ReviewController::class, 'store'])->name('store')->middleware('throttle:10,1');
            Route::post('/{review}/update', [ReviewController::class, 'update'])->name('update')->middleware('throttle:10,1');
            Route::delete('/{review}', [ReviewController::class, 'destroy'])->name('destroy')->middleware('throttle:10,1');
        });
    });
});

// ── Set Password (admin-created account bootstrap; token itself is the auth, no guest gate needed) ──
Route::get('/set-password/{token}', [AuthController::class, 'setPasswordView'])->name('set-password.view');
Route::post('/set-password', [AuthController::class, 'setPasswordAttempt'])->name('set-password.attempt')->middleware('throttle:10,1');
