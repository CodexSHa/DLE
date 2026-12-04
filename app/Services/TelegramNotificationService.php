<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramNotificationService
{
    public function sendToUser(?User $user, string $message): array
    {
        $botToken = config('services.telegram.bot_token');

        if (!$botToken) {
            return [
                'sent'  => false,
                'reason'   => 'TELEGRAM_BOT_TOKEN is not configured in .env.',
            ];
        }

        if (!$user || !$user->telegram_chat_id) {
            return [
                'sent'  => false,
                'reason'   => 'Recipient has not linked a Telegram Chat ID.',
            ];
        }

        try {
            $response = Http::timeout(8)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id'   =>  $user->telegram_chat_id,
                'text'      =>  $message,
                'parse_mode'=>  'HTML',
            ]);

            if ($response->successful()) {
                return ['sent' => true, 'reason' => 'Delivered via Telegram Bot API.'];
            }

            Log::warning('Telegram API error', ['status' => $response->status(), 'body' => $response->body()]);

            return [
                'sent'  => false,
                'reason'=> 'Telegram API rejected request: ' . ($response->json('description') ?? 'HTTP' . $response->status()),
            ];
        } catch (\Throwable $e) {
            Log::error('Telegram notification exception: ' . $e->getMessage());

            return [
                'sent'  => false,
                'reason'=> 'Connection error reaching Telegram API.',
            ];
        }
    }
}