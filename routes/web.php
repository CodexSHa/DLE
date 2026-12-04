<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\IdentityVerificationController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookRequestController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\Admin\KycController as AdminKycController;
use App\Http\Controllers\Admin\BookTransactionController as AdminBookTransactionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Admin\SecurityController as AdminSecurityController;
use App\Http\Controllers\Admin\TelegramController as AdminTelegramController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');



// User Profile & e-KYC Verification Redirect
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/identity-verification', [VerificationController::class, 'update'])->name('kyc.update');
});

// Publicly Viewable Catalogue Index
Route::get('/books', [BookController::class, 'index'])->name('books.index');

// Verified Member Actions (Guarded by e-KYC)
Route::middleware(['auth', 'kyc.verified'])->group(function () {
    
    Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
    Route::post('/books', [BookController::class, 'store'])->name('books.store');
    Route::get('/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
    Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');

    Route::get('/my-requests', [BookRequestController::class, 'index'])->name('book-requests.index');
    Route::post('/books/{book}/request', [BookRequestController::class, 'store'])->name('book-requests.store');
    Route::patch('/book-requests/{bookRequest}/status', [BookRequestController::class, 'updateStatus'])->name('book-requests.update-status');

    Route::post('/book-request/{bookRequest}/verify-handoff', [BookRequestController::class, 'verifyHandoff'])->name('book-requests.verify-handoff');
    Route::post('/book-request/{bookRequest}/regenerate-pin', [BookRequestController::class, 'regeneratePin'])->name('book-requests.regenerate-pin');

    Route::post('/book-requests/{bookRequest}/messages', [BookRequestController::class, 'sendMessage'])->name('book-requests.messages.store');
    Route::patch('/book-requests/{bookRequest}/messages/read', [BookRequestController::class, 'markMessagesRead'])->name('book-requests.messages.read');
    Route::post('/book-requests/{bookRequest}/reviews', [BookRequestController::class, 'storeReview'])->name('book-requests.reviews.store');
    Route::post('/my-requests/telegram', [BookRequestController::class, 'updateTelegramSettings'])->name('book-requests.telegram.update');
});

    // AI Assistant
    Route::post('/ai-assistant/ask', [AiAssistantController::class, 'ask'])->name('ai-assistant.ask');

    // Public Book Details (Placed AFTER static routes to avoid 404 parameter collisions)
    Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');

    // Admin Management & Monitoring Routes (Phase 8)
    Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // e-KYC Review
    Route::get('/kyc', [AdminKycController::class, 'index'])->name('kyc.index');
    Route::patch('/kyc/{kyc}/status', [AdminKycController::class, 'updateStatus'])->name('kyc.update-status');

    // Book & Transaction Management
    Route::get('/books', [AdminBookTransactionController::class, 'books'])->name('books.index');
    Route::patch('/books/{book}/status', [AdminBookTransactionController::class, 'updateBookStatus'])->name('books.update-status');
    Route::delete('/books/{book}', [AdminBookTransactionController::class, 'destroyBook'])->name('books.destroy');

    Route::get('/transactions', [AdminBookTransactionController::class, 'transactions'])->name('transactions.index');
    Route::patch('/transactions/{bookRequest}/status', [AdminBookTransactionController::class, 'updateTransactionStatus'])->name('transactions.update-status');

    // Location & Geofence Management
    Route::get('/locations', [AdminLocationController::class, 'index'])->name('locations.index');
    Route::post('/locations/hubs', [AdminLocationController::class, 'storeHub'])->name('locations.hubs.store');
    Route::delete('/locations/hubs/{index}', [AdminLocationController::class, 'destroyHub'])->name('locations.hubs.destroy');
    Route::patch('/locations/books/{book}', [AdminLocationController::class, 'updateBookLocation'])->name('locations.books.update');

    // SHA-256 Ledger Verification & Security Alerts
    Route::get('/ledger', [AdminSecurityController::class, 'ledger'])->name('ledger.index');
    Route::get('/security', [AdminSecurityController::class, 'alerts'])->name('security.index');
    Route::patch('/security/users/{user}/trust', [AdminSecurityController::class, 'adjustTrustScore'])->name('security.adjust-trust');

    // Telegram Bot Configuration
    Route::get('/telegram', [AdminTelegramController::class, 'index'])->name('telegram.index');
    Route::post('/telegram/config', [AdminTelegramController::class, 'updateConfig'])->name('telegram.config.update');
    Route::post('/telegram/test', [AdminTelegramController::class, 'sendTestPing'])->name('telegram.test');
    Route::post('/telegram/broadcast', [AdminTelegramController::class, 'broadcast'])->name('telegram.broadcast');
});

require __DIR__.'/auth.php';