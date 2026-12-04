<?php

namespace App\Jobs;

use App\Models\Kyc;
use App\Models\User;
use App\Services\KycaidService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessKycaidWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function handle(): void
    {
        $applicantId = $this->payload['applicant_id'] ?? $this->payload['applicant']['applicant_id'] ?? null;
        $verificationId = $this->payload['verification_id'] ?? $this->payload['verification']['verification_id'] ?? null;
        $rawStatus = strtolower((string) ($this->payload['status'] ?? $this->payload['verification_status'] ?? $this->payload['verification']['status'] ?? 'pending'));
        $verifiedFlag = $this->payload['verified'] ?? $this->payload['verification']['verified'] ?? null;

        Log::info("Processing KYCAID webhook — Applicant: {$applicantId}, Verification: {$verificationId}, Status: {$rawStatus}, Verified: " . json_encode($verifiedFlag));

        if (!$applicantId && !$verificationId) {
            Log::warning('Webhook missing applicant_id and verification_id.');
            return;
        }

        // Locate User record
        $user = User::query()
            ->when($applicantId, fn($q) => $q->where('kycaid_applicant_id', $applicantId))
            ->when($verificationId, fn($q) => $q->orWhere('kycaid_verification_id', $verificationId))
            ->first();

        if (!$user) {
            Log::warning("No matching user found for Applicant ID: {$applicantId} / Verification ID: {$verificationId}");
            return;
        }

        // Evaluate KYCAID automated check result (verified: true = passed, false = declined)
        $kycaidPassed = ($verifiedFlag === true || $verifiedFlag === 'true' || $verifiedFlag === 1)
            || ($verifiedFlag === null && in_array($rawStatus, ['verified', 'approved', 'valid'], true));

        $kycaidFailed = ($verifiedFlag === false || $verifiedFlag === 'false' || $verifiedFlag === 0)
            || in_array($rawStatus, ['declined', 'rejected', 'failed', 'invalid'], true);

        $kycaidCheckState = match (true) {
            $kycaidFailed => 'kycaid_declined',
            $kycaidPassed => 'kycaid_passed',
            default       => 'pending',
        };

        // Prevent late or duplicate webhooks from reverting an already Admin-approved user back to pending
        $existingKyc = Kyc::where('user_id', $user->id)->latest()->first();
        $alreadyApproved = $user->verification_status === 'verified'
            || ($existingKyc && $existingKyc->status === 'approved');

        if ($alreadyApproved) {
            $user->update([
                'kycaid_applicant_id'    => $applicantId ?? $user->kycaid_applicant_id,
                'kycaid_verification_id' => $verificationId ?? $user->kycaid_verification_id,
            ]);

            if ($existingKyc) {
                try {
                    app(KycaidService::class)->syncApplicantFiles($existingKyc);
                } catch (\Throwable $e) {
                    Log::warning("KYCAID file sync skipped for approved User ID {$user->id}: " . $e->getMessage());
                }
            }

            Log::info("User ID {$user->id} is already Admin-approved; preserved verified status on webhook.");
            return;
        }

        // Hold status as 'pending' so the DLE Admin makes the final approval decision on /admin/kyc
        $user->update([
            'kycaid_applicant_id'    => $applicantId ?? $user->kycaid_applicant_id,
            'kycaid_verification_id' => $verificationId ?? $user->kycaid_verification_id,
            'kyc_status'             => $kycaidCheckState,
            'verification_status'    => 'pending',
        ]);

        $kyc = Kyc::updateOrCreate(
            ['user_id' => $user->id],
            [
                'status'              => 'pending',
                'kycaid_applicant_id' => $applicantId ?? $user->kycaid_applicant_id,
                'rejection_reason'    => $kycaidFailed ? 'Flagged by KYCAID automated check — awaiting admin review.' : null,
                'verified_at'         => null,
            ]
        );

        try {
            app(KycaidService::class)->syncApplicantFiles($kyc);
        } catch (\Throwable $e) {
            Log::warning("KYCAID file sync skipped in webhook for User ID {$user->id}: " . $e->getMessage());
        }

        Log::info("User ID {$user->id} queued for Admin KYC approval (KYCAID passed: " . ($kycaidPassed ? 'yes' : 'no') . ').');
    }
}