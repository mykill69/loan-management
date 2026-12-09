<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BorrowerController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanDocumentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    // Admin-only writes (declared before {id} routes so /create is not captured)
    Route::middleware('can:admin')->group(function () {
        Route::resource('borrowers', BorrowerController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('loans', LoanController::class)->only(['create', 'store', 'edit', 'update']);
        Route::post('payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
        Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
    });

    Route::resource('borrowers', BorrowerController::class)->only(['index', 'show']);
    Route::resource('loans', LoanController::class)->only(['index', 'show']);
    Route::get('loans/{loan}/schedule.pdf', [LoanDocumentController::class, 'schedule'])->name('loans.schedule');
    Route::get('loans/{loan}/acknowledgement.pdf', [LoanDocumentController::class, 'acknowledgement'])->name('loans.acknowledgement');
    Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('calendar', CalendarController::class)->name('calendar');
    Route::get('reports/{type?}', ReportController::class)->name('reports')
        ->where('type', 'loans|outstanding|collections|overdue');
});
