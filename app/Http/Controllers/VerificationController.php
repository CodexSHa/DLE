<?php

namespace App\Http\Controllers;

use App\Models\Kyc;
use App\Models\User;
use App\Services\KycaidService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class VerificationController extends Controller
{
    public function update(Request $request, KycaidService $kycaid): RedirectResponse
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        $parts = preg_split('/\s+/', trim($user->name), 2);
        $firstName = $parts[0] ?? 'Member';
        $lastName = $parts[1] ?? $firstName;

        try {
            $kyc = Kyc::where('user_id', $user->id)->first();
            $applicantId = $kyc?->kycaid_applicant_id ?? ($user->kycaid_applicant_id ?? null);

            // Step 1: Create KYCAID Applicant if not already created
            if (!$applicantId) {
                $applicant = $kycaid->createApplicant([
                    'type'       => 'PERSON',
                    'first_name' => $firstName,
                    'last_name'  => $lastName,
                    'email'      => $user->email,
                ]);

                $applicantId = $applicant['applicant_id'] ?? null;

                if (!$applicantId) {
                    Log::error('KYCAID createApplicant failed', ['response' => $applicant]);
                    $msg = $applicant['message'] ?? 'Unable to initialize KYCAID applicant session. Check your KYCAID API key.';
                    return back()->with('error', $msg)->with('status', $msg);
                }
            }

            // Step 2: Generate hosted KYCAID Form URL for 3D liveness & IC capture
            $formId = config('services.kycaid.form_id');
            if (!$formId) {
                $msg = 'KYCAID_FORM_ID is not configured in environment settings.';
                return back()->with('error', $msg)->with('status', $msg);
            }

            $formResponse = $kycaid->createFormUrl($applicantId, $formId);
            $formUrl = $formResponse['form_url'] ?? $formResponse['url'] ?? null;

            if (!$formUrl) {
                Log::error('KYCAID createFormUrl failed', ['response' => $formResponse]);
                $msg = $formResponse['message'] ?? 'Unable to generate KYCAID verification link. Check KYCAID_FORM_ID.';
                return back()->with('error', $msg)->with('status', $msg);
            }

            // Step 3: Persist pending KYC status & applicant ID
            Kyc::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'status'              => 'pending',
                    'kycaid_applicant_id' => $applicantId,
                ]
            );

            $userUpdates = [];
            if (Schema::hasColumn('users', 'kycaid_applicant_id')) {
                $userUpdates['kycaid_applicant_id'] = $applicantId;
            }
            if (Schema::hasColumn('users', 'kyc_status')) {
                $userUpdates['kyc_status'] = 'pending';
            }
            if (!empty($userUpdates)) {
                User::whereKey($user->id)->update($userUpdates);
            }

            // Step 4: Redirect browser to KYCAID's external verification portal
            return redirect()->away($formUrl);
        } catch (\Throwable $e) {
            Log::error('KYCAID redirect exception: ' . $e->getMessage());
            $msg = 'KYCAID connection error: ' . $e->getMessage();
            return back()->with('error', $msg)->with('status', $msg);
        }
    }

    public function submitVerification(Request $request, KycaidService $kycaid)
    {
        $user = auth('sanctum')->user() ?? User::first();
        if (!$user) {
            return response()->json(['error' => 'No user found in database.'], 401);
        }

        // Step 1: Create Applicant (POST /applicants)
        $applicant = $kycaid->createApplicant([
            'type'       => 'PERSON',
            'first_name' => $request->input('first_name', 'John'),
            'last_name'  => $request->input('last_name', 'Doe'),
            'dob'        => $request->input('dob', '1990-01-01'),
        ]);

        $applicantId = $applicant['applicant_id'] ?? null;
        if (!$applicantId) {
            return response()->json(['error' => 'Failed to create applicant.'], 400);
        }

        // Step 2: Upload Document File (POST /files)
        $file = $kycaid->uploadFile($request->file('document'), 'FRONT_SIDE');
        $fileId = $file['file_id'] ?? null;

        // Step 3: Create Document Record (POST /documents)
        $document = $kycaid->createDocument([
            'applicant_id'  => $applicantId,
            'type'          => 'GOVERNMENT_ID',
            'front_side_id' => $fileId,
        ]);

        // Step 4: Initiate Verification Session (POST /verifications)
        $verification = $kycaid->createVerification([
            'applicant_id' => $applicantId,
            'types'        => ['DOCUMENT'],
            'form_id'      => config('services.kycaid.form_id'),
            'callback_url' => config('services.kycaid.callback_url') ?: url('/api/webhooks/kycaid'),
        ]);

        $verificationId = $verification['verification_id'] ?? null;

        $user->forceFill([
            'kycaid_applicant_id'    => $applicantId,
            'kycaid_verification_id' => $verificationId,
            'kyc_status'             => 'pending',
        ])->save();

        return response()->json([
            'applicant_response'    => $applicant,
            'file_response'         => $file,
            'document_response'     => $document,
            'verification_response' => $verification,
        ]);
    }
}