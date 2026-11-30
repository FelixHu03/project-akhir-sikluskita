<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AutoSliderController;
use App\Http\Controllers\Admin\CompanyActivityController;
use App\Http\Controllers\Admin\CompanyRequestController as AdminCompanyRequestController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PaymentSettingController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductOrderController as AdminProductOrderController;
use App\Http\Controllers\Admin\SponsorController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CompanyRequestController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductOrderController;
use App\Http\Controllers\PublicContentController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Middleware\AdminMiddleware;
use App\Notifications\AccountStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// PUBLIC ROUTES
Route::post('/webhooks/midtrans', [MidtransController::class, 'webhook'])->name('midtrans.webhook');
Route::get('/content/{section}', PublicContentController::class)
    ->whereIn('section', ['announcements', 'sliders', 'sponsors'])
    ->name('content.show');

Route::get('/', function () {
    return view('pages.home');
});

Route::get('/about', function () {
    return view('pages.about');
});

Route::get('/service', function () {
    return view('pages.service');
});

Route::get('/product', ProductController::class)->name('products.index');

// AUTHENTICATED USER ROUTES
Route::middleware('auth')->group(function () {
    Route::get('/product/{product}/checkout', [ProductOrderController::class, 'checkout'])->name('product-orders.checkout');
    Route::post('/product/{product}/checkout', [ProductOrderController::class, 'store'])->middleware('throttle:10,1')->name('product-orders.store');
    Route::post('/product-orders/{productOrder}/cancel', [ProductOrderController::class, 'cancel'])->name('product-orders.cancel');
    Route::get('/company-requests', [CompanyRequestController::class, 'index'])->name('company-requests.index');
    Route::get('/company-requests/create', [CompanyRequestController::class, 'create'])->name('company-requests.create');
    Route::post('/company-requests', [CompanyRequestController::class, 'store'])->middleware('throttle:10,1')->name('company-requests.store');
    Route::get('/company-requests/{companyRequest}', [CompanyRequestController::class, 'show'])->name('company-requests.show');
    Route::post('/company-requests/{companyRequest}/accept', [CompanyRequestController::class, 'accept'])->name('company-requests.accept');
    Route::get('/subscribe/{plan}', [SubscriptionController::class, 'checkout'])->whereIn('plan', array_keys(config('payments.plans')))->name('subscriptions.checkout');
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/proof', [PaymentController::class, 'submitProof'])->name('payments.proof.store');
    Route::get('/payments/{payment}/submissions/{submission}/proof', [PaymentController::class, 'proof'])->name('payments.proof.show');
    Route::post('/payments/{payment}/midtrans/token', [MidtransController::class, 'token'])->middleware('throttle:10,1')->name('payments.midtrans.token');
    Route::post('/payments/{payment}/midtrans/sync', [MidtransController::class, 'sync'])->middleware('throttle:20,1')->name('payments.midtrans.sync');

    Route::view('/history', 'pages.under-construction')->name('history');
    Route::view('/redeem', 'pages.under-construction')->name('redeem');
    Route::view('/coupons', 'pages.under-construction')->name('coupons');
});

// ADMIN & SUPER ADMIN ROUTES
Route::middleware([
    'auth',
    AdminMiddleware::class,
])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/statistics', [DashboardController::class, 'statistics'])
            ->name('statistics');

        // User Management
        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->name('users.update');

        Route::patch('/users/{user}/approve', [UserController::class, 'approve'])
            ->name('users.approve');

        Route::patch('/users/{user}/reject', [UserController::class, 'reject'])
            ->name('users.reject');

        Route::patch('/users/{user}/role', [UserController::class, 'changeRole'])
            ->name('users.role');

        Route::resource('announcements', AnnouncementController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('auto-sliders', AutoSliderController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('sponsors', SponsorController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('products', AdminProductController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::get('/product-orders', AdminProductOrderController::class)->name('product-orders.index');

        Route::get('/payments/settings', [PaymentSettingController::class, 'edit'])->name('payments.settings');
        Route::put('/payments/settings', [PaymentSettingController::class, 'update'])->name('payments.settings.update');
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments', [AdminPaymentController::class, 'store'])->name('payments.store');
        Route::patch('/payments/{payment}/approve', [AdminPaymentController::class, 'approve'])->name('payments.approve');
        Route::patch('/payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');
        Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions/from-payment/{payment}', [AdminSubscriptionController::class, 'activate'])->name('subscriptions.activate');
        Route::patch('/subscriptions/{subscription}/cancel', [AdminSubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
        Route::get('/company-requests', [AdminCompanyRequestController::class, 'index'])->name('company-requests.index');
        Route::get('/company-requests/{companyRequest}', [AdminCompanyRequestController::class, 'show'])->name('company-requests.show');
        Route::post('/company-requests/{companyRequest}/offers', [AdminCompanyRequestController::class, 'offer'])->name('company-requests.offer');
        Route::patch('/company-requests/{companyRequest}/reject', [AdminCompanyRequestController::class, 'reject'])->name('company-requests.reject');
        Route::get('/company-activities', CompanyActivityController::class)->name('company-activities.index');
    });

Route::middleware('auth')->group(function () {

    // Mengambil notifikasi terbaru
    Route::get('/account/notifications', function () {

        return response()
            ->view('components.account-alert')
            ->header('Cache-Control', 'no-store');
    })->name('account.notifications.index');

    // Menandai notifikasi sebagai sudah dibaca
    Route::post('/account/notifications/{id}/read', function (
        Request $request,
        string $id
    ) {

        $notification = $request->user()
            ->notifications()
            ->where(
                'type',
                AccountStatusNotification::class
            )
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        if (
            $request->boolean('continue')
            && $notification->data['status'] === 'approved'
            && $request->user()->status === 'approved'
        ) {
            return redirect('/service');
        }

        return back();
    })->name('account.notifications.read');
});
