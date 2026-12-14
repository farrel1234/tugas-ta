<?php

namespace App\Http\Controllers;

use App\Models\VisitorLog;
use App\Services\AnalyticsNlqService;
use App\Services\GateSecurityStatsService;
use App\Services\NimProdiMapper;
use App\Services\OccupancyAndHeatmapService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(
        Request $request,
        GateSecurityStatsService $securityStatsService,
        OccupancyAndHeatmapService $occupancyService
    )
    {
        $selectedMonth = $request->input('month', now()->format('m'));
        $selectedYear = $request->input('year', now()->format('Y'));
        $selectedProdi = $request->input('prodi', 'all');

        // Hanya hitung kunjungan valid ('Bisa Masuk'), kecualikan Ditolak (Cooldown) dan Gerbang Terkunci
        $validBaseQuery = VisitorLog::select(['id', 'user_id', 'scanned_code', 'prodi', 'status', 'created_at'])
            ->with('user:id,name,nim,prodi,gender,tanggal_lahir,kecamatan_domisili')
            ->validVisits()
            ->whereMonth('created_at', $selectedMonth)
            ->whereYear('created_at', $selectedYear);

        if ($selectedProdi && $selectedProdi !== 'all') {
            $validBaseQuery->where('prodi', $selectedProdi);
        }

        $logs = (clone $validBaseQuery)->get();

        // 1. Tren Harian (Line Chart)
        $dailyTrend = [];
        $daysInMonth = Carbon::create($selectedYear, $selectedMonth)->daysInMonth;
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $dailyTrend[$i] = 0;
        }
        foreach ($logs as $log) {
            $day = (int) Carbon::parse($log->created_at)->format('j');
            if (isset($dailyTrend[$day])) {
                $dailyTrend[$day]++;
            }
        }

        // 2. Gender (Doughnut Chart)
        $genderData = [
            'L' => 0,
            'P' => 0,
        ];
        foreach ($logs as $log) {
            if ($log->user && $log->user->gender === 'L') {
                $genderData['L']++;
            } elseif ($log->user && $log->user->gender === 'P') {
                $genderData['P']++;
            }
        }

        // 3. Umur Lengkap (Vertical Bar Chart)
        $ageGroups = [
            '17-19 Tahun' => 0,
            '20-22 Tahun' => 0,
            '23-25 Tahun' => 0,
            '>25 Tahun' => 0,
        ];

        foreach ($logs as $log) {
            if ($log->user && $log->user->tanggal_lahir) {
                $age = Carbon::parse($log->user->tanggal_lahir)->age;
                if ($age >= 17 && $age <= 19) {
                    $ageGroups['17-19 Tahun']++;
                } elseif ($age >= 20 && $age <= 22) {
                    $ageGroups['20-22 Tahun']++;
                } elseif ($age >= 23 && $age <= 25) {
                    $ageGroups['23-25 Tahun']++;
                } elseif ($age > 25) {
                    $ageGroups['>25 Tahun']++;
                }
            }
        }

        // 4. Wilayah Lengkap (Horizontal Bar Chart)
        $regionData = [];
        foreach ($logs as $log) {
            if ($log->user && $log->user->kecamatan_domisili) {
                $region = $log->user->kecamatan_domisili;
                $regionData[$region] = ($regionData[$region] ?? 0) + 1;
            }
        }
        arsort($regionData);

        // 5. Statistik Kunjungan per Prodi
        $prodiData = [];
        foreach ($logs as $log) {
            $prodi = $log->prodi ?: ($log->user?->prodi ?? NimProdiMapper::resolve($log->user?->nim ?? $log->scanned_code));
            $prodiData[$prodi] = ($prodiData[$prodi] ?? 0) + 1;
        }
        arsort($prodiData);

        // Daftar seluruh Prodi yang tersedia di data bulan/konfigurasi untuk dropdown filter
        $prodiList = collect(array_merge(
            NimProdiMapper::allProdiNames(),
            VisitorLog::whereNotNull('prodi')->distinct()->pluck('prodi')->all()
        ))->unique()->values()->all();

        // KPI Calculations (khusus kunjungan valid)
        $kpiTotal = count($logs);

        $kpiAvg = 0;
        $activeDays = count(array_filter($dailyTrend));
        if ($activeDays > 0) {
            $kpiAvg = round($kpiTotal / $activeDays, 1);
        }

        $hourTrend = [];
        foreach ($logs as $log) {
            $hour = Carbon::parse($log->created_at)->format('H:00');
            $hourTrend[$hour] = ($hourTrend[$hour] ?? 0) + 1;
        }
        $kpiPeakTime = '-';
        if (!empty($hourTrend)) {
            arsort($hourTrend);
            $kpiPeakTime = array_key_first($hourTrend);
        }

        $kpiDominant = '-';
        if (!empty($regionData) && max($regionData) > 0) {
            $kpiDominant = array_key_first($regionData);
        }

        // Statistik Keamanan & Cooldown Terpisah
        $securityStats = $securityStatsService->getMonthlySecurityStats($selectedMonth, $selectedYear, $selectedProdi);

        // Estimasi Okupansi Saat Ini (Dwell-Time Decay) & Heatmap Jam Ramai (60 Hari)
        $occupancy = $occupancyService->estimateCurrentOccupancy();
        $heatmap = $occupancyService->getBusyHourHeatmap(60, $selectedProdi);
        $nlqExamples = AnalyticsNlqService::exampleQuestions();

        // 6. Pagination Table Data (Log Kunjungan Valid Detail)
        $paginatedLogs = (clone $validBaseQuery)
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->onEachSide(1);

        $paginatedLogs->appends([
            'month' => $selectedMonth,
            'year' => $selectedYear,
            'prodi' => $selectedProdi,
        ])->fragment('log-kunjungan-detail');

        return view('admin.analytics', compact(
            'selectedMonth',
            'selectedYear',
            'selectedProdi',
            'prodiList',
            'dailyTrend',
            'genderData',
            'ageGroups',
            'regionData',
            'prodiData',
            'securityStats',
            'paginatedLogs',
            'kpiTotal',
            'kpiAvg',
            'kpiPeakTime',
            'kpiDominant',
            'occupancy',
            'heatmap',
            'nlqExamples'
        ));
    }

    /**
     * Asisten Tanya-Jawab Analitik Bahasa Indonesia (Rule-Based Intent & Slot Parser).
     */
    public function ask(Request $request, AnalyticsNlqService $nlqService): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:300'],
        ], [
            'question.required' => 'Silakan ketik pertanyaan analitik terlebih dahulu.',
        ]);

        return response()->json($nlqService->answer($validated['question']));
    }

    public function export(Request $request)
    {
        $type = $request->input('type');
        $month = $request->input('month', now()->format('m'));
        $year = $request->input('year', now()->format('Y'));
        $prodi = $request->input('prodi', 'all');

        $query = VisitorLog::with('user')
            ->validVisits()
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year);

        if ($prodi && $prodi !== 'all') {
            $query->where('prodi', $prodi);
        }

        $logs = $query->orderBy('created_at', 'desc')->get();
        $monthName = Carbon::create($year, $month)->translatedFormat('F');

        if ($type === 'excel') {
            return $this->exportExcel($logs, $monthName, $year);
        } elseif ($type === 'pdf') {
            return $this->exportPdf($logs, $monthName, $year, $prodi);
        } elseif ($type === 'csv') {
            return $this->exportCsv($logs, $monthName, $year);
        }

        return back()->with('error', 'Tipe ekspor tidak valid.');
    }

    private function exportExcel($logs, $monthName, $year)
    {
        $fileName = "Log_Kunjungan_{$monthName}_{$year}.xlsx";
        $tempPath = tempnam(sys_get_temp_dir(), 'export_log_') . '.xlsx';

        $writer = new \OpenSpout\Writer\XLSX\Writer();
        $writer->openToFile($tempPath);

        $headerStyle = (new \OpenSpout\Common\Entity\Style\Style())->withFontBold(true);

        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValuesWithStyle(
            ["LOG KUNJUNGAN VALID DETAIL - {$monthName} {$year}"],
            $headerStyle
        ));
        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([]));

        $headers = ['NO', 'WAKTU MASUK', 'NAMA PENGUNJUNG', 'NIM', 'PRODI', 'GENDER', 'UMUR', 'WILAYAH'];
        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValuesWithStyle($headers, $headerStyle));

        if ($logs->isEmpty()) {
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['-', '-', 'Tidak ada data kunjungan.', '-', '-', '-', '-', '-']));
        } else {
            foreach ($logs as $index => $log) {
                $age = ($log->user && $log->user->tanggal_lahir) ? Carbon::parse($log->user->tanggal_lahir)->age . ' Thn' : '-';
                $gender = '-';
                if ($log->user) {
                    $gender = $log->user->gender === 'L' ? 'Laki-laki' : ($log->user->gender === 'P' ? 'Perempuan' : '-');
                }
                $prodi = $log->prodi ?: ($log->user?->prodi ?? NimProdiMapper::resolve($log->user?->nim ?? $log->scanned_code));

                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                    $index + 1,
                    $log->created_at ? Carbon::parse($log->created_at)->format('d/m/Y H:i') : '-',
                    $log->user->name ?? 'Unknown / Guest',
                    $log->user->nim ?? '-',
                    $prodi,
                    $gender,
                    $age,
                    $log->user->kecamatan_domisili ?? '-',
                ]));
            }
        }

        $writer->close();

        return response()->download($tempPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function exportCsv($logs, $monthName, $year)
    {
        $fileName = "Log_Kunjungan_{$monthName}_{$year}.csv";

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['NO', 'WAKTU MASUK', 'NAMA PENGUNJUNG', 'NIM', 'PRODI', 'GENDER', 'UMUR', 'WILAYAH']);

            foreach ($logs as $index => $log) {
                $age = ($log->user && $log->user->tanggal_lahir) ? Carbon::parse($log->user->tanggal_lahir)->age . ' Thn' : '-';
                $gender = $log->user ? ($log->user->gender === 'L' ? 'Laki-laki' : ($log->user->gender === 'P' ? 'Perempuan' : '-')) : '-';
                $prodi = $log->prodi ?: ($log->user?->prodi ?? NimProdiMapper::resolve($log->user?->nim ?? $log->scanned_code));

                fputcsv($handle, [
                    $index + 1,
                    $log->created_at ? Carbon::parse($log->created_at)->format('d/m/Y H:i') : '-',
                    $log->user->name ?? 'Unknown / Guest',
                    $log->user->nim ?? '-',
                    $prodi,
                    $gender,
                    $age,
                    $log->user->kecamatan_domisili ?? '-',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function exportPdf($logs, $monthName, $year, $prodiFilter = 'all')
    {
        $fileName = "Log_Kunjungan_{$monthName}_{$year}.pdf";

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.exports.visitor_pdf', compact('logs', 'monthName', 'year', 'prodiFilter'))
            ->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }
}
