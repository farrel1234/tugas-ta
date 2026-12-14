<?php

namespace App\Services;

use App\Models\User;
use App\Models\VisitorLog;
use Carbon\Carbon;

class AnalyticsNlqService
{
    public function __construct(
        protected GateSecurityStatsService $securityStatsService,
        protected OccupancyAndHeatmapService $occupancyAndHeatmapService
    ) {
    }

    /**
     * Daftar contoh pertanyaan siap klik untuk halaman Analitik Admin.
     */
    public static function exampleQuestions(): array
    {
        return [
            'Berapa pengunjung D4 TRPL bulan ini?',
            'Berapa pengunjung perempuan dari Batam Kota bulan ini?',
            'Siapa yang paling sering ditolak cooldown minggu ini?',
            'Jam paling ramai hari Jumat?',
            'Berapa anggota akan expired dalam 7 hari?',
            'Berapa estimasi pengunjung di dalam ruangan sekarang?',
        ];
    }

    /**
     * Menerjemahkan pertanyaan bahasa Indonesia menjadi kueri terstruktur yang aman
     * menggunakan Intent & Slot Parsing (tanpa API eksternal & bebas SQL Injection).
     */
    public function answer(string $rawQuestion, ?Carbon $referenceTime = null): array
    {
        $now = ($referenceTime ? $referenceTime->copy() : Carbon::now('Asia/Jakarta'))
            ->timezone('Asia/Jakarta');

        $question = trim($rawQuestion);
        $normalized = mb_strtolower($question, 'UTF-8');

        $slots = $this->extractSlots($normalized, $now);
        $intent = $this->detectIntent($normalized, $slots);

        return match ($intent) {
            'occupancy_now' => $this->handleOccupancyIntent($slots, $now),
            'busy_hours' => $this->handleBusyHoursIntent($normalized, $slots, $now),
            'cooldown_top' => $this->handleCooldownIntent($slots),
            'expiry_soon' => $this->handleExpiryIntent($normalized, $slots, $now),
            'suspended_lulus' => $this->handleSuspendedIntent($slots),
            'top_prodi' => $this->handleTopProdiIntent($slots),
            default => $this->handleVisitCountIntent($slots),
        };
    }

    private function detectIntent(string $text, array $slots): string
    {
        if (preg_match('/(sekarang|saat ini|di dalam ruangan|didalam ruangan|okupansi|penuh)/u', $text)) {
            return 'occupancy_now';
        }
        if (preg_match('/(jam|waktu|pukul).*(ramai|sibuk|padat|sepi|puncak)|(ramai|sibuk|sepi).*(jam|hari|senin|selasa|rabu|kamis|jumat|sabtu)/u', $text)) {
            return 'busy_hours';
        }
        if (preg_match('/(cooldown|anomali|anti.?passback|tap berulang|ditolak.*(jeda|cooldown))/u', $text)) {
            return 'cooldown_top';
        }
        if (preg_match('/(expired|kadaluarsa|kedaluwarsa|masa berlaku|akan habis|perpanjang|h-?7|h-?14|h-?30)/u', $text)) {
            return 'expiry_soon';
        }
        if (preg_match('/(lulus|alumni|tunda|ditunda)/u', $text)) {
            return 'suspended_lulus';
        }
        if (preg_match('/(prodi|jurusan).*(terbanyak|teramai|teratas|top|paling banyak)|(top prodi)/u', $text)) {
            return 'top_prodi';
        }

        return 'visit_count';
    }

    private function extractSlots(string $text, Carbon $now): array
    {
        // 1. Periode Waktu
        $periodLabel = $now->translatedFormat('F Y');
        $start = $now->copy()->startOfMonth();
        $end = $now->copy()->endOfMonth();

        if (str_contains($text, 'hari ini') || str_contains($text, 'sekarang')) {
            $periodLabel = 'Hari Ini (' . $now->format('d M Y') . ')';
            $start = $now->copy()->startOfDay();
            $end = $now->copy()->endOfDay();
        } elseif (str_contains($text, 'kemarin')) {
            $yesterday = $now->copy()->subDay();
            $periodLabel = 'Kemarin (' . $yesterday->format('d M Y') . ')';
            $start = $yesterday->copy()->startOfDay();
            $end = $yesterday->copy()->endOfDay();
        } elseif (str_contains($text, 'minggu ini') || str_contains($text, 'pekan ini')) {
            $periodLabel = 'Minggu Ini';
            $start = $now->copy()->startOfWeek();
            $end = $now->copy()->endOfWeek();
        } elseif (str_contains($text, 'bulan lalu')) {
            $lastMonth = $now->copy()->subMonthNoOverflow();
            $periodLabel = $lastMonth->translatedFormat('F Y');
            $start = $lastMonth->copy()->startOfMonth();
            $end = $lastMonth->copy()->endOfMonth();
        } elseif (str_contains($text, 'tahun ini')) {
            $periodLabel = 'Tahun ' . $now->year;
            $start = $now->copy()->startOfYear();
            $end = $now->copy()->endOfYear();
        } else {
            $monthsMap = [
                'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
                'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
                'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
            ];
            foreach ($monthsMap as $mName => $mNum) {
                if (str_contains($text, $mName)) {
                    $year = $now->year;
                    if (preg_match('/\b(20\d{2})\b/', $text, $yMatch)) {
                        $year = (int) $yMatch[1];
                    }
                    $target = Carbon::create($year, $mNum, 1, 0, 0, 0, 'Asia/Jakarta');
                    $periodLabel = $target->translatedFormat('F Y');
                    $start = $target->copy()->startOfMonth();
                    $end = $target->copy()->endOfMonth();
                    break;
                }
            }
        }

        // 2. Program Studi (cek alias umum Polibatam + daftar config/polibatam_prodi)
        $prodi = null;
        $prodiAliases = [
            'trpl' => 'D4 Teknologi Rekayasa Perangkat Lunak',
            'rekayasa perangkat lunak' => 'D4 Teknologi Rekayasa Perangkat Lunak',
            'teknik informatika' => 'D3 Teknik Informatika',
            'multimedia' => 'D4 Teknologi Rekayasa Multimedia',
            'keamanan siber' => 'D4 Rekayasa Keamanan Siber',
            'rks' => 'D4 Rekayasa Keamanan Siber',
            'animasi' => 'D4 Animasi',
            'geomatika' => 'D3 Teknologi Geomatika',
            'teknologi permainan' => 'D4 Teknologi Permainan',
            'akuntansi manajerial' => 'D4 Akuntansi Manajerial',
            'akuntansi' => 'D3 Akuntansi',
            'administrasi bisnis' => 'D4 Administrasi Bisnis Terapan',
            'logistik' => 'D4 Logistik Perdagangan Internasional',
            'mekatronika' => 'D4 Teknik Mekatronika',
            'robotika' => 'D4 Teknik Robotika',
            'elektronika manufaktur' => 'D4 Teknologi Rekayasa Elektronika',
            'teknik mesin' => 'D3 Teknik Mesin',
            'perkapalan' => 'D3 Teknik Konstruksi Kapal',
        ];
        foreach ($prodiAliases as $keyword => $prodiName) {
            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/u', $text)) {
                $prodi = $prodiName;
                break;
            }
        }
        if ($prodi === null) {
            foreach (NimProdiMapper::allProdiNames() as $candidateProdi) {
                if (str_contains($text, mb_strtolower($candidateProdi, 'UTF-8'))) {
                    $prodi = $candidateProdi;
                    break;
                }
            }
        }

        // 3. Gender
        $gender = null;
        $genderLabel = null;
        if (preg_match('/\b(perempuan|wanita|cewek|mahasiswi)\b/u', $text)) {
            $gender = 'P';
            $genderLabel = 'Perempuan';
        } elseif (preg_match('/\b(laki-?laki|pria|cowok|mahasiswa putra)\b/u', $text)) {
            $gender = 'L';
            $genderLabel = 'Laki-laki';
        }

        // 4. Wilayah Domisili Batam
        $region = null;
        $regions = [
            'Batam Kota', 'Sekupang', 'Nongsa', 'Lubuk Baja', 'Sei Beduk',
            'Batu Ampar', 'Sagulung', 'Batu Aji', 'Bengkong', 'Belakang Padang',
            'Galang', 'Bulang',
        ];
        foreach ($regions as $r) {
            if (str_contains($text, mb_strtolower($r, 'UTF-8'))) {
                $region = $r;
                break;
            }
        }

        // 5. Hari dalam seminggu
        $dayIso = null;
        $dayName = null;
        $daysMap = [
            'senin' => [1, 'Senin'],
            'selasa' => [2, 'Selasa'],
            'rabu' => [3, 'Rabu'],
            'kamis' => [4, 'Kamis'],
            'jumat' => [5, 'Jumat'],
            'sabtu' => [6, 'Sabtu'],
        ];
        foreach ($daysMap as $k => [$iso, $label]) {
            if (preg_match('/\b' . $k . '\b/u', $text)) {
                $dayIso = $iso;
                $dayName = $label;
                break;
            }
        }

        return [
            'period_label' => $periodLabel,
            'start' => $start,
            'end' => $end,
            'prodi' => $prodi,
            'gender' => $gender,
            'gender_label' => $genderLabel,
            'region' => $region,
            'day_iso' => $dayIso,
            'day_name' => $dayName,
        ];
    }

    private function handleOccupancyIntent(array $slots, Carbon $now): array
    {
        $occ = $this->occupancyAndHeatmapService->estimateCurrentOccupancy($now);

        return [
            'ok' => true,
            'intent' => 'occupancy_now',
            'headline' => 'Estimasi Okupansi Ruangan Saat Ini',
            'summary' => $occ['is_closed']
                ? "Pada {$occ['evaluated_at']}, layanan perpustakaan sedang tutup."
                : "Berdasarkan model peluruhan waktu tinggal (Dwell-Time Decay) per {$occ['evaluated_at']}, diperkirakan ada sekitar {$occ['estimated_count']} orang di dalam ruangan ({$occ['occupancy_pct']}% kapasitas • Status: {$occ['status_label']}).",
            'primary_value' => '~' . $occ['estimated_count'],
            'primary_unit' => 'Orang di Ruangan',
            'filters_applied' => ['Evaluasi: ' . $occ['evaluated_at'], 'Status: ' . $occ['status_label']],
            'columns' => ['Indikator', 'Nilai'],
            'rows' => [
                ['Tap Baru (≤ 90 menit, bobot penuh)', $occ['active_recent_taps'] . ' kunjungan'],
                ['Tap Meluruh (91–179 menit)', $occ['decaying_taps'] . ' kunjungan'],
                ['Persentase Kapasitas Ruangan', $occ['occupancy_pct'] . '% (' . $occ['status_label'] . ')'],
            ],
        ];
    }

    private function handleBusyHoursIntent(string $text, array $slots, Carbon $now): array
    {
        $heatmap = $this->occupancyAndHeatmapService->getBusyHourHeatmap(60, $slots['prodi'], $now);
        $lookingForQuiet = str_contains($text, 'sepi') || str_contains($text, 'lengang');

        if ($slots['day_iso']) {
            $dayRow = collect($heatmap['rows'])->firstWhere('day_iso', $slots['day_iso']);
            $cells = collect($dayRow['cells'] ?? []);
            $nonZero = $cells->filter(fn ($c) => $c['total'] > 0);
            $sorted = $lookingForQuiet
                ? $nonZero->sortBy('total')->values()
                : $nonZero->sortByDesc('total')->values();
            $target = $sorted->first();

            $topList = $sorted->take(3)->map(fn ($c) => [
                $slots['day_name'] . ' • ' . $c['hour_label'],
                $c['total'] . ' kunjungan (rata-rata ' . $c['avg'] . '/hari)',
            ])->values()->all();

            $val = $target ? $target['hour_label'] . ' WIB' : '-';
            $desc = $target
                ? ("Pada hari {$slots['day_name']} (60 hari terakhir), jam paling " . ($lookingForQuiet ? 'sepi' : 'ramai') . " berada di pukul {$target['hour_label']} WIB dengan {$target['total']} kunjungan sah.")
                : "Belum ada data kunjungan sah yang tercatat pada hari {$slots['day_name']} dalam 60 hari terakhir.";

            return [
                'ok' => true,
                'intent' => 'busy_hours',
                'headline' => ($lookingForQuiet ? 'Perkiraan Jam Sepi' : 'Perkiraan Jam Ramai') . " — Hari {$slots['day_name']}",
                'summary' => $desc,
                'primary_value' => $val,
                'primary_unit' => $target ? ($target['total'] . ' tap valid') : 'Belum ada data',
                'filters_applied' => array_values(array_filter(['Hari: ' . $slots['day_name'], $slots['prodi'] ? 'Prodi: ' . $slots['prodi'] : null])),
                'columns' => ['Slot Waktu', 'Intensitas Kunjungan'],
                'rows' => $topList,
            ];
        }

        $slot = $lookingForQuiet ? $heatmap['quiet_slot'] : $heatmap['peak_slot'];
        $val = $slot ? "{$slot['day']} {$slot['hour_label']}" : '-';
        $summary = $slot
            ? ("Dalam 60 hari terakhir, waktu paling " . ($lookingForQuiet ? 'sepi' : 'ramai') . " tercatat pada hari {$slot['day']} pukul {$slot['hour_label']} WIB ({$slot['total']} kunjungan valid).")
            : 'Belum cukup data kunjungan historis dalam 60 hari terakhir.';

        return [
            'ok' => true,
            'intent' => 'busy_hours',
            'headline' => $lookingForQuiet ? 'Perkiraan Waktu Paling Sepi' : 'Perkiraan Waktu Paling Ramai',
            'summary' => $summary,
            'primary_value' => $val,
            'primary_unit' => $slot ? ($slot['total'] . ' tap valid') : '0 sampel',
            'filters_applied' => array_values(array_filter(['Rentang: 60 Hari Terakhir', $slots['prodi'] ? 'Prodi: ' . $slots['prodi'] : null])),
            'columns' => ['Ringkasan Pola', 'Nilai'],
            'rows' => [
                ['Jam Puncak Hari Ini (' . $heatmap['today_day_name'] . ')', $heatmap['today_peak_hours']],
                ['Total Sampel Dianalisis', $heatmap['total_samples'] . ' kunjungan valid'],
            ],
        ];
    }

    private function handleCooldownIntent(array $slots): array
    {
        $query = VisitorLog::query()
            ->cooldownRejections()
            ->with('user:id,name,nim,prodi')
            ->whereBetween('created_at', [$slots['start'], $slots['end']]);

        if ($slots['prodi']) {
            $query->where('prodi', $slots['prodi']);
        }

        $logs = $query->latest('created_at')->get();
        $totalCooldown = $logs->count();

        $topRows = $logs
            ->groupBy(fn ($log) => $log->scanned_code ?: ('user_' . ($log->user_id ?? $log->id)))
            ->sortByDesc(fn ($group) => $group->count())
            ->take(5)
            ->map(function ($group) {
                $first = $group->first();
                return [
                    $first->user?->name ?? 'Tidak Dikenal',
                    $first->scanned_code ?? '-',
                    $group->count() . 'x ditolak',
                ];
            })
            ->values()
            ->all();

        $topName = !empty($topRows) ? $topRows[0][0] : '-';

        return [
            'ok' => true,
            'intent' => 'cooldown_top',
            'headline' => "Pemicu & Statistik Cooldown ({$slots['period_label']})",
            'summary' => $totalCooldown > 0
                ? "Tercatat {$totalCooldown} penolakan cooldown pada {$slots['period_label']}. Pemicu terbanyak: {$topName}."
                : "Tidak ada penolakan cooldown tercatat pada {$slots['period_label']}.",
            'primary_value' => (string) $totalCooldown,
            'primary_unit' => 'Penolakan Cooldown',
            'filters_applied' => array_values(array_filter(['Periode: ' . $slots['period_label'], $slots['prodi'] ? 'Prodi: ' . $slots['prodi'] : null])),
            'columns' => ['Nama Pemilik', 'Kode Kartu', 'Frekuensi'],
            'rows' => $topRows,
        ];
    }

    private function handleExpiryIntent(string $text, array $slots, Carbon $now): array
    {
        $daysWindow = 30;
        if (preg_match('/\b(\d{1,2})\s*hari\b/u', $text, $dMatch)) {
            $daysWindow = max(1, min(90, (int) $dMatch[1]));
        } elseif (preg_match('/h-?(\d{1,2})\b/u', $text, $hMatch)) {
            $daysWindow = max(1, min(90, (int) $hMatch[1]));
        }

        $todayEnd = $now->copy()->endOfDay();
        $targetEnd = $now->copy()->addDays($daysWindow)->endOfDay();

        $query = User::query()
            ->where('role', '!=', 'admin')
            ->whereSuspended(false)
            ->whereNotNull('expired_at')
            ->where('expired_at', '>', $todayEnd)
            ->where('expired_at', '<=', $targetEnd);

        if ($slots['prodi']) {
            $query->where('prodi', $slots['prodi']);
        }

        $members = $query->orderBy('expired_at')->get(['id', 'name', 'nim', 'prodi', 'expired_at']);

        $rows = $members->take(5)->map(function ($m) use ($now) {
            $eval = MembershipExpiryService::evaluate($m->expired_at, $now);
            return [
                $m->name . ' (' . ($m->nim ?? '-') . ')',
                $eval['badge_label'],
                Carbon::parse($m->expired_at)->format('d M Y'),
            ];
        })->values()->all();

        return [
            'ok' => true,
            'intent' => 'expiry_soon',
            'headline' => "Anggota Akan Habis Masa Berlaku (≤ {$daysWindow} Hari)",
            'summary' => "Terdapat {$members->count()} anggota aktif yang masa berlakunya akan berakhir dalam {$daysWindow} hari ke depan.",
            'primary_value' => (string) $members->count(),
            'primary_unit' => 'Anggota',
            'filters_applied' => array_values(array_filter(["Batas: ≤ {$daysWindow} Hari", $slots['prodi'] ? 'Prodi: ' . $slots['prodi'] : null])),
            'columns' => ['Nama & NIM', 'Level Pengingat', 'Tanggal Habis'],
            'rows' => $rows,
        ];
    }

    private function handleSuspendedIntent(array $slots): array
    {
        $suspendedMembers = User::query()
            ->where('role', '!=', 'admin')
            ->whereSuspended(true)
            ->when($slots['prodi'], fn ($q) => $q->where('prodi', $slots['prodi']))
            ->count();

        $suspendedTaps = VisitorLog::query()
            ->suspendedRejections()
            ->whereBetween('created_at', [$slots['start'], $slots['end']])
            ->when($slots['prodi'], fn ($q) => $q->where('prodi', $slots['prodi']))
            ->count();

        return [
            'ok' => true,
            'intent' => 'suspended_lulus',
            'headline' => 'Status Tunda Keanggotaan (LULUS / Alumni)',
            'summary' => "Saat ini terdapat {$suspendedMembers} anggota berstatus ditunda (Lulus/Alumni), dengan {$suspendedTaps} kali tap diarahkan mengisi daftar tamu pada {$slots['period_label']}.",
            'primary_value' => (string) $suspendedMembers,
            'primary_unit' => 'Anggota Ditunda',
            'filters_applied' => array_values(array_filter(['Periode Log: ' . $slots['period_label'], $slots['prodi'] ? 'Prodi: ' . $slots['prodi'] : null])),
            'columns' => ['Metrik', 'Jumlah'],
            'rows' => [
                ['Anggota Tunda Keanggotaan (LULUS/Alumni)', $suspendedMembers . ' akun'],
                ['Tap Diarahkan Isi Daftar Tamu (' . $slots['period_label'] . ')', $suspendedTaps . ' tap'],
            ],
        ];
    }

    private function handleTopProdiIntent(array $slots): array
    {
        $logs = VisitorLog::query()
            ->select(['prodi'])
            ->validVisits()
            ->whereBetween('created_at', [$slots['start'], $slots['end']])
            ->whereNotNull('prodi')
            ->get();

        $grouped = $logs->countBy('prodi')->sortDesc()->take(5);
        $rows = [];
        foreach ($grouped as $prodiName => $count) {
            $rows[] = [$prodiName, $count . ' kunjungan'];
        }

        $topName = $grouped->keys()->first() ?? '-';
        $topCount = $grouped->first() ?? 0;

        return [
            'ok' => true,
            'intent' => 'top_prodi',
            'headline' => "Peringkat Program Studi Terbanyak ({$slots['period_label']})",
            'summary' => $topCount > 0
                ? "Program Studi dengan kunjungan sah terbanyak pada {$slots['period_label']} adalah {$topName} ({$topCount} kunjungan)."
                : "Belum ada kunjungan sah tercatat pada {$slots['period_label']}.",
            'primary_value' => (string) $topCount,
            'primary_unit' => $topName,
            'filters_applied' => ['Periode: ' . $slots['period_label'], 'Hanya Kunjungan Valid'],
            'columns' => ['Program Studi', 'Total Kunjungan Valid'],
            'rows' => $rows,
        ];
    }

    private function handleVisitCountIntent(array $slots): array
    {
        $query = VisitorLog::query()
            ->select(['id', 'user_id', 'prodi', 'created_at'])
            ->validVisits()
            ->whereBetween('created_at', [$slots['start'], $slots['end']]);

        if ($slots['prodi']) {
            $query->where('prodi', $slots['prodi']);
        }

        if ($slots['gender'] || $slots['region']) {
            $query->whereHas('user', function ($uq) use ($slots) {
                if ($slots['gender']) {
                    $uq->where('gender', $slots['gender']);
                }
                if ($slots['region']) {
                    $uq->where('kecamatan_domisili', $slots['region']);
                }
            });
        }

        $logs = $query->get();

        if ($slots['day_iso']) {
            $logs = $logs->filter(fn ($l) => $l->created_at && Carbon::parse($l->created_at)->timezone('Asia/Jakarta')->dayOfWeekIso === $slots['day_iso']);
        }

        $total = $logs->count();
        $filters = array_values(array_filter([
            'Periode: ' . $slots['period_label'],
            $slots['prodi'] ? 'Prodi: ' . $slots['prodi'] : null,
            $slots['gender_label'] ? 'Gender: ' . $slots['gender_label'] : null,
            $slots['region'] ? 'Wilayah: ' . $slots['region'] : null,
            $slots['day_name'] ? 'Hari: ' . $slots['day_name'] : null,
        ]));

        return [
            'ok' => true,
            'intent' => 'visit_count',
            'headline' => 'Hasil Kueri Data Kunjungan Valid',
            'summary' => "Ditemukan {$total} kunjungan sah (Bisa Masuk) yang sesuai kriteria filter.",
            'primary_value' => (string) $total,
            'primary_unit' => 'Kunjungan Valid',
            'filters_applied' => $filters,
            'columns' => ['Parameter Filter', 'Nilai'],
            'rows' => array_map(fn ($f) => explode(': ', $f, 2), $filters),
        ];
    }
}
