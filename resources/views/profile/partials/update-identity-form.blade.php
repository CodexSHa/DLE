<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Identity Verification (e-KYC)') }}
        </h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Complete instant 3D face liveness and IC document verification.') }}
        </p>
    </header>

    @if ($errors->has('kyc') || session('error'))
        <div class="p-4 bg-red-900/50 border border-red-700 text-red-100 rounded-lg text-sm font-semibold">
            {{ $errors->first('kyc') ?: session('error') }}
        </div>
    @endif

    @if (session('warning'))
        <div class="p-4 bg-amber-900/50 border border-amber-600 text-amber-100 rounded-lg text-sm font-semibold">
            {{ session('warning') }}
        </div>
    @endif

    @php
        $kycRecord = $user->kyc;
        $isApproved = $user->verification_status === 'verified'
            || $user->kyc_status === 'completed'
            || ($kycRecord && $kycRecord->status === 'approved');
        $isDeclined = in_array($user->verification_status, ['rejected', 'declined'], true)
            || ($kycRecord && $kycRecord->status === 'declined');
        $kycaidCompleted = in_array($user->kyc_status, ['kycaid_passed', 'kycaid_declined'], true);
    @endphp

    @if ($isApproved)
        <!-- High-Contrast Verified Banner with Explicit Color Fallback -->
        <div class="p-4 bg-emerald-950/80 border border-emerald-500 rounded-lg text-sm font-semibold flex items-center gap-3" style="background-color: rgba(6, 78, 59, 0.4); border-color: #10b981;">
            <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20" style="color: #34d399;">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="text-emerald-200" style="color: #a7f3d0 !important;">
                {{ __('Account Verified: You have full access to share and borrow books.') }}
            </span>
        </div>
    @elseif ($user->verification_status === 'pending' && $kycaidCompleted)
        <!-- High-Contrast Pending Banner (KYCAID Finished, Awaiting Admin Review) -->
        <div class="p-4 bg-amber-950/80 border border-amber-500 rounded-lg text-sm font-semibold" style="background-color: rgba(120, 53, 15, 0.4); border-color: #f59e0b;">
            <span class="text-amber-200" style="color: #fde68a !important;">
                {{ __('Verification Under Review: Admin or KYCAID automated checks are processing your submission.') }}
            </span>
        </div>
    @elseif ($user->verification_status === 'pending')
        <!-- Pending Session Banner with Resume Action (Awaiting KYCAID Completion) -->
        <div class="p-4 bg-amber-950/80 border border-amber-500 rounded-lg text-sm font-semibold space-y-3" style="background-color: rgba(120, 53, 15, 0.4); border-color: #f59e0b;">
            <p class="text-amber-200" style="color: #fde68a !important;">
                {{ __('Verification Started — Awaiting KYCAID Completion: If you closed the verification window before finishing, click below to resume.') }}
            </p>
            <form method="post" action="{{ route('kyc.update') }}">
                @csrf
                @method('patch')
                <x-primary-button class="bg-indigo-600 hover:bg-indigo-700">
                    {{ __('Resume 3D Live & IC Verification') }}
                </x-primary-button>
            </form>
        </div>
    @else
        @if ($isDeclined)
            <div class="p-4 bg-red-950/80 border border-red-500 rounded-lg text-sm font-semibold text-red-200">
                {{ __('Verification Declined:') }} {{ $kycRecord?->rejection_reason ?? __('Please re-submit a clear IC document and 3D face liveness scan.') }}
            </div>
        @endif

        <form method="post" action="{{ route('kyc.update') }}">
            @csrf
            @method('patch')

            <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">
                You will be redirected to KYCAID's secure verification portal to capture your IC document and perform 3D facial liveness check.
            </p>

            <x-primary-button class="bg-indigo-600 hover:bg-indigo-700">
                {{ $isDeclined ? __('Re-submit 3D Live & IC Verification') : __('Start 3D Live & IC Verification') }}
            </x-primary-button>
        </form>
    @endif
</section>