<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessKycaidWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KycaidWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        // Execute synchronously so KYCAID webhook status updates immediately without requiring a queue worker
        ProcessKycaidWebhook::dispatchSync($payload);

        return response()->json([
            'status'  => 'success',
            'message' => 'Webhook processed successfully',
        ]);
    }
}