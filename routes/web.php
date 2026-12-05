<?php

use App\Http\Controllers\Visitor\AuthController;
use Illuminate\Support\Facades\Route;

// ── Email Verification (public — customer has no session until verified) ──
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware('signed')
    ->name('verification.verify');

Route::get('/email/verify', [AuthController::class, 'verificationNotice'])
    ->name('verification.notice');

Route::post('/email/verify/resend', [AuthController::class, 'resendVerificationEmail'])
    ->name('verification.send');

Route::get('about', function () {
    return view('visitor.pages.about');
})->name('visitor.about');

Route::get('/widgets', function () {
    return view('admin.widgets');
});

Route::get('/configuration', function () {
    return view('admin.settings.configuration.index');
});

Route::get('/index', function () {
    return view('admin.index');
});

Route::get('/landing', function () {
    return view('admin.landing');
});

Route::get('/auth/lock-screen', function () {
    return view('admin.auth.lock-screen');
});

Route::get('/auth/sign-in', function () {
    return view('admin.auth.sign-in');
});

Route::get('/auth/new-pass', function () {
    return view('admin.auth.new-pass');
});

Route::get('/auth/delete-account', function () {
    return view('admin.auth.delete-account');
});

Route::get('/auth/sign-up', function () {
    return view('admin.auth.sign-up');
});

Route::get('/auth/reset-pass', function () {
    return view('admin.auth.reset-pass');
});

Route::get('/auth/success-mail', function () {
    return view('admin.auth.success-mail');
});

Route::get('/auth/two-factor', function () {
    return view('admin.auth.two-factor');
});

Route::get('/auth/login-pin', function () {
    return view('admin.auth.login-pin');
});

Route::get('/form/wizard', function () {
    return view('admin.form.wizard');
});

Route::get('/form/fileuploads', function () {
    return view('admin.form.fileuploads');
});

Route::get('/form/validation', function () {
    return view('admin.form.validation');
});

Route::get('/form/elements', function () {
    return view('admin.form.elements');
});

Route::get('/form/text-editors', function () {
    return view('admin.form.text-editors');
});

Route::get('/form/layout', function () {
    return view('admin.form.layout');
});

Route::get('/form/select', function () {
    return view('admin.form.select');
});

Route::get('/form/other-plugin', function () {
    return view('admin.form.other-plugin');
});

Route::get('/form/pickers', function () {
    return view('admin.form.pickers');
});

Route::get('/form/range-slider', function () {
    return view('admin.form.range-slider');
});

Route::get('/dashboard/projects', function () {
    return view('admin.dashboard.projects');
});

Route::get('/error/400', function () {
    return view('admin.error.400');
});

Route::get('/error/500', function () {
    return view('admin.error.500');
});

Route::get('/error/408', function () {
    return view('admin.error.408');
});

Route::get('/error/404', function () {
    return view('admin.error.404');
});

Route::get('/error/401', function () {
    return view('admin.error.401');
});

Route::get('/error/maintenance', function () {
    return view('admin.error.maintenance');
});

Route::get('/error/403', function () {
    return view('admin.error.403');
});

Route::get('/icons/flags', function () {
    return view('admin.icons.flags');
});

Route::get('/icons/tabler', function () {
    return view('admin.icons.tabler');
});

Route::get('/icons/lucide', function () {
    return view('admin.icons.lucide');
});

Route::get('/auth-split/lock-screen', function () {
    return view('admin.auth-split.lock-screen');
});

Route::get('/auth-split/sign-in', function () {
    return view('admin.auth-split.sign-in');
});

Route::get('/auth-split/new-pass', function () {
    return view('admin.auth-split.new-pass');
});

Route::get('/auth-split/delete-account', function () {
    return view('admin.auth-split.delete-account');
});

Route::get('/auth-split/sign-up', function () {
    return view('admin.auth-split.sign-up');
});

Route::get('/auth-split/reset-pass', function () {
    return view('admin.auth-split.reset-pass');
});

Route::get('/auth-split/success-mail', function () {
    return view('admin.auth-split.success-mail');
});

Route::get('/auth-split/two-factor', function () {
    return view('admin.auth-split.two-factor');
});

Route::get('/auth-split/login-pin', function () {
    return view('admin.auth-split.login-pin');
});

Route::get('/pages/search-results', function () {
    return view('admin.pages.search-results');
});

Route::get('/pages/coming-soon', function () {
    return view('admin.pages.coming-soon');
});

Route::get('/pages/pricing', function () {
    return view('admin.pages.pricing');
});

Route::get('/pages/faq', function () {
    return view('admin.pages.faq');
});

Route::get('/pages/terms-conditions', function () {
    return view('admin.pages.terms-conditions');
});

Route::get('/pages/timeline', function () {
    return view('admin.pages.timeline');
});

Route::get('/pages/empty', function () {
    return view('admin.pages.empty');
});

Route::get('/pages/privacy-policy', function () {
    return view('admin.pages.privacy-policy');
});

Route::get('/maps/leaflet', function () {
    return view('admin.maps.leaflet');
});

Route::get('/maps/vector', function () {
    return view('admin.maps.vector');
});

Route::get('/plugins/sortable', function () {
    return view('admin.plugins.sortable');
});

Route::get('/plugins/pdf-viewer', function () {
    return view('admin.plugins.pdf-viewer');
});

Route::get('/plugins/tree-view', function () {
    return view('admin.plugins.tree-view');
});

Route::get('/plugins/i18', function () {
    return view('admin.plugins.i18');
});

Route::get('/plugins/tour', function () {
    return view('admin.plugins.tour');
});

Route::get('/plugins/sweet-alerts', function () {
    return view('admin.plugins.sweet-alerts');
});

Route::get('/plugins/pass-meter', function () {
    return view('admin.plugins.pass-meter');
});

Route::get('/plugins/clipboard', function () {
    return view('admin.plugins.clipboard');
});

Route::get('/plugins/video-player', function () {
    return view('admin.plugins.video-player');
});

Route::get('/plugins/animation', function () {
    return view('admin.plugins.animation');
});

Route::get('/charts/apex/heatmap', function () {
    return view('admin.charts.apex.heatmap');
});

Route::get('/charts/apex/bar', function () {
    return view('admin.charts.apex.bar');
});

Route::get('/charts/apex/boxplot', function () {
    return view('admin.charts.apex.boxplot');
});

Route::get('/charts/apex/column', function () {
    return view('admin.charts.apex.column');
});

Route::get('/charts/apex/sparklines', function () {
    return view('admin.charts.apex.sparklines');
});

Route::get('/charts/apex/area', function () {
    return view('admin.charts.apex.area');
});

Route::get('/charts/apex/radialbar', function () {
    return view('admin.charts.apex.radialbar');
});

Route::get('/charts/apex/scatter', function () {
    return view('admin.charts.apex.scatter');
});

Route::get('/charts/apex/funnel', function () {
    return view('admin.charts.apex.funnel');
});

Route::get('/charts/apex/candlestick', function () {
    return view('admin.charts.apex.candlestick');
});

Route::get('/charts/apex/slope', function () {
    return view('admin.charts.apex.slope');
});

Route::get('/charts/apex/mixed', function () {
    return view('admin.charts.apex.mixed');
});

Route::get('/charts/apex/bubble', function () {
    return view('admin.charts.apex.bubble');
});

Route::get('/charts/apex/polar-area', function () {
    return view('admin.charts.apex.polar-area');
});

Route::get('/charts/apex/radar', function () {
    return view('admin.charts.apex.radar');
});

Route::get('/charts/apex/treemap', function () {
    return view('admin.charts.apex.treemap');
});

Route::get('/charts/apex/line', function () {
    return view('admin.charts.apex.line');
});

Route::get('/charts/apex/timeline', function () {
    return view('admin.charts.apex.timeline');
});

Route::get('/charts/apex/pie', function () {
    return view('admin.charts.apex.pie');
});

Route::get('/charts/apex/range', function () {
    return view('admin.charts.apex.range');
});

Route::get('/charts/chartjs/bar', function () {
    return view('admin.charts.chartjs.bar');
});

Route::get('/charts/chartjs/area', function () {
    return view('admin.charts.chartjs.area');
});

Route::get('/charts/chartjs/other', function () {
    return view('admin.charts.chartjs.other');
});

Route::get('/charts/chartjs/line', function () {
    return view('admin.charts.chartjs.line');
});
