<?php

namespace App\Http\Controllers;

use App\Models\KioskHeartbeat;
use App\Models\KioskSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KioskSettingController extends Controller
{
    /**
     * Menampilkan halaman Pengaturan Kiosk, Running Text, & Remote Control Gerbang.
     */
    public function index()
    {
        $setting = KioskSetting::current();
        $heartbeat = KioskHeartbeat::getStatusSummary();

        return view('admin.kiosk-settings', compact('setting', 'heartbeat'));
    }

    /**
     * Memperbarui konfigurasi dinamis Kiosk & Gerbang.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'max_tank_capacity' => ['required', 'integer', 'min:10', 'max:10000'],
            'cooldown_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
            'gate_mode' => ['required', 'in:normal,event_free,locked'],
            'emergency_active' => ['nullable', 'boolean'],
            'emergency_message' => ['nullable', 'string', 'max:1000'],
            'ticker_texts' => ['nullable', 'array'],
            'ticker_texts.*' => ['nullable', 'string', 'max:500'],
            'ticker_actives' => ['nullable', 'array'],
        ], [
            'max_tank_capacity.required' => 'Target kapasitas tangki wajib diisi.',
            'cooldown_seconds.required' => 'Durasi cooldown wajib diisi.',
            'gate_mode.in' => 'Mode gerbang tidak valid.',
        ]);

        $tickerItems = [];
        $texts = $request->input('ticker_texts', []);
        $actives = $request->input('ticker_actives', []);

        if (is_array($texts)) {
            foreach ($texts as $idx => $rawText) {
                $cleanText = trim((string) $rawText);
                if ($cleanText === '') {
                    continue;
                }
                $tickerItems[] = [
                    'id' => 'ticker-' . ($idx + 1),
                    'text' => $cleanText,
                    'active' => isset($actives[$idx]) && (string) $actives[$idx] === '1',
                ];
            }
        }

        if (empty($tickerItems)) {
            $tickerItems = KioskSetting::defaultTickerMessages();
        }

        $setting = KioskSetting::query()->first() ?? new KioskSetting();
        $payload = [
            'ticker_messages' => $tickerItems,
            'max_tank_capacity' => (int) $validated['max_tank_capacity'],
            'cooldown_seconds' => (int) $validated['cooldown_seconds'],
            'gate_mode' => $validated['gate_mode'],
        ];

        if ($request->has('emergency_active')) {
            $emergencyActive = $request->boolean('emergency_active');
            $emergencyMessage = trim((string) ($validated['emergency_message'] ?? ''));
            if ($emergencyActive && $emergencyMessage === '') {
                $emergencyMessage = KioskSetting::DEFAULT_EMERGENCY_MESSAGE;
            }
            $payload['emergency_active'] = $emergencyActive;
            $payload['emergency_message'] = $emergencyMessage !== '' ? $emergencyMessage : null;
        }

        $setting->fill($payload);
        $setting->save();

        KioskSetting::clearCache();

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Pengaturan Kiosk & Gerbang berhasil disimpan dan langsung tersinkron ke layar TV.');
    }

    /**
     * Memicu perintah Remote Refresh satu kali pada layar Kiosk melalui token unik.
     */
    public function remoteRefresh(Request $request)
    {
        $setting = KioskSetting::query()->first() ?? KioskSetting::create([
            'ticker_messages' => KioskSetting::defaultTickerMessages(),
            'max_tank_capacity' => 400,
            'cooldown_seconds' => 30,
            'gate_mode' => KioskSetting::GATE_MODE_NORMAL,
        ]);

        $token = (string) Str::uuid();
        $setting->update([
            'force_refresh_token' => $token,
            'refresh_requested_at' => now(),
        ]);

        KioskSetting::clearCache();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'force_refresh_token' => $token,
                'message' => 'Perintah Remote Refresh dikirim ke layar Kiosk.',
            ]);
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Sinyal Remote Refresh berhasil dikirim ke layar TV Kiosk.');
    }

    /**
     * Memperbarui pengumuman darurat atau mode gerbang secara cepat dari Panel Remote Control.
     */
    public function quickRemoteAction(Request $request)
    {
        $validated = $request->validate([
            'gate_mode' => ['nullable', 'in:normal,event_free,locked'],
            'emergency_active' => ['nullable', 'boolean'],
            'emergency_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $setting = KioskSetting::query()->first() ?? KioskSetting::create([
            'ticker_messages' => KioskSetting::defaultTickerMessages(),
            'max_tank_capacity' => 400,
            'cooldown_seconds' => 30,
            'gate_mode' => KioskSetting::GATE_MODE_NORMAL,
        ]);

        $updates = [];
        if (isset($validated['gate_mode'])) {
            $updates['gate_mode'] = $validated['gate_mode'];
        }
        if ($request->has('emergency_active')) {
            $updates['emergency_active'] = $request->boolean('emergency_active');
        }
        if ($request->has('emergency_message')) {
            $cleanEmergencyMsg = trim((string) $request->input('emergency_message'));
            $updates['emergency_message'] = $cleanEmergencyMsg !== '' ? $cleanEmergencyMsg : null;
        }

        $willBeEmergencyActive = array_key_exists('emergency_active', $updates)
            ? (bool) $updates['emergency_active']
            : (bool) $setting->emergency_active;
        $resultingEmergencyMsg = array_key_exists('emergency_message', $updates)
            ? $updates['emergency_message']
            : $setting->emergency_message;

        if ($willBeEmergencyActive && trim((string) ($resultingEmergencyMsg ?? '')) === '') {
            $updates['emergency_message'] = KioskSetting::DEFAULT_EMERGENCY_MESSAGE;
        }

        if (!empty($updates)) {
            $setting->update($updates);
            KioskSetting::clearCache();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Status Remote Control Kiosk berhasil diperbarui.',
                'settings' => $setting->fresh()->toPublicPayload(),
            ]);
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Status Remote Control Kiosk berhasil diperbarui.');
    }

    /**
     * Endpoint JSON untuk memantau status Heartbeat layar Kiosk secara langsung di Admin.
     */
    public function heartbeatStatus(): JsonResponse
    {
        return response()->json([
            'heartbeat' => KioskHeartbeat::getStatusSummary(),
            'settings' => KioskSetting::current()->toPublicPayload(),
        ]);
    }
}
