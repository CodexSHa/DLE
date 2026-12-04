<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

class TelegramController extends Controller
{
    public function index()
    {
        $botToken = (string) config('services.telegram.bot_token', '');
        $maskedToken = $botToken !== ''
            ? substr($botToken, 0, 8) . str_repeat('*', max(0, strlen($botToken) - 12)) . substr($botToken, -4)
            : 'Not Configured';

        $botInfo = null;
        if ($botToken !== '') {
            try {
                $res = Http::withoutVerifying()
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(6)
                    ->get("https://api.telegram.org/bot{$botToken}/getMe");

                if ($res->successful() && $res->json('ok')) {
                    $botInfo = $res->json('result');
                }
            } catch (\Throwable $e) {
                $botInfo = null;
            }
        }

        $linkedUsers = User::whereNotNull('telegram_chat_id')
            ->where('telegram_chat_id', '!=', '')
            ->orderBy('name')
            ->get();

        return view('admin.telegram.index', compact('botToken', 'maskedToken', 'botInfo', 'linkedUsers'));
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        $request->validate([
            'bot_token' => ['required', 'string', 'min:20', 'max:120'],
        ]);

        $newToken = trim($request->input('bot_token'));
        $envPath = base_path('.env');

        if (file_exists($envPath)) {
            $envContent = file_get_contents($envPath);
            if (preg_match('/^TELEGRAM_BOT_TOKEN=.*$/m', $envContent)) {
                $envContent = preg_replace('/^TELEGRAM_BOT_TOKEN=.*$/m', "TELEGRAM_BOT_TOKEN={$newToken}", $envContent);
            } else {
                $envContent .= PHP_EOL . "TELEGRAM_BOT_TOKEN={$newToken}" . PHP_EOL;
            }
            file_put_contents($envPath, $envContent);
            Artisan::call('config:clear');
        }

        return back()->with('success', 'TELEGRAM_BOT_TOKEN updated in .env and configuration cache cleared.');
    }

    public function sendTestPing(Request $request): RedirectResponse
    {
        $request->validate([
            'chat_id' => ['required', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $botToken = (string) config('services.telegram.bot_token', '');
        if ($botToken === '') {
            return back()->with('error', 'TELEGRAM_BOT_TOKEN is not set.');
        }

        $text = $request->input('message') ?: '🔔 <b>DLE Admin Test Ping:</b> Telegram Bot notification channel is active!';

        try {
            $response = Http::withoutVerifying()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(8)
                ->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id'    => trim($request->input('chat_id')),
                    'text'       => $text,
                    'parse_mode' => 'HTML',
                ]);

            if ($response->successful()) {
                return back()->with('success', 'Test Telegram message delivered successfully.');
            }

            return back()->with('error', 'Telegram API error: ' . ($response->json('description') ?? 'HTTP ' . $response->status()));
        } catch (\Throwable $e) {
            return back()->with('error', 'Connection error: ' . $e->getMessage());
        }
    }

    public function broadcast(Request $request): RedirectResponse
    {
        $request->validate([
            'broadcast_message' => ['required', 'string', 'max:1000'],
        ]);

        $botToken = (string) config('services.telegram.bot_token', '');
        if ($botToken === '') {
            return back()->with('error', 'TELEGRAM_BOT_TOKEN is not set.');
        }

        $users = User::whereNotNull('telegram_chat_id')->where('telegram_chat_id', '!=', '')->get();
        $sent = 0;

        foreach ($users as $user) {
            try {
                $res = Http::withoutVerifying()
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(6)
                    ->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                        'chat_id'    => $user->telegram_chat_id,
                        'text'       => "📢 <b>DLE System Announcement:</b>\n" . e($request->input('broadcast_message')),
                        'parse_mode' => 'HTML',
                    ]);
                if ($res->successful()) {
                    $sent++;
                }
            } catch (\Throwable $e) {
                // Skip unreachable recipient
            }
        }

        return back()->with('success', "Announcement delivered to {$sent} of {$users->count()} linked member(s).");
    }
}