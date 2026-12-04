<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookRequest;
use App\Models\TransactionRecord;
use Illuminate\Support\Facades\DB;

class TransactionSecurityService
{
    /**
     * Calculate exact distance in meters between two GPS coordinates using the Haversine formula.
     */
    public function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusMeters = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusMeters * $c, 2);
    }

    /**
     * Validate whether the user's current GPS coordinates fall inside the book's pickup geofence radius.
     */
    public function checkGeofence(Book $book, float $userLat, float $userLon, float $maxRadiusMeters = 200): array
    {
        if (is_null($book->latitude) || is_null($book->longitude)) {
            return [
                'allowed'  => false,
                'distance' => null,
                'message'  => 'Book pickup GPS coordinates have not been configured by the owner.',
            ];
        }

        $distance = $this->calculateDistanceMeters(
            (float) $book->latitude,
            (float) $book->longitude,
            $userLat,
            $userLon
        );

        return [
            'allowed'  => $distance <= $maxRadiusMeters,
            'distance' => $distance,
            'message'  => $distance <= $maxRadiusMeters
                ? "Inside geofence ({$distance}m away)."
                : "Outside pickup geofence ({$distance}m away; must be within {$maxRadiusMeters}m).",
        ];
    }

    /**
     * Generate a 6-digit time-limited verification PIN valid for $ttlMinutes.
     */
    public function generateVerificationPin(BookRequest $bookRequest, int $ttlMinutes = 15): string
    {
        $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $bookRequest->update([
            'verification_code'       => $pin,
            'verification_expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        return $pin;
    }

    /**
     * Verify the 6-digit PIN, expiration window, and physical GPS geofence simultaneously.
     */
    public function verifyHandoff(
        BookRequest $bookRequest,
        string $submittedPin,
        float $userLat,
        float $userLon,
        float $maxRadiusMeters = 200
    ): array {
        if (!$bookRequest->verification_code || !$bookRequest->verification_expires_at) {
            return [
                'valid'   => false,
                'message' => 'No active verification code found for this request.',
            ];
        }

        if (now()->greaterThan($bookRequest->verification_expires_at)) {
            return [
                'valid'   => false,
                'message' => 'Verification PIN has expired. Ask the owner to generate a new code.',
            ];
        }

        if (!hash_equals($bookRequest->verification_code, trim($submittedPin))) {
            return [
                'valid'   => false,
                'message' => 'Invalid 6-digit verification PIN.',
            ];
        }

        $geofence = $this->checkGeofence($bookRequest->book, $userLat, $userLon, $maxRadiusMeters);

        if (!$geofence['allowed']) {
            return [
                'valid'   => false,
                'message' => $geofence['message'],
            ];
        }

        $bookRequest->update([
            'verification_code'   => null,
            'verified_latitude'   => $userLat,
            'verified_longitude'  => $userLon,
            'distance_meters'     => $geofence['distance'],
            'handoff_verified_at' => now(),
        ]);

        return [
            'valid'    => true,
            'distance' => $geofence['distance'],
            'message'  => "Physical handoff verified at {$geofence['distance']}m from pickup point.",
        ];
    }

    /**
     * Append a tamper-evident SHA-256 hash-chained transaction record to the audit ledger.
     */
    public function recordTransaction(
        BookRequest $bookRequest,
        int $actorId,
        string $action,
        array $metadata = [],
        ?float $lat = null,
        ?float $lon = null
    ): TransactionRecord {
        return DB::transaction(function () use ($bookRequest, $actorId, $action, $metadata, $lat, $lon) {
            $lastRecord = TransactionRecord::lockForUpdate()->latest('id')->first();

            $previousHash = $lastRecord ? $lastRecord->current_hash : str_repeat('0', 64);
            $timestamp = now()->toIso8601String();

            $normalizedLat = $lat !== null ? round((float) $lat, 7) : null;
            $normalizedLon = $lon !== null ? round((float) $lon, 7) : null;

            $sortedMetadata = $metadata;
            ksort($sortedMetadata);

            $payloadToHash = json_encode([
                'previous_hash'   => $previousHash,
                'book_request_id' => (int) $bookRequest->id,
                'book_id'         => (int) $bookRequest->book_id,
                'actor_id'        => (int) $actorId,
                'action'          => $action,
                'latitude'        => $normalizedLat,
                'longitude'       => $normalizedLon,
                'metadata'        => $sortedMetadata,
                'timestamp'       => $timestamp,
            ], JSON_UNESCAPED_SLASHES);

            $currentHash = hash('sha256', $payloadToHash);

            return TransactionRecord::create([
                'book_request_id' => $bookRequest->id,
                'actor_id'        => $actorId,
                'action'          => $action,
                'metadata'        => array_merge($sortedMetadata, ['recorded_at' => $timestamp]),
                'latitude'        => $normalizedLat,
                'longitude'       => $normalizedLon,
                'previous_hash'   => $previousHash,
                'current_hash'    => $currentHash,
            ]);
        });
    }

    /**
     * Audit the entire transaction_records table to confirm no historical rows were altered.
     */
    public function verifyLedgerIntegrity(): array
    {
        $records = TransactionRecord::with('bookRequest')->orderBy('id')->get();
        $expectedPreviousHash = str_repeat('0', 64);

        foreach ($records as $record) {
            if ($record->previous_hash !== $expectedPreviousHash) {
                return [
                    'intact'    => false,
                    'broken_id' => $record->id,
                    'reason'    => "Chain broken at record #{$record->id}: previous_hash mismatch.",
                ];
            }

            $timestamp = $record->metadata['recorded_at'] ?? '';
            $cleanMetadata = collect($record->metadata)->except('recorded_at')->toArray();
            ksort($cleanMetadata);

            $recomputedHash = hash('sha256', json_encode([
                'previous_hash'   => $record->previous_hash,
                'book_request_id' => (int) $record->book_request_id,
                'book_id'         => (int) $record->bookRequest->book_id,
                'actor_id'        => (int) $record->actor_id,
                'action'          => $record->action,
                'latitude'        => $record->latitude !== null ? round((float) $record->latitude, 7) : null,
                'longitude'       => $record->longitude !== null ? round((float) $record->longitude, 7) : null,
                'metadata'        => $cleanMetadata,
                'timestamp'       => $timestamp,
            ], JSON_UNESCAPED_SLASHES));

            if (!hash_equals($record->current_hash, $recomputedHash)) {
                return [
                    'intact'    => false,
                    'broken_id' => $record->id,
                    'reason'    => "Data tampering detected at record #{$record->id}: SHA-256 digest mismatch.",
                ];
            }

            $expectedPreviousHash = $record->current_hash;
        }

        return [
            'intact'        => true,
            'total_records' => $records->count(),
            'message'       => 'All SHA-256 transaction hash links verified intact.',
        ];
    }
}