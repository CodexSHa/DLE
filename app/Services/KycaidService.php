<?php

namespace App\Services;

use App\Models\Kyc;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;

class KycaidService
{
    protected string $baseUrl;
    protected string $apiKey;

    public function __construct()
    {
        $this->baseUrl = (string) config('services.kycaid.base_url', 'https://api.kycaid.com');
        $this->apiKey  = (string) config('services.kycaid.api_key', '');
    }

    protected function client()
    {
        return Http::withoutVerifying()
            ->withOptions([
                'force_ip_resolve' => 'v4',
            ])
            ->timeout(15)
            ->baseUrl($this->baseUrl)
            ->withHeaders([
                'API-Key' => $this->apiKey,
                'Accept'  => 'application/json',
            ]);
    }

    public function createApplicant(array $data)
    {
        return $this->client()->post('/applicants', $data)->json();
    }

    public function uploadFile(UploadedFile $file, string $type = 'FRONT_SIDE')
    {
        $response = Http::withoutVerifying()
            ->withOptions([
                'force_ip_resolve' => 'v4',
            ])
            ->timeout(15)
            ->withHeaders([
                'API-Key' => $this->apiKey,
            ])->attach(
                'file',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName()
            )->post($this->baseUrl . '/files', [
                'type' => $type,
            ]);

        return $response->json();
    }

    public function createDocument(array $data)
    {
        return $this->client()->post('/documents', $data)->json();
    }

    public function createVerification(array $data)
    {
        return $this->client()->post('/verifications', $data)->json();
    }

    public function updateVerificationStatus(string $verificationId, string $status, ?array $declineReasons = null)
    {
        $payload = [
            'verification_status' => $status, // 'approved' or 'declined'
            'callback_enabled'    => true,
        ];

        if ($declineReasons) {
            $payload['decline_reasons'] = $declineReasons;
        }

        return $this->client()
            ->post("/verifications/{$verificationId}/status", $payload)
            ->json();
    }

    public function createFormUrl(string $applicantId, ?string $formId = null)
    {
        $formId = $formId ?? config('services.kycaid.form_id');

        if (!$formId) {
            throw new \Exception('KYCAID_FORM_ID is missing in configuration or .env file.');
        }

        $response = $this->client()->post("/forms/{$formId}/urls", [
            'applicant_id' => $applicantId,
        ]);

        return $response->json();
    }

    public function syncApplicantFiles(Kyc $kyc): void
    {
        if (!$kyc->kycaid_applicant_id || !$this->apiKey) {
            return;
        }

        if ($kyc->id_document_path && $kyc->selfie_path) {
            return;
        }

        $applicant = $this->client()
            ->get("/applicants/{$kyc->kycaid_applicant_id}")
            ->json();

        if (!is_array($applicant)) {
            return;
        }

        $docFileRef = null;
        $selfieFileRef = null;

        // 1. Inspect documents attached to the KYCAID applicant
        foreach ($applicant['documents'] ?? [] as $doc) {
            $docData = is_string($doc)
                ? $this->client()->get("/documents/{$doc}")->json()
                : $doc;

            if (!is_array($docData)) {
                continue;
            }

            $type = strtoupper((string) ($docData['type'] ?? ''));
            $frontRef = $docData['front_side_id'] ?? $docData['front_side'] ?? null;

            if ($frontRef && in_array($type, ['SELFIE', 'LIVENESS', 'FACIAL'], true)) {
                $selfieFileRef ??= $frontRef;
            } elseif ($frontRef) {
                $docFileRef ??= $frontRef;
            }
        }

        // 2. Check direct selfie / liveness fields on the applicant payload
        $selfieFileRef ??= $applicant['selfie_id']
            ?? $applicant['selfie']
            ?? $applicant['liveness_id']
            ?? $applicant['liveness']
            ?? null;

        $updates = [];

        if (!$kyc->id_document_path && $docFileRef) {
            $storedDoc = $this->downloadAndStoreFile($docFileRef, "kyc-documents/doc_{$kyc->user_id}");
            if ($storedDoc) {
                $updates['id_document_path'] = $storedDoc;
            }
        }

        if (!$kyc->selfie_path && $selfieFileRef) {
            $storedSelfie = $this->downloadAndStoreFile($selfieFileRef, "kyc-documents/selfie_{$kyc->user_id}");
            if ($storedSelfie) {
                $updates['selfie_path'] = $storedSelfie;
            }
        }

        if (!empty($updates)) {
            $kyc->update($updates);
        }
    }

    protected function downloadAndStoreFile(string $fileIdOrUrl, string $basePath): ?string
    {
        $url = str_starts_with($fileIdOrUrl, 'http')
            ? $fileIdOrUrl
            : rtrim($this->baseUrl, '/') . '/files/' . ltrim($fileIdOrUrl, '/');

        $response = Http::withoutVerifying()
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->timeout(15)
            ->withHeaders(['API-Key' => $this->apiKey])
            ->get($url);

        if (!$response->successful()) {
            return null;
        }

        $contentType = strtolower((string) $response->header('Content-Type'));

        // If KYCAID returns JSON metadata containing a signed download URL, fetch the binary file
        if (str_contains($contentType, 'application/json')) {
            $signedUrl = $response->json('url') ?? $response->json('download_url');
            if (!$signedUrl) {
                return null;
            }

            $response = Http::withoutVerifying()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->get($signedUrl);

            if (!$response->successful()) {
                return null;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
        }

        $ext = match (true) {
            str_contains($contentType, 'pdf') => 'pdf',
            str_contains($contentType, 'png') => 'png',
            str_contains($contentType, 'webp') => 'webp',
            default => 'jpg',
        };

        $relativePath = "{$basePath}_" . time() . ".{$ext}";
        Storage::disk('public')->put($relativePath, $response->body());

        return $relativePath;
    }
}