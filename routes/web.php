<?php

use App\Http\Controllers\Auth\GithubAuthController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\Member\AuthController as MemberAuthController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\DataController as MemberDataController;
use App\Http\Controllers\Member\ForgotPasswordController;
use App\Http\Controllers\Member\InvoiceController as MemberInvoiceController;
use App\Http\Controllers\Member\PasswordController as MemberPasswordController;
use App\Http\Controllers\Member\PrivacyConsentController;
use App\Http\Controllers\Member\QrController as MemberQrController;
use App\Http\Controllers\Member\SetPasswordController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberImportDownloadController;
use App\Http\Controllers\MemberPhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicLocaleController;
use App\Http\Controllers\Reception\DeskScanController;
use App\Http\Controllers\Reception\KioskSetupController;
use App\Http\Controllers\Reception\ReceptionScanController;
use App\Http\Controllers\StaffAppController;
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
Route::view('/confidentialitate', 'privacy')->name('privacy');
Route::get('/sitemap.xml', fn () => response()
    ->view('sitemap', ['urls' => [route('home'), route('privacy')]])
    ->header('Content-Type', 'application/xml'))->name('sitemap');
Route::get('/locale/{locale}', PublicLocaleController::class)->name('public.locale');

// Where the installed staff app opens (public/staff.webmanifest).
Route::get('/echipa', StaffAppController::class)->name('staff.app');

// Signed, expiring links to member photos (no extension in the path, so PHP serves them).
Route::get('/member-photo', MemberPhotoController::class)
    ->name('member-photos.show')
    ->middleware('signed:relative');

// Public check-in routes (no auth — used by QR scanners and member phones)
Route::get('/checkin/{qrToken}', [CheckinController::class, 'scan'])
    ->name('checkin.scan')
    ->middleware('throttle:60,1');
Route::post('/checkin/{qrToken}/checkout', [CheckinController::class, 'checkout'])
    ->name('checkin.checkout')
    ->middleware('throttle:60,1');

// Front-desk scanning panel (staff only — webcam + jsQR)
Route::middleware(['auth', 'can:viewAny,App\Models\CheckIn'])
    ->prefix('reception')
    ->name('reception.')
    ->group(function (): void {
        Route::get('/scan', [ReceptionScanController::class, 'index'])->name('scan');
        Route::post('/scan', [ReceptionScanController::class, 'store'])
            ->middleware('throttle:120,1')
            ->name('scan.store');

        // The USB reader, listened for on every staff page.
        Route::post('/desk-scan', DeskScanController::class)
            ->middleware('throttle:120,1')
            ->name('desk-scan');

        Route::get('/kiosk', [KioskSetupController::class, 'show'])->name('kiosk');
        Route::post('/kiosk', [KioskSetupController::class, 'activate'])->name('kiosk.activate');
        Route::delete('/kiosk', [KioskSetupController::class, 'deactivate'])->name('kiosk.deactivate');
    });

// Self-service screen next to the QR reader. No account: only the activated device.
Route::get('/kiosk', [KioskController::class, 'show'])->name('kiosk.show');
Route::post('/kiosk/scan', [KioskController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('kiosk.scan');

Route::prefix('member')->group(function (): void {
    Route::middleware('guest:member')->group(function (): void {
        Route::get('login', [MemberAuthController::class, 'showLogin'])->name('member.login');
        Route::post('login', [MemberAuthController::class, 'login']);

        Route::get('set-password', [SetPasswordController::class, 'create'])->name('member.set-password');
        Route::post('set-password', [SetPasswordController::class, 'send'])
            ->middleware('throttle:6,1')
            ->name('member.set-password.send');
        Route::middleware(['signed', 'throttle:12,1'])->group(function (): void {
            Route::get('set-password/{member}', [SetPasswordController::class, 'edit'])->name('member.set-password.confirm');
            Route::post('set-password/{member}', [SetPasswordController::class, 'store'])->name('member.set-password.store');
        });

        Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('member.password.request');
        Route::post('forgot-password', [ForgotPasswordController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('member.password.email');
    });

    Route::post('logout', [MemberAuthController::class, 'logout'])
        ->middleware('member.auth')
        ->name('member.logout');

    // Privacy rights do not depend on a confirmed email.
    Route::middleware('member.auth')->group(function (): void {
        Route::get('data', [MemberDataController::class, 'show'])->name('member.data');
        Route::get('data/download', [MemberDataController::class, 'download'])
            ->middleware('throttle:6,1')
            ->name('member.data.download');
        Route::post('data/deletion', [MemberDataController::class, 'requestDeletion'])
            ->middleware('throttle:6,1')
            ->name('member.data.deletion');
        Route::delete('data/deletion', [MemberDataController::class, 'cancelDeletion'])->name('member.data.deletion.cancel');
    });

    Route::middleware(['member.auth', 'member.verified'])->group(function (): void {
        Route::get('privacy-consent', [PrivacyConsentController::class, 'show'])->name('member.privacy-consent');
        Route::post('privacy-consent', [PrivacyConsentController::class, 'store'])->name('member.privacy-consent.store');
    });

    Route::middleware(['member.auth', 'member.verified', 'privacy.accepted'])->group(function (): void {
        Route::get('dashboard', [MemberDashboardController::class, 'index'])->name('member.dashboard');
        Route::get('qr', [MemberQrController::class, 'show'])->name('member.qr.show');
        Route::get('qr/live', [MemberQrController::class, 'live'])
            ->middleware('throttle:30,1')
            ->name('member.qr.live');
        Route::get('qr/download', [MemberQrController::class, 'download'])->name('member.qr.download');
        Route::get('invoices/{invoice}/pdf', [MemberInvoiceController::class, 'pdf'])->name('member.invoices.pdf');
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
        Route::get('/privacy-consent', [PrivacyConsentController::class, 'show'])->name('privacy-consent');
        Route::post('/privacy-consent', [PrivacyConsentController::class, 'store'])->name('privacy-consent.store');

        Route::middleware('privacy.accepted:client')->group(function (): void {
            Route::get('/', [ClientPortalController::class, 'index'])->name('dashboard');
            Route::get('/qr', [ClientPortalController::class, 'qr'])->name('qr');
            Route::get('/qr/live', [ClientPortalController::class, 'liveQr'])->middleware('throttle:30,1')->name('qr.live');
        });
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
