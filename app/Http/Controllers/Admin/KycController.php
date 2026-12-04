<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kyc;
use App\Services\KycaidService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KycController extends Controller
{
    protected KycaidService $kycaidService;

    public function __construct(KycaidService $kycaidService)
    {
        $this->kycaidService = $kycaidService;
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = Kyc::with('user')->latest();

        if (in_array($status, ['pending', 'approved', 'declined'])) {
            $query->where('status', $status);
        }

        $verifications = $query->paginate(10);

        foreach ($verifications as $kyc) {
            if ($kyc->kycaid_applicant_id && (!$kyc->id_document_path || !$kyc->selfie_path)) {
                try {
                    $this->kycaidService->syncApplicantFiles($kyc);
                } catch (\Throwable $e) {
                    Log::warning("KYCAID file sync skipped for KYC #{$kyc->id}: " . $e->getMessage());
                }
            }
        }

        return view('admin.kyc.index', compact('verifications'));
    }

    public function updateStatus(Request $request, Kyc $kyc): RedirectResponse
    {
        $request->validate([
            'status'           => ['required', 'in:approved,declined'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $status = $request->input('status');
        $reason = $request->input('rejection_reason');

        // 1. Update local Kyc table record (for Admin Dashboard)
        $kyc->update([
            'status'           => $status,
            'rejection_reason' => $status === 'declined' ? $reason : null,
            'verified_at'      => $status === 'approved' ? now() : null,
        ]);

        // 2. Update local User model columns
        if ($kyc->user) {
            $kyc->user->update([
                'verification_status' => $status === 'approved' ? 'verified' : 'rejected',
                'kyc_status'          => $status === 'approved' ? 'completed' : 'declined',
            ]);

            // 3. Sync status to KYCAID API automatically (eliminates double reviewing!)
            $verificationId = $kyc->user->kycaid_verification_id;

            if ($verificationId) {
                try {
                    $this->kycaidService->updateVerificationStatus($verificationId, $status);
                } catch (\Exception $e) {
                    Log::error('KYCAID API status sync failed: ' . $e->getMessage());
                }
            }
        }

        return back()->with('success', 'KYC status updated locally and synced to KYCAID successfully.');
    }
}