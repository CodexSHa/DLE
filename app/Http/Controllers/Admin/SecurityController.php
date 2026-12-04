<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookRequest;
use App\Models\Kyc;
use App\Models\TransactionRecord;
use App\Models\User;
use App\Services\TransactionSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function ledger(TransactionSecurityService $securityService)
    {
        $integrity = $securityService->verifyLedgerIntegrity();
        $records = TransactionRecord::with(['actor', 'bookRequest.book'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('admin.ledger.index', compact('integrity', 'records'));
    }

    public function alerts(TransactionSecurityService $securityService)
    {
        $integrity = $securityService->verifyLedgerIntegrity();

        $geofenceViolations = BookRequest::with(['book', 'borrower', 'owner'])
            ->where('distance_meters', '>', 200)
            ->latest()
            ->get();

        $expiredPins = BookRequest::with(['book', 'borrower', 'owner'])
            ->whereNotNull('verification_code')
            ->where('verification_expires_at', '<', now())
            ->latest()
            ->get();

        $flaggedKycs = Kyc::with('user')
            ->where(function ($q) {
                $q->where('status', 'declined')
                  ->orWhereHas('user', fn($u) => $u->where('kyc_status', 'kycaid_declined'));
            })
            ->latest()
            ->get();

        $lowTrustUsers = User::where('trust_score', '<', 50)
            ->orderBy('trust_score')
            ->get();

        return view('admin.security.index', compact(
            'integrity',
            'geofenceViolations',
            'expiredPins',
            'flaggedKycs',
            'lowTrustUsers'
        ));
    }

    public function adjustTrustScore(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'trust_score' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $user->update(['trust_score' => round((float) $request->input('trust_score'), 2)]);

        return back()->with('success', "Trust score for {$user->name} set to {$user->trust_score}.");
    }
}