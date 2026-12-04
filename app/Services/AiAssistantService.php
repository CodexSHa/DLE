<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiAssistantService
{
   public function ask(string $prompt, bool $forceFallback = false): array
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model', 'gemini-3.5-flash-lite');

        if (!$forceFallback && !empty($apiKey)) {
            $availableBooks = Book::where('status', 'available')
                ->latest()
                ->take(8)
                ->get(['title', 'author', 'location_name'])
                ->map(fn ($b) => "{$b->title} by {$b->author} (" . ($b->location_name ?? 'Area unspecified') . ')')
                ->implode('; ');

            $systemPrompt = "You are the helpful DLE (Digital Library Exchange) Book Sharing Assistant. "
                . "Answer concisely in 2-4 sentences. Rules: users must complete e-KYC before listing or borrowing books; "
                . "physical handoffs require entering the owner's 6-digit PIN (valid for 15 minutes) within a 200-meter GPS geofence; "
                . "all actions are recorded on a tamper-evident SHA-256 hash ledger; trust scores update from KYC, handoffs, returns, and reviews. "
                . "Currently available books: " . ($availableBooks ?: 'None listed yet') . ".";

                $models = array_values(array_unique([
                    $model,
                    'gemini-3.5-flash-lite',
                    'gemini-flash-lite-latest',
                ]));

            foreach ($models as $candidateModel) {
                try {
                    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$candidateModel}:generateContent";

                    $response = Http::withoutVerifying()
                        ->withHeaders([
                            'x-goog-api-key' => $apiKey,
                        ])
                        ->withOptions([
                            'force_ip_resolve' => 'v4',
                        ])
                        ->connectTimeout(5)
                        ->timeout(30)
                        ->post($endpoint, [
                            'contents' => [
                                [
                                    'parts' => [
                                        ['text' => $systemPrompt . "\n\nUser Question: " . $prompt],
                                    ],
                                ],
                            ],
                            'generationConfig' => [
                                'temperature' => 0.4,
                                'maxOutputTokens' => 300,
                            ],
                        ]);

                    if ($response->successful()) {
                        $reply = data_get($response->json(), 'candidates.0.content.parts.0.text');
                        if ($reply) {
                            return [
                                'mode'  => 'configured',
                                'label' => "Configured Gemini ({$candidateModel})",
                                'reply' => trim($reply),
                            ];
                        }
                    }

                    Log::warning('Gemini API fallback triggered', [
                        'model'  => $candidateModel,
                        'status' => $response->status(),
                        'body'   => $response->body(),
                    ]);

                    if (!in_array($response->status(), [404, 429, 503], true)) {
                        break;
                    }
                } catch (\Throwable $e) {
                    Log::warning("Gemini API exception on {$candidateModel}, trying next model: " . $e->getMessage());
                }
            }
        }

        return [
            'mode'  => 'fallback',
            'label' => $forceFallback ? 'Fallback Mode (Forced Test)' : 'Fallback Mode (Local DLE Engine)',
            'reply' => $this->generateFallbackResponse($prompt),
        ];
    }

    public function generateFallbackResponse(string $prompt): string
    {
        $q = strtolower(trim($prompt));

        if (str_contains($q, 'available') || str_contains($q, 'book') || str_contains($q, 'borrow') || str_contains($q, 'find')) {
            $books = Book::where('status', 'available')->latest()->take(3)->get();
            if ($books->isEmpty()) {
                return 'There are currently no books marked as available in the catalogue. Check back soon or list a book after completing e-KYC verification.';
            }
            $list = $books->map(fn ($b) => "\"{$b->title}\" by {$b->author} (" . ($b->location_name ?? 'Area unspecified') . ')')->implode(', ');
            return "Currently available books include: {$list}. Open any book page to inspect its 200m pickup geofence and submit a borrow request.";
        }

        if (str_contains($q, 'geofence') || str_contains($q, '200m') || str_contains($q, 'gps') || str_contains($q, 'pin') || str_contains($q, 'handoff')) {
            return 'When an owner approves a borrow request, DLE generates a 6-digit PIN valid for 15 minutes. During meetup, the borrower must submit that PIN while within 200 meters of the book\'s pinned GPS coordinates.';
        }

        if (str_contains($q, 'kyc') || str_contains($q, 'verify') || str_contains($q, 'identity')) {
            return 'Identity verification (e-KYC) is required before listing books or sending borrow requests. Submit your identification from your Dashboard so an administrator can approve your account.';
        }

        if (str_contains($q, 'trust') || str_contains($q, 'score') || str_contains($q, 'review') || str_contains($q, 'rating')) {
            return 'Every member starts with a 50.00 Trust Score. Completing e-KYC (+15), verified 200m geofence handoffs (+2 each), completed book returns (+3 each), and positive 1–5 star reviews automatically increase your Trust Score up to 100.';
        }

        if (str_contains($q, 'telegram') || str_contains($q, 'notification') || str_contains($q, 'alert')) {
            return 'You can link your Telegram Chat ID on your Profile or Requests page to receive instant bot notifications whenever someone requests your book, approves your request with a PIN, or sends a coordination message.';
        }

        if (str_contains($q, 'sha') || str_contains($q, 'hash') || str_contains($q, 'ledger')) {
            return 'Every request, approval, geofenced handoff, and return is hashed with SHA-256 and chained to the preceding record in the audit ledger so transaction history cannot be altered silently.';
        }

        return 'I am the DLE Assistant (Fallback Responder). Ask me about available books, e-KYC verification, 200m geofence handoff PINs, Trust Scores, Telegram alerts, or the SHA-256 ledger!';
    }
}