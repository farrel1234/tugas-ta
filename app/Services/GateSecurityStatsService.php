<?php

namespace App\Services;

use App\Models\VisitorLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GateSecurityStatsService
{
    /**
     * Mengambil statistik keamanan & cooldown untuk rentang bulan/tahun (halaman Analitik).
     */
    public function getMonthlySecurityStats(int|string $month, int|string $year, ?string $prodiFilter = null): array
    {
        $baseQuery = VisitorLog::query()
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year);

        if ($prodiFilter && $prodiFilter !== 'all') {
            $baseQuery->where('prodi', $prodiFilter);
        }

        $totalAttempts = (clone $baseQuery)->count();
        $cooldownQuery = (clone $baseQuery)->cooldownRejections();
        $totalCooldown = (clone $cooldownQuery)->count();
        $anomalyRatio = $totalAttempts > 0 ? round(($totalCooldown / $totalAttempts) * 100, 1) : 0.0;

        $topTriggers = $this->buildTopTriggers(
            (clone $cooldownQuery)->with('user:id,name,nim,prodi')->get()
        );

        $recentIncidents = (clone $cooldownQuery)
            ->with('user:id,name,nim,prodi')
            ->latest('created_at')
            ->take(15)
            ->get()
            ->map(fn (VisitorLog $log) => [
                'id' => $log->id,
                'time' => $log->created_at ? Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('d M Y, H:i:s') : '-',
                'scanned_code' => $log->scanned_code ?: '-',
                'name' => $log->user?->name ?? 'Tidak Dikenal',
                'nim' => $log->user?->nim ?? '-',
                'prodi' => $log->prodi ?: ($log->user?->prodi ?? '-'),
            ])
            ->values()
            ->all();

        return [
            'total_cooldown' => $totalCooldown,
            'total_attempts' => $totalAttempts,
            'anomaly_ratio' => $anomalyRatio,
            'top_triggers' => $topTriggers,
            'recent_incidents' => $recentIncidents,
        ];
    }

    /**
     * Mengambil statistik keamanan & cooldown untuk 1 tanggal spesifik (Live Traffic / Dashboard).
     */
    public function getDailySecurityStats(Carbon $date, ?int $knownTotalAttempts = null, ?int $knownCooldownCount = null): array
    {
        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $date->copy()->endOfDay();

        $totalAttempts = $knownTotalAttempts ?? VisitorLog::query()
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->count();

        if ($knownCooldownCount === 0) {
            return [
                'total_cooldown' => 0,
                'total_attempts' => $totalAttempts,
                'anomaly_ratio' => 0.0,
                'top_triggers' => [],
            ];
        }

        $cooldownLogs = VisitorLog::query()
            ->select(['id', 'user_id', 'scanned_code', 'prodi', 'status', 'created_at'])
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->cooldownRejections()
            ->with('user:id,name,nim,prodi')
            ->latest('created_at')
            ->get();

        $totalCooldown = $cooldownLogs->count();
        $anomalyRatio = $totalAttempts > 0 ? round(($totalCooldown / $totalAttempts) * 100, 1) : 0.0;

        return [
            'total_cooldown' => $totalCooldown,
            'total_attempts' => $totalAttempts,
            'anomaly_ratio' => $anomalyRatio,
            'top_triggers' => $this->buildTopTriggers($cooldownLogs),
        ];
    }

    /**
     * Menghitung daftar kartu/pengguna pemicu cooldown terbanyak secara konsisten di semua driver DB.
     */
    private function buildTopTriggers($cooldownLogs): array
    {
        if ($cooldownLogs->isEmpty()) {
            return [];
        }

        return $cooldownLogs
            ->groupBy(fn ($log) => $log->scanned_code ?: ('user_' . ($log->user_id ?? $log->id)))
            ->map(function ($group) {
                /** @var VisitorLog $latest */
                $latest = $group->sortByDesc('created_at')->first();
                return [
                    'scanned_code' => $latest->scanned_code ?: '-',
                    'name' => $latest->user?->name ?? 'Tidak Dikenal',
                    'nim' => $latest->user?->nim ?? '-',
                    'prodi' => $latest->prodi ?: ($latest->user?->prodi ?? '-'),
                    'total' => $group->count(),
                    'last_incident_at' => $latest->created_at
                        ? Carbon::parse($latest->created_at)->timezone('Asia/Jakarta')->format('d M Y, H:i:s')
                        : '-',
                    '_sort_ts' => $latest->created_at ? Carbon::parse($latest->created_at)->timestamp : 0,
                ];
            })
            ->sort(function ($a, $b) {
                if ($a['total'] === $b['total']) {
                    return $b['_sort_ts'] <=> $a['_sort_ts'];
                }
                return $b['total'] <=> $a['total'];
            })
            ->take(10)
            ->map(function ($item) {
                unset($item['_sort_ts']);
                return $item;
            })
            ->values()
            ->all();
    }
}
