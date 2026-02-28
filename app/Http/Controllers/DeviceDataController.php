<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DeviceData;
use App\Models\TelegramRecipient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DeviceDataController extends Controller
{
    public function store(Request $request)
    {
        // 1️⃣ Validate ESP32 data
        $data = $request->validate([
            'device_id' => 'required|string',
            'fsr'       => 'required|integer',
            'lat'       => 'nullable|numeric',
            'lng'       => 'nullable|numeric',
            'speed'     => 'nullable|numeric',
            'equipped'  => 'nullable|boolean',
            'crash'     => 'nullable|boolean',
            'ax'        => 'nullable|numeric',
            'ay'        => 'nullable|numeric',
            'az'        => 'nullable|numeric',
            'gx'        => 'nullable|numeric',
            'gy'        => 'nullable|numeric',
            'gz'        => 'nullable|numeric',
        ]);

        // 2️⃣ Save to DB (unchanged)
        $record = DeviceData::create($data);

        // 3️⃣ Determine status
        if ($record->crash) {
            $statusKey = "crash";
        } elseif ($record->equipped) {
            $statusKey = "helmet_on";
        } else {
            $statusKey = "helmet_off";
        }

        // 4️⃣ Spam protection (per device)
        $cacheKey = "telegram_last_status_{$record->device_id}";
        $lastStatus = Cache::get($cacheKey);

        if ($lastStatus !== $statusKey) {

            $lat = $record->lat ?? 'N/A';
            $lng = $record->lng ?? 'N/A';
            $speed = $record->speed ?? 0;

            $mapsLink = ($lat !== 'N/A' && $lng !== 'N/A')
                ? "https://www.google.com/maps?q={$lat},{$lng}"
                : "Location not available";

            // Build message
            if ($statusKey === "crash") {
                $message = "🚨 Device {$record->device_id} CRASH!\n"
                         . "Speed: {$speed} km/h\n"
                         . "Location: {$mapsLink}";
            } elseif ($statusKey === "helmet_on") {
                $message = "✅ Device {$record->device_id} Helmet ON\n"
                         . "Speed: {$speed} km/h\n"
                         . "Location: {$mapsLink}";
            } else {
                $message = "⚠️ Device {$record->device_id} Helmet OFF\n"
                         . "Speed: {$speed} km/h\n"
                         . "Location: {$mapsLink}";
            }

            // 🔥 SEND TO ALL ACTIVE RECIPIENTS
            $botToken = env('TELEGRAM_BOT_TOKEN');

            $recipients = TelegramRecipient::where('is_active', 1)->get();

            foreach ($recipients as $recipient) {
                Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $recipient->chat_id,
                    'text'    => $message,
                ]);
            }

            Cache::put($cacheKey, $statusKey, now()->addHours(6));
        }

        return response()->json([
            'success' => true,
            'data'    => $record,
        ]);
    }


    // ===============================
    // DASHBOARD
    // ===============================
    public function dashboard()
    {
        $devices = DeviceData::latest()->take(50)->get();
        $recipients = TelegramRecipient::all();

        return view('dashboard', compact('devices', 'recipients'));
    }


    // ===============================
    // LATEST STATUS FOR AJAX
    // ===============================
    public function latestStatus()
    {
        $latest = DeviceData::latest()->first();

        return response()->json([
            'equipped' => $latest ? (bool)$latest->equipped : false,
            'lat'      => $latest->lat ?? null,
            'lng'      => $latest->lng ?? null,
            'avg_speed'=> $latest->speed ?? 0,
        ]);
    }


    // ===============================
    // ADD TELEGRAM RECIPIENT
    // ===============================
    public function storeTelegram(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'chat_id' => 'required|string'
        ]);

        TelegramRecipient::create([
            'name' => $request->name,
            'chat_id' => $request->chat_id,
            'is_active' => 1
        ]);

        return back()->with('success', 'Recipient added successfully.');
    }


    // ===============================
    // DELETE TELEGRAM RECIPIENT
    // ===============================
    public function deleteTelegram($id)
    {
        TelegramRecipient::findOrFail($id)->delete();
        return back()->with('success', 'Recipient deleted.');
    }

    public function sendLastInfo()
{
    $latest = DeviceData::latest()->first();

    if (!$latest) {
        return response()->json(['error' => 'No data available'], 400);
    }

    $this->sendTelegramMessage($latest);

    return response()->json(['success' => true]);
}


public function sendCurrentInfo()
{
    $latest = DeviceData::latest()->first();

    if (!$latest) {
        return response()->json(['error' => 'No data available'], 400);
    }

    // If helmet OFF → do not send
    if (!$latest->equipped) {
        return response()->json([
            'helmet_off' => true
        ]);
    }

    $this->sendTelegramMessage($latest);

    return response()->json(['success' => true]);
}


/* ===================================
   Reusable Telegram Sender Function
=================================== */
private function sendTelegramMessage($record)
{
    $botToken = env('TELEGRAM_BOT_TOKEN');

    $lat = $record->lat ?? 'N/A';
    $lng = $record->lng ?? 'N/A';
    $speed = $record->speed ?? 0;

    $mapsLink = ($lat !== 'N/A' && $lng !== 'N/A')
        ? "https://www.google.com/maps?q={$lat},{$lng}"
        : "Location not available";

    $status = $record->equipped ? "🪖 Helmet ON" : "⚠️ Helmet OFF";

    $message = "{$status}\n"
             . "Speed: {$speed} km/h\n"
             . "Location: {$mapsLink}";

    $recipients = \App\Models\TelegramRecipient::where('is_active', 1)->get();

    foreach ($recipients as $recipient) {
        \Illuminate\Support\Facades\Http::post(
            "https://api.telegram.org/bot{$botToken}/sendMessage",
            [
                'chat_id' => $recipient->chat_id,
                'text'    => $message,
            ]
        );
    }
}
}