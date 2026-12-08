<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PackageController;

Route::get('/', [FrontController::class, 'home']);
Route::get('/menu', [FrontController::class, 'menu']);
Route::get('/menu/{id}', [FrontController::class, 'menuDetail']);
Route::get('/checkout', [FrontController::class, 'checkout']);
Route::post('/checkout/process', [FrontController::class, 'processCheckout'])->middleware('throttle:10,1');
Route::post('/checkout/verify-payment', [FrontController::class, 'verifyPayment'])->middleware('throttle:10,1');
Route::get('/tracking', [FrontController::class, 'tracking'])->middleware('throttle:20,1')->name('tracking');

// Paket Menu Katering & Smart Optimizer
Route::get('/packages', [PackageController::class, 'index']);
Route::get('/packages/{slug}', [PackageController::class, 'detail']);
Route::post('/api/packages/optimize', [PackageController::class, 'optimize']);
Route::post('/api/packages/optimize-snack', [PackageController::class, 'optimizeSnack']);
Route::post('/api/packages/optimize-nasi-box', [PackageController::class, 'optimizeNasiBox']);

// Admin Routes
Route::get('/admin/login', [AdminController::class, 'showLogin'])->name('login');
Route::post('/admin/login', [AdminController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth')->prefix('admin')->group(function() {
    Route::get('/dashboard', [AdminController::class, 'dashboard']);
    Route::get('/visitors', [AdminController::class, 'visitors']);
    Route::post('/logout', [AdminController::class, 'logout']);
    
    Route::get('/menus', [AdminController::class, 'menus']);
    Route::get('/menus/create', [AdminController::class, 'createMenu']);
    Route::post('/menus', [AdminController::class, 'storeMenu']);
    Route::get('/menus/{id}/edit', [AdminController::class, 'editMenu']);
    Route::post('/menus/{id}', [AdminController::class, 'updateMenu']);
    Route::delete('/menus/{id}', [AdminController::class, 'destroyMenu']);

    Route::get('/orders', [AdminController::class, 'orders']);
    Route::get('/orders/{id}/print', [AdminController::class, 'printOrder']);
    Route::post('/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);

    // Booking Calendar Management
    Route::get('/booking', [AdminController::class, 'bookingCalendar']);
    Route::post('/booking/settings', [AdminController::class, 'updateBookingSettings']);
    Route::post('/booking/block', [AdminController::class, 'blockDate']);
    Route::delete('/booking/unblock/{id}', [AdminController::class, 'unblockDate']);

    // Quick Budget Recommender (Asisten Penjual)
    Route::get('/recommender', [AdminController::class, 'budgetRecommender']);
    Route::post('/recommender/calculate', [AdminController::class, 'calculateBudgetRecommendation']);

    // Data Penjualan Historis 3 Tahun & Import CSV Bertahap
    Route::get('/historical-sales', [AdminController::class, 'historicalSales']);
    Route::get('/historical-sales/template', [AdminController::class, 'downloadSalesTemplate']);
    Route::post('/historical-sales/import', [AdminController::class, 'importHistoricalSales']);
    Route::post('/historical-sales/import/stage', [AdminController::class, 'stageHistoricalImport']);
    Route::post('/historical-sales/import/{batchId}/validate', [AdminController::class, 'validateHistoricalImport']);
    Route::post('/historical-sales/import/{batchId}/commit', [AdminController::class, 'commitHistoricalImport']);
    Route::post('/historical-sales/import/{batchId}/rollback', [AdminController::class, 'rollbackHistoricalImport']);
    Route::post('/historical-sales/recalculate', [AdminController::class, 'recalculateWeights']);

    // Manajemen Kategori Katalog Menu (Parent-Child)
    Route::get('/categories', [AdminController::class, 'categoriesIndex']);
    Route::post('/categories', [AdminController::class, 'storeCategory']);
    Route::post('/categories/{id}/toggle', [AdminController::class, 'toggleCategory']);

    // Konfigurasi Smart Snack Optimizer
    Route::get('/snack-config', [AdminController::class, 'snackConfigIndex']);
    Route::post('/snack-config', [AdminController::class, 'saveSnackConfig']);

    // Biaya Produksi & HPP
    Route::get('/hpp', [AdminController::class, 'hppManagement']);
    Route::post('/hpp/bulk-update', [AdminController::class, 'bulkUpdateHpp']);

    // Bobot & Popularitas (Weighted Sum)
    Route::get('/weights', [AdminController::class, 'weightsIndex']);
    Route::post('/weights/recalculate', [AdminController::class, 'recalculateWeights']);

    // Pengujian Algoritma (SMCKP + Dynamic Programming)
    Route::get('/algorithm-test', [AdminController::class, 'algorithmTest']);
    Route::post('/algorithm-test/run', [AdminController::class, 'runAlgorithmTest']);

    // Laporan Statistik Penjualan
    Route::get('/reports/sales', [AdminController::class, 'salesReport']);
    Route::get('/reports/sales/export', [AdminController::class, 'exportSalesReport']);
});

// Public API: Calendar availability data
Route::get('/api/calendar', [AdminController::class, 'calendarData']);

// Public API: Chatbot
Route::post('/api/chatbot', [\App\Http\Controllers\ChatbotController::class, 'chat'])->middleware('throttle:30,1');

// Midtrans Webhook Notification Handler (Support both web & api paths)
Route::post('/payment/notification', [FrontController::class, 'paymentNotification']);

