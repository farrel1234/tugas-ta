<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class KioskHeartbeat extends Model
{
    public const MAIN_KIOSK_KEY = 'main-kiosk';
    public const ONLINE_THRESHOLD_SECONDS = 60;

    protected $fillable = [
        'kiosk_key',
        'last_heartbeat_at',
        'client_status',
        'pending_offline_logs',
        'client_info',
    ];

    protected function casts(): array
    {
        return [
            'last_heartbeat_at' => 'datetime',
            'pending_offline_logs' => 'integer',
            'client_info' => 'array',
        ];
    }

    public static function getStatusSummary(string $kioskKey = self::MAIN_KIOSK_KEY): array
    {
        if (!Schema::hasTable('kiosk_heartbeats')) {
            return [
                'is_online' => false,
                'status_label' => 'Offline',
                'last_seen_text' => 'Belum pernah terhubung',
                'last_heartbeat_at' => null,
                'seconds_ago' => null,
                'pending_offline_logs' => 0,
                'client_status' => 'offline',
            ];
        }

        $hb = self::where('kiosk_key', $kioskKey)->first();
        if (!$hb || !$hb->last_heartbeat_at) {
            return [
                'is_online' => false,
                'status_label' => 'Offline',
                'last_seen_text' => 'Belum pernah terhubung',
                'last_heartbeat_at' => null,
                'seconds_ago' => null,
                'pending_offline_logs' => 0,
                'client_status' => 'offline',
            ];
        }

        $now = Carbon::now();
        $last = Carbon::parse($hb->last_heartbeat_at);
        $secondsAgo = max(0, (int) $last->diffInSeconds($now, false));
        $isOnline = $secondsAgo <= self::ONLINE_THRESHOLD_SECONDS;

        return [
            'is_online' => $isOnline,
            'status_label' => $isOnline ? 'Online' : 'Offline',
            'last_seen_text' => $last->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB (' . $last->diffForHumans() . ')',
            'last_heartbeat_at' => $last->toIso8601String(),
            'seconds_ago' => $secondsAgo,
            'pending_offline_logs' => (int) ($hb->pending_offline_logs ?? 0),
            'client_status' => $hb->client_status ?: ($isOnline ? 'online' : 'offline'),
            'client_info' => $hb->client_info ?? [],
        ];
    }
}
