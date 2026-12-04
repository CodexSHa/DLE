<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKycVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        //Check if user exits and has an approved KYC status
        $isVerified = $user && (
            ($user->kyc && $user->kyc->status === 'approved') ||
                $user->kyc_status === 'completed' ||
                $user->verification_status === 'verified'
        );

        // Check if user is logged in and if KYC status is 'completed'
        if (! $isVerified) {
            return redirect()->route('profile.edit')
            ->with('warning', 'Identity verification (e-KYC) is required to access this feature.');
        }
        return $next($request);
    }
}
