<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KycaidWebhookController;
use App\Http\Controllers\VerificationController;

// Webhook endpoint
Route::post('/webhooks/kycaid', [KycaidWebhookController::class, 'handle']);

// KYC Submission endpoint (unprotected for local testing)
Route::post('/kyc/submit', [VerificationController::class, 'submitVerification']);