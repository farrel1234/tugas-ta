<?php

namespace App\Services;

use App\Models\VisitorLog;
use Carbon\Carbon;

class OccupancyAndHeatmapService
{
    public const FULL_DWELL_MINUTES = 90;
    public const MAX_DWELL_MINUTES = 180;

    /**
     * Menghitung estimasi jumlah pengunjung yang sedang berada di dalam ruangan
     * menggunakan model Piecewise Linear Dwell-Time Decay terhadap tap masuk valid.
     *
     * Aturan peluruhan:
     * - 0..90 menit sejak tap masuk: bobot = 1.0 (dianggap penuh di ruangan)
     * - 91..179 menit sejak tap masuk: bobot meluruh linear = (180 - selisih_menit) / 90
     * - >= 180 menit, atau sebelum jam buka (< 08:00), atau di luar hari/jam operasional (>= 22:00 / Minggu): bobot = 0.0
     * - Saat jeda layanan resmi (Senin-Kamis/Sabtu 17:00-18:30, Jumat 11:30-13:30 & 17:00-18:30): faktor redaman 0.25
     */
    public function estimateCurrentOccupancy(?Carbon $referenceTime = null, int $maxCapacity = 400): array
    {
        $now = ($referenceTime ? $referenceTime->copy() : Carbon::now('Asia/Jakarta'))
            ->timezone('Asia/Jakarta');

        $isClosed = $now->isSunday() || $now->hour < 8 || $now->hour >= 22;
        $isServiceBreak = $this->isInServiceBreak($now);

        if ($isClosed) {
            return [
                'estimated_count' => 0,
                'occupancy_pct' => 0.0,
                'status_label' => 'Tutup',
                'active_recent_taps' => 0,
                'decaying_taps' => 0,
                'is_service_break' => false,
                'is_closed' => true,
                'evaluated_at' => $now->format('H:i') . ' WIB',
            ];
        }

        $todayStart = $now->copy()->startOfDay()->setHour(7);
        $windowStart = $now->copy()->subMinutes(self::MAX_DWELL_MINUTES);
        if ($windowStart->lessThan($todayStart)) {
            $windowStart = $todayStart;
        }

        $recentLogs = VisitorLog::query()
            ->select(['id', 'created_at'])
            ->validVisits()
            ->whereBetween('created_at', [$windowStart, $now])
            ->get();

        $totalWeight = 0.0;
        $activeRecentTaps = 0;
        $decayingTaps = 0;

        foreach ($recentLogs as $log) {
            if (!$log->created_at) {
                continue;
            }
            $tapTime = Carbon::parse($log->created_at)->timezone('Asia/Jakarta');
            $elapsedMinutes = max(0, (int) $tapTime->diffInMinutes($now, false));

            if ($elapsedMinutes >= self::MAX_DWELL_MINUTES) {
                continue;
            }

            if ($elapsedMinutes <= self::FULL_DWELL_MINUTES) {
                $weight = 1.0;
                $activeRecentTaps++;
            } else {
                $weight = (self::MAX_DWELL_MINUTES - $elapsedMinutes) / (self::MAX_DWELL_MINUTES - self::FULL_DWELL_MINUTES);
                $decayingTaps++;
            }

            if ($isServiceBreak) {
                $weight *= 0.25;
            }

            $totalWeight += $weight;
        }

        $estimatedCount = (int) round($totalWeight);
        $safeCapacity = max(1, $maxCapacity);
        $occupancyPct = round(min(100, ($estimatedCount / $safeCapacity) * 100), 1);

        $statusLabel = 'Lengang';
        if ($occupancyPct >= 75) {
            $statusLabel = 'Padat';
        } elseif ($occupancyPct >= 40) {
            $statusLabel = 'Moderat';
        }

        return [
            'estimated_count' => $estimatedCount,
            'occupancy_pct' => $occupancyPct,
            'status_label' => $statusLabel,
            'active_recent_taps' => $activeRecentTaps,
            'decaying_taps' => $decayingTaps,
            'is_service_break' => $isServiceBreak,
            'is_closed' => false,
            'evaluated_at' => $now->format('H:i') . ' WIB',
        ];
    }

    /**
     * Membangun Heatmap Jam & Hari Ramai berdasarkan riwayat kunjungan valid selama N hari terakhir
     * serta perkiraan jam ramai hari ini (lintas PostgreSQL, MySQL, dan SQLite).
     */
    public function getBusyHourHeatmap(int $daysWindow = 60, ?string $prodiFilter = null, ?Carbon $referenceDate = null): array
    {
        $now = ($referenceDate ? $referenceDate->copy() : Carbon::now('Asia/Jakarta'))
            ->timezone('Asia/Jakarta');

        $windowEnd = $now->copy()->endOfDay();
        $windowStart = $now->copy()->subDays(max(7, $daysWindow))->startOfDay();

        $query = VisitorLog::query()
            ->select(['created_at'])
            ->validVisits()
            ->whereBetween('created_at', [$windowStart, $windowEnd]);

        if ($prodiFilter && $prodiFilter !== 'all') {
            $query->where('prodi', $prodiFilter);
        }

        $logs = $query->get();

        // Senin (1) sampai Sabtu (6), Jam 08:00 - 21:00 WIB
        $daysMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];
        $hours = range(8, 21);

        $matrix = [];
        foreach ($daysMap as $dayIso => $dayName) {
            $matrix[$dayIso] = [];
            foreach ($hours as $h) {
                $matrix[$dayIso][$h] = 0;
            }
        }

        $observedDatesByDow = [1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => []];
        $maxCount = 0;

        foreach ($logs as $log) {
            if (!$log->created_at) {
                continue;
            }
            $dt = Carbon::parse($log->created_at)->timezone('Asia/Jakarta');
            $dow = $dt->dayOfWeekIso;
            $hour = (int) $dt->format('G');

            if (!isset($matrix[$dow][$hour])) {
                continue;
            }

            $matrix[$dow][$hour]++;
            $observedDatesByDow[$dow][$dt->format('Y-m-d')] = true;
            if ($matrix[$dow][$hour] > $maxCount) {
                $maxCount = $matrix[$dow][$hour];
            }
        }

        $rows = [];
        $peakSlot = null;
        $quietSlot = null;

        foreach ($daysMap as $dayIso => $dayName) {
            $activeDayCount = max(1, count($observedDatesByDow[$dayIso]));
            $cells = [];

            foreach ($hours as $h) {
                $count = $matrix[$dayIso][$h];
                $avg = round($count / $activeDayCount, 1);
                $ratio = $maxCount > 0 ? ($count / $maxCount) : 0;

                $level = 0;
                if ($count > 0) {
                    if ($ratio >= 0.75) {
                        $level = 4;
                    } elseif ($ratio >= 0.50) {
                        $level = 3;
                    } elseif ($ratio >= 0.25) {
                        $level = 2;
                    } else {
                        $level = 1;
                    }
                }

                $hourLabel = sprintf('%02d:00', $h);
                $cells[] = [
                    'hour' => $h,
                    'hour_label' => $hourLabel,
                    'total' => $count,
                    'avg' => $avg,
                    'level' => $level,
                ];

                if ($peakSlot === null || $count > $peakSlot['total']) {
                    $peakSlot = [
                        'day' => $dayName,
                        'day_iso' => $dayIso,
                        'hour' => $h,
                        'hour_label' => $hourLabel,
                        'total' => $count,
                        'avg' => $avg,
                    ];
                }

                if ($count > 0 && ($quietSlot === null || $count < $quietSlot['total'])) {
                    $quietSlot = [
                        'day' => $dayName,
                        'day_iso' => $dayIso,
                        'hour' => $h,
                        'hour_label' => $hourLabel,
                        'total' => $count,
                        'avg' => $avg,
                    ];
                }
            }

            $rows[] = [
                'day_iso' => $dayIso,
                'day_name' => $dayName,
                'active_days' => count($observedDatesByDow[$dayIso]),
                'cells' => $cells,
            ];
        }

        // Perkiraan jam paling ramai untuk hari ini
        $todayIso = $now->isSunday() ? 1 : $now->dayOfWeekIso;
        $todayRow = collect($rows)->firstWhere('day_iso', $todayIso);
        $todayPeakHours = '10:00 - 14:00 WIB';
        if ($todayRow && !empty($todayRow['cells'])) {
            $sortedToday = collect($todayRow['cells'])->sortByDesc('total')->values();
            $topCell = $sortedToday->first();
            if ($topCell && $topCell['total'] > 0) {
                $endHour = min(22, $topCell['hour'] + 1);
                $todayPeakHours = sprintf('%02d:00 - %02d:00 WIB', $topCell['hour'], $endHour);
            }
        }

        return [
            'days_window' => $daysWindow,
            'total_samples' => $logs->count(),
            'hours' => array_map(fn ($h) => sprintf('%02d:00', $h), $hours),
            'rows' => $rows,
            'max_count' => $maxCount,
            'peak_slot' => ($peakSlot && $peakSlot['total'] > 0) ? $peakSlot : null,
            'quiet_slot' => $quietSlot,
            'today_day_name' => $daysMap[$todayIso] ?? 'Senin',
            'today_peak_hours' => $todayPeakHours,
        ];
    }

    private function isInServiceBreak(Carbon $time): bool
    {
        $hm = (int) $time->format('Hi');

        // Jeda sore setiap hari operasional: 17:00 - 18:30 WIB
        if ($hm >= 1700 && $hm < 1830) {
            return true;
        }

        // Jeda sholat Jumat: 11:30 - 13:30 WIB
        if ($time->isFriday() && $hm >= 1130 && $hm < 1330) {
            return true;
        }

        return false;
    }
}
