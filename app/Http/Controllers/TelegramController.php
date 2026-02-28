<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TelegramController extends Controller
{
    public function handleWebhook(Request $request)
    {
        $update = $request->all();

        if (!isset($update['message'])) {
            return response()->json(['status' => 'no message']);
        }

        $message = $update['message'];
        $chatId = $message['chat']['id'];
        $text   = $message['text'] ?? '';

        // Handle /start
        if ($text === '/start') {
            $reply = "✅ Hello! Your Telegram chat ID is: {$chatId}";
            $this->sendMessage($chatId, $reply);
        }

        return response()->json(['status' => 'ok']);
    }

    private function sendMessage($chatId, $text)
    {
        $botToken = env('TELEGRAM_BOT_TOKEN');
        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

        \Illuminate\Support\Facades\Http::post($url, [
            'chat_id' => $chatId,
            'text'    => $text,
        ]);
    }
}