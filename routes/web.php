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
