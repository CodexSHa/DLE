<?php

namespace App\Services;

use App\Models\BookRequest;
use App\Models\User;

class TrustScoreService
{
    /**
     * Recalculate and persist a user's trust score (0.00 - 100.00) based on platform activity.
     */
    public function recalculate(User $user): array
    {
        $baseScore = 50.00;

        // 1. Identity verification bonus (+15)
        $kycBonus = ($user->kyc && $user->kyc->status === 'verified') ? 15.00 : 0.00;

        // 2. Completed returns bonus (+3 per completed return, capped at +15)
        $completedReturns = BookRequest::where('status', 'returned')
            ->where(function ($q) use ($user) {
                $q->where('borrower_id', $user->id)
                  ->orWhere('owner_id', $user->id);
            })
            ->count();
        $returnBonus = min(15.00, $completedReturns * 3.00);

        // 3. Verified 200m geofence handoff bonus (+2 per handoff, capped at +10)
        $verifiedHandoffs = BookRequest::whereNotNull('handoff_verified_at')
            ->where(function ($q) use ($user) {
                $q->where('borrower_id', $user->id)
                  ->orWhere('owner_id', $user->id);
            })
            ->count();
        $handoffBonus = min(10.00, $verifiedHandoffs * 2.00);

        // 4. Peer review impact (-10 to +10 based on average 1-5 star rating)
        $avgRating = $user->reviewsReceived()->avg('rating');
        $reviewDelta = $avgRating !== null
            ? round(((float) $avgRating - 3.0) * 5.0, 2)
            : 0.00;

        $finalScore = max(0.00, min(100.00, round($baseScore + $kycBonus + $returnBonus + $handoffBonus + $reviewDelta, 2)));

        $user->update(['trust_score' => $finalScore]);

        return [
            'trust_score'       => $finalScore,
            'base_score'        => $baseScore,
            'kyc_bonus'         => $kycBonus,
            'return_bonus'      => $returnBonus,
            'handoff_bonus'     => $handoffBonus,
            'review_delta'      => $reviewDelta,
            'completed_returns' => $completedReturns,
            'verified_handoffs' => $verifiedHandoffs,
            'average_rating'    => $avgRating !== null ? round((float) $avgRating, 1) : null,
        ];
    }
}