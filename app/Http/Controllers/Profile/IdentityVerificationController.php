<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Kyc;
use App\Services\KycaidService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class IdentityVerificationController extends Controller
{
    protected KycaidService $kycaidService;

    public function __construct(KycaidService $kycaidService)
    {
        $this->kycaidService = $kycaidService;
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        try {
            // 1. Fetch or create Applicant ID on KYCAID
            $applicantId = $user->kycaid_applicant_id;

            if (!$applicantId) {
                $applicantResponse = $this->kycaidService->createApplicant([
                    'type'       => 'PERSON',
                    'first_name' => $user->name,
                    'email'      => $user->email,
                ]);

                $applicantId = $applicantResponse['applicant_id'] ?? null;
            }

            if (!$applicantId) {
                return back()->withErrors(['kyc' => 'Could not create KYCAID applicant record.']);
            }

            // 2. Request Form URL from KYCAID
            $urlResponse = $this->kycaidService->createFormUrl($applicantId);
            
            // Extract form_url and verification_id from KYCAID response
            $rawFormUrl = $urlResponse['form_url'] 
                ?? $urlResponse['url'] 
                ?? $urlResponse['data']['url'] 
                ?? null;

            $verificationId = $urlResponse['verification_id'] ?? null;
            $formToken = $urlResponse['form_token'] ?? null;

            if (!$rawFormUrl && !$formToken) {
                Log::error('KYCAID Form URL Generation Failed:', is_array($urlResponse) ? $urlResponse : ['raw' => $urlResponse]);
                return back()->withErrors(['kyc' => 'Failed to generate 3D Liveness verification session.']);
            }

            // Fix domain if KYCAID form domain was set to 'p2p'
            if (str_contains($rawFormUrl, 'https://p2p/')) {
                $hostedFormUrl = str_replace('https://p2p/', 'https://app.kycaid.com/forms/', $rawFormUrl);
            } else {
                $hostedFormUrl = $rawFormUrl ?? "https://app.kycaid.com/forms/{$formToken}";
            }

            // 3. Store pending records and sync both applicant_id and verification_id to User
            Kyc::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'status'              => 'pending',
                    'kycaid_applicant_id' => $applicantId,
                    'rejection_reason'    => null,
                ]
            );

            $user->update([
                'verification_status'    => 'pending',
                'kyc_status'             => 'pending',
                'kycaid_applicant_id'    => $applicantId,
                'kycaid_verification_id' => $verificationId ?? $user->kycaid_verification_id,
            ]);

            // 4. Redirect to KYCAID 3D Liveness session
            return redirect()->away($hostedFormUrl);

        } catch (\Exception $e) {
            Log::error('KYCAID Hosted Form Exception: ' . $e->getMessage());
            return back()->withErrors(['kyc' => 'System error: ' . $e->getMessage()]);
        }
    }
}