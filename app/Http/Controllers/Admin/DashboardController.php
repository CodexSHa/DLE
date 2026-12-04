<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookRequest;
use App\Models\Kyc;
use App\Models\TransactionRecord;
use App\Models\User;
use App\Services\TransactionSecurityService;

class DashboardController extends Controller
{
    public function index(TransactionSecurityService $securityService)
    {
        $stats = [
            'total_users'       => User::count(),
            'verified_users'    => User::where('verification_status', 'verified')->count(),
            'total_books'       => Book::count(),
            'available_books'   => Book::where('status', 'available')->count(),
            'active_loans'      => BookRequest::whereIn('status', ['approved', 'borrowed'])->count(),
            'completed_returns' => BookRequest::where('status', 'returned')->count(),
            'pending_kycs'      => Kyc::where('status', 'pending')->count(),
            'ledger_count'      => TransactionRecord::count(),
            'telegram_linked'   => User::whereNotNull('telegram_chat_id')->where('telegram_chat_id', '!=', '')->count(),
        ];

        $ledgerStatus = $securityService->verifyLedgerIntegrity();

        $alertCount = BookRequest::where('distance_meters', '>', 200)->count()
            + Kyc::where('status', 'declined')->count()
            + User::where('trust_score', '<', 50)->count()
            + ($ledgerStatus['intact'] ? 0 : 1);

        $recentKycs = Kyc::with('user')->latest()->take(5)->get();
        $recentTransactions = BookRequest::with(['book', 'borrower', 'owner'])->latest()->take(5)->get();
        $recentLedger = TransactionRecord::with(['actor', 'bookRequest.book'])->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'stats',
            'ledgerStatus',
            'alertCount',
            'recentKycs',
            'recentTransactions',
            'recentLedger'
        ));
    }
}