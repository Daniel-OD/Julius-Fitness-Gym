<?php

use App\Http\Controllers\Auth\GithubAuthController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Member\AuthController as MemberAuthController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\ForgotPasswordController;
use App\Http\Controllers\Member\InvoiceController as MemberInvoiceController;
use App\Http\Controllers\Member\MemberClassController;
use App\Http\Controllers\Member\MemberFitnessController;
use App\Http\Controllers\Member\MemberShopController;
use App\Http\Controllers\Member\PasswordController as MemberPasswordController;
use App\Http\Controllers\Member\QrController as MemberQrController;
use App\Http\Controllers\Member\SetPasswordController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberImportDownloadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicLocaleController;
use App\Http\Controllers\Reception\ReceptionScanController;
use App\Http\Controllers\StaffCheckinController;
use Illuminate\Support\Facades\Route;

// Legacy Breeze login URL — staff use /staff/login (Filament).
Route::get('/login', fn () => abort(404));
Route::post('/login', fn () => abort(404));

// Undocumented developer-only login — not linked from any UI, see GithubAuthController.
Route::middleware('throttle:10,1')->group(function (): void {
    Route::get('/auth/github/redirect', [GithubAuthController::class, 'redirect']);
    Route::get('/auth/github/callback', [GithubAuthController::class, 'callback']);
});

Route::get('/', HomeController::class)->name('home');
Route::get('/locale/{locale}', PublicLocaleController::class)->name('public.locale');

// Public check-in routes (no auth — used by QR scanners and member phones)
Route::get('/checkin/{qrToken}', [CheckinController::class, 'scan'])
    ->name('checkin.scan')
    ->middleware('throttle:60,1');
Route::post('/checkin/{qrToken}/checkout', [CheckinController::class, 'checkout'])
    ->name('checkin.checkout')
    ->middleware('throttle:60,1');

// Staff attendance QR: the owner must be signed in, and only a POST records.
Route::middleware(['auth', 'module:hr', 'throttle:60,1'])->group(function (): void {
    Route::get('/staff/checkin/{token}', [StaffCheckinController::class, 'show'])
        ->name('staff.checkin.scan');
    Route::post('/staff/checkin/{token}', [StaffCheckinController::class, 'store'])
        ->name('staff.checkin.store');
    Route::post('/staff/checkin/{token}/checkout', [StaffCheckinController::class, 'checkout'])
        ->name('staff.checkin.checkout');
});

// Front-desk scanning panel (staff only — webcam + jsQR)
Route::middleware(['auth', 'can:viewAny,App\Models\CheckIn'])
    ->prefix('reception')
    ->name('reception.')
    ->group(function (): void {
        Route::get('/scan', [ReceptionScanController::class, 'index'])->name('scan');
        Route::post('/scan', [ReceptionScanController::class, 'store'])
            ->middleware('throttle:120,1')
            ->name('scan.store');
    });

Route::prefix('member')->group(function (): void {
    Route::middleware('guest:member')->group(function (): void {
        Route::get('login', [MemberAuthController::class, 'showLogin'])->name('member.login');
        Route::post('login', [MemberAuthController::class, 'login']);

        Route::get('set-password', [SetPasswordController::class, 'create'])->name('member.set-password');
        Route::post('set-password', [SetPasswordController::class, 'send'])
            ->middleware('throttle:6,1')
            ->name('member.set-password.send');
        Route::middleware(['signed:relative', 'throttle:12,1'])->group(function (): void {
            Route::get('set-password/{member}', [SetPasswordController::class, 'edit'])->name('member.set-password.confirm');
            Route::post('set-password/{member}', [SetPasswordController::class, 'store'])->name('member.set-password.store');
        });

        Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('member.password.request');
        Route::post('forgot-password', [ForgotPasswordController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('member.password.email');
        Route::middleware(['signed:relative', 'throttle:12,1'])->group(function (): void {
            Route::get('reset-password/{member}', [ForgotPasswordController::class, 'edit'])->name('member.password.reset');
            Route::post('reset-password/{member}', [ForgotPasswordController::class, 'update'])->name('member.password.reset.store');
        });
    });

    Route::post('logout', [MemberAuthController::class, 'logout'])
        ->middleware('member.auth')
        ->name('member.logout');

    Route::middleware(['member.auth', 'member.verified'])->group(function (): void {
        Route::get('dashboard', [MemberDashboardController::class, 'index'])->name('member.dashboard');
        Route::get('qr', [MemberQrController::class, 'show'])->name('member.qr.show');
        Route::get('qr/download', [MemberQrController::class, 'download'])->name('member.qr.download');
        Route::get('invoices/{invoice}/pdf', [MemberInvoiceController::class, 'pdf'])->name('member.invoices.pdf');
        Route::middleware('module:shop')->group(function (): void {
            Route::get('shop', [MemberShopController::class, 'index'])->name('member.shop.index');
            Route::post('shop/cart', [MemberShopController::class, 'addToCart'])->name('member.shop.cart.add');
            Route::delete('shop/cart/{productId}', [MemberShopController::class, 'removeFromCart'])->name('member.shop.cart.remove');
            Route::post('shop/checkout', [MemberShopController::class, 'checkout'])->name('member.shop.checkout');
            Route::get('shop/orders', [MemberShopController::class, 'orders'])->name('member.shop.orders');
        });
        Route::middleware('module:classes')->group(function (): void {
            Route::get('classes', [MemberClassController::class, 'index'])->name('member.classes.index');
            Route::post('classes/book', [MemberClassController::class, 'book'])->name('member.classes.book');
            Route::delete('classes/bookings/{booking}', [MemberClassController::class, 'cancel'])->name('member.classes.cancel');
            Route::get('classes/my-bookings', [MemberClassController::class, 'myBookings'])->name('member.classes.my-bookings');
        });
        Route::middleware('module:fitness')->group(function (): void {
            Route::get('fitness/workout', [MemberFitnessController::class, 'workoutPlan'])->name('member.fitness.workout-plan');
            Route::post('fitness/workout/log', [MemberFitnessController::class, 'logWorkout'])->name('member.fitness.workout.log');
            Route::get('fitness/nutrition', [MemberFitnessController::class, 'nutritionPlan'])->name('member.fitness.nutrition-plan');
            Route::get('fitness/food-log', [MemberFitnessController::class, 'foodLog'])->name('member.fitness.food-log');
            Route::post('fitness/food-log', [MemberFitnessController::class, 'storeFoodLog'])->name('member.fitness.food-log.store');
        });
        Route::get('password', [MemberPasswordController::class, 'edit'])->name('member.password.edit');
        Route::put('password', [MemberPasswordController::class, 'update'])->name('member.password.update');
    });
});

Route::get('/dashboard', function () {
    return redirect(auth()->user()->defaultDashboardUrl());
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified', 'dashboard.access:client'])
    ->prefix('client')
    ->name('client.')
    ->group(function (): void {
        Route::get('/', [ClientPortalController::class, 'index'])->name('dashboard');
        Route::get('/qr', [ClientPortalController::class, 'qr'])->name('qr');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('members/import/template', [MemberImportDownloadController::class, 'template'])
        ->name('members.import.template');
    Route::get('members/import/errors/{token}', [MemberImportDownloadController::class, 'errorReport'])
        ->name('members.import.errors');

    Route::get('members/{member}/qr', [MemberController::class, 'qr'])->can('view', 'member')->name('web.members.qr');
    Route::get('members/{member}/qr/download', [MemberController::class, 'qrDownload'])->can('view', 'member')->name('web.members.qr.download');

    Route::get('invoices/{invoice}/preview', [InvoiceController::class, 'preview'])->name('invoices.preview');
    Route::get('invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('invoices.download');
});

require __DIR__.'/auth.php';
require __DIR__.'/member.php';
