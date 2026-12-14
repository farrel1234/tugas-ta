<?php

namespace App\Http\Controllers;

use App\Models\KioskSetting;
use App\Models\Menu;
use App\Models\User;
use App\Models\VisitorLog;
use App\Services\NimProdiMapper;
use App\Services\OccupancyAndHeatmapService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KioskController extends Controller
{
    /**
     * Menampilkan halaman utama Kiosk / Digital Signage dengan data dinamis dari database.
     */
    public function index(OccupancyAndHeatmapService $occupancyService)
    {
        $menus = Menu::with(['steps' => fn ($q) => $q->orderBy('step_order', 'asc')])
            ->orderByNaturalNum()
            ->get();

        $libraryData = $menus->map(function ($menu) {
            $steps = $menu->steps->map(function ($step) use ($menu) {
                return [
                    'id' => $step->id,
                    'order' => $step->step_order,
                    'text' => $step->text ?: ($menu->title),
                    'img' => $step->image_url,
                ];
            })->values()->all();

            // Fallback jika menu baru belum memiliki slide
            if (empty($steps)) {
                $steps = [
                    [
                        'id' => 0,
                        'order' => 1,
                        'text' => $menu->desc ?: $menu->title,
                        'img' => asset('templating/img/polibatam.png'),
                    ],
                ];
            }

            return [
                'id' => $menu->id,
                'num' => $menu->num,
                'title' => $menu->title,
                'desc' => $menu->desc ?: '',
                'steps' => $steps,
            ];
        })->values()->all();

        $setting = KioskSetting::current();
        $maxTankCapacity = max(1, (int) ($setting->max_tank_capacity ?? 400));

        // Data awal Traffic Tank Silinder hari ini (1 query teragregasi, kecualikan Cooldown & Terkunci)
        $today = Carbon::today('Asia/Jakarta');
        $dayStart = $today->copy()->startOfDay();
        $dayEnd = $today->copy()->endOfDay();

        $statusCounts = VisitorLog::whereBetween('created_at', [$dayStart, $dayEnd])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $bisaMasuk = (int) ($statusCounts[VisitorLog::STATUS_VALID] ?? 0);
        $belumPerpanjang = (int) ($statusCounts[VisitorLog::STATUS_EXPIRED] ?? 0);
        $belumDaftar = (int) ($statusCounts[VisitorLog::STATUS_UNREGISTERED] ?? 0);
        $totalVisitors = $bisaMasuk + $belumPerpanjang + $belumDaftar;
        $capacityPct = $totalVisitors > 0 ? round(($totalVisitors / $maxTankCapacity) * 100, 1) : 0;

        $pctGreen = $totalVisitors > 0 ? round(($bisaMasuk / $totalVisitors) * 100, 1) : 0;
        $pctGray = $totalVisitors > 0 ? round(($belumPerpanjang / $totalVisitors) * 100, 1) : 0;
        $pctRed = $totalVisitors > 0 ? round(($belumDaftar / $totalVisitors) * 100, 1) : 0;

        $trafficData = [
            'total' => $totalVisitors,
            'max_tank_capacity' => $maxTankCapacity,
            'capacity_percentage' => $capacityPct,
            'status_counts' => [
                'bisa_masuk' => $bisaMasuk,
                'belum_perpanjang' => $belumPerpanjang,
                'belum_daftar' => $belumDaftar,
            ],
            'status_percentages' => [
                'bisa_masuk' => $pctGreen,
                'belum_perpanjang' => $pctGray,
                'belum_daftar' => $pctRed,
            ],
        ];

        // Data Demografi & Top Prodi Pengunjung Unik Hari Ini
        $demographicData = $this->getDemographicDataArray();

        // Top Prodi hari ini (hanya tap valid Bisa Masuk)
        $topProdi = VisitorLog::select('prodi', DB::raw('count(*) as total'))
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->where('status', VisitorLog::STATUS_VALID)
            ->whereNotNull('prodi')
            ->groupBy('prodi')
            ->orderByDesc('total')
            ->take(5)
            ->get()
            ->map(fn ($row) => [
                'prodi' => $row->prodi,
                'total' => (int) $row->total,
            ])
            ->values()
            ->all();

        // Leaderboard Pahlawan Literasi bulan ini (hanya tap valid Bisa Masuk)
        $currentMonth = Carbon::now('Asia/Jakarta');
        $topVisitors = VisitorLog::select('user_id', DB::raw('count(*) as total_kunjungan'))
            ->whereNotNull('user_id')
            ->whereMonth('created_at', $currentMonth->month)
            ->whereYear('created_at', $currentMonth->year)
            ->where('status', VisitorLog::STATUS_VALID)
            ->groupBy('user_id')
            ->orderByDesc('total_kunjungan')
            ->take(3)
            ->with('user:id,name,nim,prodi')
            ->get()
            ->map(fn ($log, $idx) => [
                'rank' => $idx + 1,
                'user_id' => $log->user_id,
                'name' => $log->user?->name ?? 'Mahasiswa',
                'nim' => $log->user?->nim ?? '-',
                'prodi' => $log->user?->prodi ?? NimProdiMapper::resolve($log->user?->nim),
                'total' => (int) $log->total_kunjungan,
            ])
            ->values()
            ->all();

        $kioskSettings = $setting->toPublicPayload();
        $occupancy = $occupancyService->estimateCurrentOccupancy(null, $maxTankCapacity);
        $heatmap = $occupancyService->getBusyHourHeatmap(60);
        $busyForecast = [
            'today_day_name' => $heatmap['today_day_name'] ?? 'Hari Ini',
            'today_peak_hours' => $heatmap['today_peak_hours'] ?? '10:00 - 14:00 WIB',
        ];

        return view('kiosk.index', compact(
            'libraryData',
            'trafficData',
            'demographicData',
            'topProdi',
            'topVisitors',
            'kioskSettings',
            'occupancy',
            'busyForecast'
        ));
    }

    /**
     * Mengambil data analitik demografi pemustaka dari database lokal.
     */
    public function getDemographicStats()
    {
        return response()->json($this->getDemographicDataArray());
    }

    /**
     * Membangun payload statistik demografi pengunjung unik gerbang hari ini (Opsi B).
     * Mengecualikan seluruh penolakan cooldown karena memfilter status 'Bisa Masuk'.
     */
    private function getDemographicDataArray(): array
    {
        $today = Carbon::today('Asia/Jakarta');

        $uniqueUserIds = VisitorLog::whereBetween('created_at', [$today->copy()->startOfDay(), $today->copy()->endOfDay()])
            ->where('status', VisitorLog::STATUS_VALID)
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        $totalUniqueVisitors = $uniqueUserIds->count();

        $visitors = $uniqueUserIds->isEmpty()
            ? collect()
            : User::select(['id', 'nim', 'prodi', 'gender', 'tanggal_lahir', 'kecamatan_domisili'])
                ->whereIn('id', $uniqueUserIds)
                ->get();

        // 1. Rasio Gender Hari Ini (Pengunjung Unik)
        $maleCount = $visitors->where('gender', 'L')->count();
        $femaleCount = $visitors->where('gender', 'P')->count();
        $malePct = $totalUniqueVisitors > 0 ? round(($maleCount / $totalUniqueVisitors) * 100, 1) : 0;
        $femalePct = $totalUniqueVisitors > 0 ? round(($femaleCount / $totalUniqueVisitors) * 100, 1) : 0;

        $genderRatio = [
            'L' => $maleCount,
            'P' => $femaleCount,
            'L_pct' => $malePct,
            'P_pct' => $femalePct,
            'total' => $totalUniqueVisitors,
        ];

        // 2. Kelompok Umur Hari Ini
        $ageGroupsCount = [
            '20-22 Tahun' => 0,
            '17-19 Tahun' => 0,
            '23+ Tahun' => 0,
        ];

        foreach ($visitors as $v) {
            if ($v->tanggal_lahir) {
                $age = Carbon::parse($v->tanggal_lahir)->age;
                if ($age >= 17 && $age <= 19) {
                    $ageGroupsCount['17-19 Tahun']++;
                } elseif ($age >= 20 && $age <= 22) {
                    $ageGroupsCount['20-22 Tahun']++;
                } elseif ($age >= 23) {
                    $ageGroupsCount['23+ Tahun']++;
                }
            }
        }

        arsort($ageGroupsCount);
        $topAgeGroups = collect($ageGroupsCount)->take(3)->map(function ($val, $key) {
            return ['group' => $key, 'total' => $val];
        })->values()->all();

        // 3. Top 3 Wilayah Asal Pengunjung Hari Ini
        $topRegions = $visitors->whereNotNull('kecamatan_domisili')
            ->groupBy('kecamatan_domisili')
            ->map(function ($group, $kecamatan) {
                return [
                    'kecamatan_domisili' => $kecamatan,
                    'total' => $group->count(),
                ];
            })
            ->sortByDesc('total')
            ->take(3)
            ->values()
            ->all();

        // 4. Top Prodi Pengunjung Unik Hari Ini
        $topProdi = $visitors->map(function ($v) {
            return NimProdiMapper::resolve($v->nim, $v->prodi);
        })
            ->countBy()
            ->sortDesc()
            ->take(5)
            ->map(function ($count, $prodiName) {
                return [
                    'prodi' => $prodiName,
                    'total' => $count,
                ];
            })
            ->values()
            ->all();

        $badgeText = $totalUniqueVisitors > 0 ? $totalUniqueVisitors . ' Pengunjung' : 'Live Hari Ini';

        return [
            'month_name' => $badgeText,
            'badge' => $badgeText,
            'total_members' => $totalUniqueVisitors,
            'gender' => $genderRatio,
            'age_groups' => $topAgeGroups,
            'regions' => $topRegions,
            'top_prodi' => $topProdi,
        ];
    }
}
