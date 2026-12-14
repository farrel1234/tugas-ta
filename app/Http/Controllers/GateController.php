<?php

namespace App\Http\Controllers;

use App\Models\KioskHeartbeat;
use App\Models\KioskSetting;
use App\Models\User;
use App\Models\VisitorLog;
use App\Services\GateSecurityStatsService;
use App\Services\MembershipExpiryService;
use App\Services\NimProdiMapper;
use App\Services\OccupancyAndHeatmapService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GateController extends Controller
{
    /**
     * Memproses pemindaian kode kartu / QR dari scanner gerbang perpustakaan.
     */
    public function scan(Request $request): JsonResponse
    {
        $scannedCode = trim((string) ($request->input('kode_scan') ?? ''));

        if ($scannedCode === '') {
            return response()->json([
                'color'   => 'red',
                'name'    => 'Tidak Dikenal',
                'prodi'   => null,
                'message' => 'Kode Scan Kosong',
            ], 400);
        }

        $setting = KioskSetting::current();
        $gateMode = $setting->gate_mode ?: KioskSetting::GATE_MODE_NORMAL;

        // Cari user di database berdasarkan kode kartu (RFID/Barcode) atau NIM
        $user = User::where('kode_kartu', $scannedCode)
            ->orWhere('nim', $scannedCode)
            ->orWhereRaw('LOWER(kode_kartu) = ?', [strtolower($scannedCode)])
            ->first();

        $prodi = $user
            ? NimProdiMapper::resolve($user->nim, $user->prodi)
            : NimProdiMapper::resolve($scannedCode);

        // MODE TERKUNCI (LOCKED): Tolak seluruh tap sementara oleh admin
        if ($gateMode === KioskSetting::GATE_MODE_LOCKED) {
            VisitorLog::create([
                'user_id' => $user?->id,
                'scanned_code' => $scannedCode,
                'prodi' => $prodi,
                'status' => VisitorLog::STATUS_LOCKED,
            ]);

            return response()->json([
                'color' => 'red',
                'name' => $user?->name ?? 'Akses Ditahan',
                'prodi' => $prodi,
                'gate_mode' => $gateMode,
                'message' => 'Gerbang Sedang Dikunci oleh Admin',
            ]);
        }

        // MODE EVENT BEBAS MASUK (EVENT_FREE): Terima tap tanpa blokir expired/unregistered
        if ($gateMode === KioskSetting::GATE_MODE_EVENT_FREE) {
            VisitorLog::create([
                'user_id' => $user?->id,
                'scanned_code' => $scannedCode,
                'prodi' => $prodi,
                'status' => VisitorLog::STATUS_VALID,
            ]);

            $reminder = $user ? MembershipExpiryService::evaluate($user->expired_at) : null;

            return response()->json([
                'color' => 'green',
                'name' => $user?->name ?? 'Pengunjung Event',
                'prodi' => $prodi,
                'gate_mode' => $gateMode,
                'message' => 'Mode Event — Silakan Masuk',
                'expiry_reminder' => ($reminder && ($reminder['should_warn'] ?? false)) ? $reminder : null,
            ]);
        }

        // MODE NORMAL:
        // SKENARIO 1: MERAH (Belum Daftar / Data tidak ditemukan)
        if (!$user) {
            VisitorLog::create([
                'scanned_code' => $scannedCode,
                'prodi' => $prodi,
                'status' => VisitorLog::STATUS_UNREGISTERED,
            ]);

            return response()->json([
                'color'     => 'red',
                'name'      => 'Tidak Dikenal',
                'prodi'     => $prodi,
                'gate_mode' => $gateMode,
                'message'   => 'Belum Terdaftar',
            ]);
        }

        // SKENARIO COOLDOWN DINAMIS (Mencegah oper kartu / tap berulang di gerbang)
        $cooldownSeconds = max(0, (int) ($setting->cooldown_seconds ?? 30));
        if ($cooldownSeconds > 0) {
            $kunjunganTerakhir = VisitorLog::where(function ($q) use ($user, $scannedCode) {
                $q->where('user_id', $user->id)
                    ->orWhere('scanned_code', $scannedCode);
            })
                ->where('status', VisitorLog::STATUS_VALID)
                ->latest('id')
                ->first();

            if ($kunjunganTerakhir) {
                $waktuSekarang = Carbon::now();
                $waktuTerakhirScan = Carbon::parse($kunjunganTerakhir->created_at);
                $selisihDetik = $waktuTerakhirScan->diffInSeconds($waktuSekarang);

                if ($selisihDetik < $cooldownSeconds) {
                    VisitorLog::create([
                        'user_id' => $user->id,
                        'scanned_code' => $scannedCode,
                        'prodi' => $prodi,
                        'status' => VisitorLog::STATUS_COOLDOWN,
                    ]);

                    return response()->json([
                        'color'     => 'orange',
                        'name'      => $user->name,
                        'prodi'     => $prodi,
                        'gate_mode' => $gateMode,
                        'message'   => "Kartu baru saja digunakan. Tunggu {$cooldownSeconds} detik!",
                    ]);
                }
            }
        }

        // SKENARIO 2: KEANGGOTAAN DITUNDA (MIS. LULUS / ALUMNI — ARAHKAN MENGISI DAFTAR TAMU)
        if ($user->is_suspended) {
            $note = trim((string) ($user->membership_note ?? ''));
            $isLulusOrAlumni = $note !== '' && (stripos($note, 'LULUS') !== false || stripos($note, 'ALUMNI') !== false);

            VisitorLog::create([
                'user_id' => $user->id,
                'scanned_code' => $scannedCode,
                'prodi' => $prodi,
                'status' => VisitorLog::STATUS_SUSPENDED,
            ]);

            return response()->json([
                'color'           => 'orange',
                'status_type'     => 'suspended',
                'is_suspended'    => true,
                'membership_note' => $note !== '' ? $note : null,
                'name'            => $user->name,
                'prodi'           => $prodi,
                'gate_mode'       => $gateMode,
                'message'         => $isLulusOrAlumni
                    ? 'Anda Sudah Lulus'
                    : ($note !== '' ? "Keanggotaan Ditunda ({$note})" : 'Keanggotaan Ditunda'),
                'subtext'         => $isLulusOrAlumni
                    ? 'Anda sudah lulus / alumni sehingga keanggotaan ditunda. Silakan mengisi daftar tamu.'
                    : ('Status keanggotaan Anda ditunda' . ($note !== '' ? " ({$note})" : '') . '. Silakan mengisi daftar tamu.'),
            ]);
        }

        // SKENARIO 3 & FASE 2: EVALUASI MASA BERLAKU (Expired vs H-7 / H-14 / H-30 vs Aktif)
        $expiryEval = MembershipExpiryService::evaluate($user->expired_at);

        if ($expiryEval['is_expired']) {
            VisitorLog::create([
                'user_id' => $user->id,
                'scanned_code' => $scannedCode,
                'prodi' => $prodi,
                'status' => VisitorLog::STATUS_EXPIRED,
            ]);

            return response()->json([
                'color'     => 'gray',
                'name'      => $user->name,
                'prodi'     => $prodi,
                'gate_mode' => $gateMode,
                'message'   => 'Belum Perpanjang',
            ]);
        }

        // SKENARIO 3: HIJAU (Bisa Masuk / Aktif)
        VisitorLog::create([
            'user_id' => $user->id,
            'scanned_code' => $scannedCode,
            'prodi' => $prodi,
            'status' => VisitorLog::STATUS_VALID,
        ]);

        return response()->json([
            'color'           => 'green',
            'name'            => $user->name,
            'prodi'           => $prodi,
            'gate_mode'       => $gateMode,
            'message'         => 'Silakan Masuk',
            'expiry_reminder' => $expiryEval['should_warn'] ? $expiryEval : null,
        ]);
    }

    /**
     * Mengambil telemetry data trafik gerbang hari ini / histori secara real-time.
     * Catatan: Log penolakan cooldown dikecualikan dari hitungan kunjungan & dikembalikan terpisah.
     */
    public function liveTraffic(
        Request $request,
        GateSecurityStatsService $securityStatsService,
        OccupancyAndHeatmapService $occupancyService
    ): JsonResponse
    {
        $dateParam = $request->query('date');
        if ($dateParam) {
            try {
                $selectedDate = Carbon::createFromFormat('Y-m-d', $dateParam, 'Asia/Jakarta')->startOfDay();
            } catch (\Exception $e) {
                $selectedDate = Carbon::today('Asia/Jakarta');
            }
        } else {
            $selectedDate = Carbon::today('Asia/Jakarta');
        }

        $setting = KioskSetting::current();
        $maxTankCapacity = max(1, (int) ($setting->max_tank_capacity ?? 400));

        $dayStart = $selectedDate->copy()->startOfDay();
        $dayEnd = $selectedDate->copy()->endOfDay();

        // 1 query tunggal untuk seluruh agregasi status hari tersebut
        $statusCounts = VisitorLog::whereBetween('created_at', [$dayStart, $dayEnd])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $bisaMasuk = (int) ($statusCounts[VisitorLog::STATUS_VALID] ?? 0);
        $belumPerpanjang = (int) ($statusCounts[VisitorLog::STATUS_EXPIRED] ?? 0);
        $belumDaftar = (int) ($statusCounts[VisitorLog::STATUS_UNREGISTERED] ?? 0);
        $suspendedToday = (int) ($statusCounts[VisitorLog::STATUS_SUSPENDED] ?? 0);
        $cooldownCount = (int) ($statusCounts[VisitorLog::STATUS_COOLDOWN] ?? 0)
            + (int) ($statusCounts[VisitorLog::STATUS_COOLDOWN_ALIAS] ?? 0);
        $totalAttemptsAll = (int) $statusCounts->sum();

        $total = $bisaMasuk + $belumPerpanjang + $belumDaftar;

        // Skala kapasitas dinamis berdasarkan pengaturan max_tank_capacity (default 400)
        $capacityPercentage = round(($total / $maxTankCapacity) * 100, 1);

        // Persentase proporsional dari total untuk susunan layer tabung
        $pctBisaMasuk = $total > 0 ? round(($bisaMasuk / $total) * 100, 1) : 0;
        $pctBelumPerpanjang = $total > 0 ? round(($belumPerpanjang / $total) * 100, 1) : 0;
        $pctBelumDaftar = $total > 0 ? round(($belumDaftar / $total) * 100, 1) : 0;

        // Log terminal console (menampilkan semua kejadian termasuk status keamanan gerbang)
        $recentLogs = VisitorLog::with('user:id,name,nim,prodi')
            ->select(['id', 'user_id', 'scanned_code', 'prodi', 'status', 'created_at'])
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->latest('created_at')
            ->take(30)
            ->get()
            ->map(function (VisitorLog $log) {
                $color = match ($log->status) {
                    VisitorLog::STATUS_VALID => 'green',
                    VisitorLog::STATUS_EXPIRED => 'gray',
                    VisitorLog::STATUS_COOLDOWN, VisitorLog::STATUS_COOLDOWN_ALIAS, VisitorLog::STATUS_SUSPENDED => 'orange',
                    default => 'red',
                };

                return [
                    'id' => $log->id,
                    'time' => $log->created_at ? $log->created_at->timezone('Asia/Jakarta')->format('H:i:s') : '--:--:--',
                    'date' => $log->created_at ? $log->created_at->timezone('Asia/Jakarta')->format('d/m/Y') : '',
                    'name' => $log->user ? $log->user->name : 'Tidak Dikenal',
                    'nim' => $log->user ? ($log->user->nim ?? '-') : '-',
                    'prodi' => $log->prodi ?: ($log->user?->prodi ?? NimProdiMapper::resolve($log->user?->nim ?? $log->scanned_code)),
                    'scanned_code' => $log->scanned_code,
                    'status' => $log->status,
                    'color' => $color,
                ];
            });

        // Top 3 Pengunjung Bulan Ini (hanya tap valid Bisa Masuk, bebas cooldown)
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
            ->map(function ($log, $idx) {
                return [
                    'rank' => $idx + 1,
                    'user_id' => $log->user_id,
                    'name' => $log->user ? $log->user->name : 'Mahasiswa',
                    'nim' => $log->user ? ($log->user->nim ?? '-') : '-',
                    'prodi' => $log->user ? ($log->user->prodi ?? NimProdiMapper::resolve($log->user->nim)) : '-',
                    'total' => (int) $log->total_kunjungan,
                ];
            });

        // Top 5 Prodi pengunjung sah hari ini untuk rotasi Kiosk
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

        $securityStats = $securityStatsService->getDailySecurityStats($selectedDate, $totalAttemptsAll, $cooldownCount);
        $occupancy = $selectedDate->isToday()
            ? $occupancyService->estimateCurrentOccupancy(null, $maxTankCapacity)
            : null;

        return response()->json([
            'total' => $total,
            'max_tank_capacity' => $maxTankCapacity,
            'capacity_percentage' => $capacityPercentage,
            'selected_date' => $selectedDate->format('Y-m-d'),
            'formatted_date' => $selectedDate->translatedFormat('d M Y'),
            'is_today' => $selectedDate->isToday(),
            'status_counts' => [
                'bisa_masuk' => $bisaMasuk,
                'belum_perpanjang' => $belumPerpanjang,
                'belum_daftar' => $belumDaftar,
                'ditunda' => $suspendedToday,
            ],
            'status_percentages' => [
                'bisa_masuk' => $pctBisaMasuk,
                'belum_perpanjang' => $pctBelumPerpanjang,
                'belum_daftar' => $pctBelumDaftar,
            ],
            'recent_logs' => $recentLogs,
            'month_name' => $currentMonth->translatedFormat('F Y'),
            'top_visitors' => $topVisitors,
            'top_prodi' => $topProdi,
            'security_stats' => $securityStats,
            'occupancy' => $occupancy,
            'settings' => $setting->toPublicPayload(),
        ]);
    }

    /**
     * Menerima heartbeat rutin dari layar TV Kiosk setiap ~20 detik.
     */
    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kiosk_key' => ['nullable', 'string', 'max:64'],
            'client_status' => ['nullable', 'string', 'max:30'],
            'pending_offline_logs' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'client_info' => ['nullable', 'array'],
        ]);

        $kioskKey = $validated['kiosk_key'] ?? KioskHeartbeat::MAIN_KIOSK_KEY;

        KioskHeartbeat::updateOrCreate(
            ['kiosk_key' => $kioskKey],
            [
                'last_heartbeat_at' => now(),
                'client_status' => $validated['client_status'] ?? 'online',
                'pending_offline_logs' => (int) ($validated['pending_offline_logs'] ?? 0),
                'client_info' => $validated['client_info'] ?? [],
            ]
        );

        return response()->json([
            'ok' => true,
            'server_time' => now()->toIso8601String(),
            'settings' => KioskSetting::current()->toPublicPayload(),
        ]);
    }

    /**
     * Mengirim snapshot ringan anggota (tanpa password/email) & pengaturan untuk cache IndexedDB offline Kiosk.
     */
    public function offlineSnapshot(): JsonResponse
    {
        $members = User::query()
            ->where('role', '!=', 'admin')
            ->select(['id', 'name', 'nim', 'prodi', 'kode_kartu', 'expired_at', 'is_suspended', 'membership_note'])
            ->get()
            ->map(function (User $member) {
                $prodi = NimProdiMapper::resolve($member->nim, $member->prodi);
                $expiryEval = MembershipExpiryService::evaluateMember($member);

                return [
                    'id' => $member->id,
                    'card_id' => $member->kode_kartu ?: ($member->nim ?: ('user_' . $member->id)),
                    'kode_kartu' => $member->kode_kartu,
                    'nim' => $member->nim,
                    'nama' => $member->name,
                    'prodi' => $prodi,
                    'status' => $member->is_suspended ? 'suspended' : ($expiryEval['is_expired'] ? 'expired' : 'active'),
                    'is_suspended' => (bool) $member->is_suspended,
                    'membership_note' => $member->membership_note,
                    'expired_at' => $member->expired_at ? Carbon::parse($member->expired_at)->format('Y-m-d') : null,
                ];
            })
            ->values();

        return response()->json([
            'ok' => true,
            'generated_at' => now()->toIso8601String(),
            'members' => $members,
            'settings' => KioskSetting::current()->toPublicPayload(),
        ]);
    }

    /**
     * Menyinkronkan antrean log tap offline secara idempotent menggunakan client_event_id unik.
     */
    public function syncOfflineLogs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'logs' => ['required', 'array', 'min:1', 'max:500'],
            'logs.*.client_event_id' => ['required', 'string', 'max:64'],
            'logs.*.card_id' => ['required', 'string', 'max:100'],
            'logs.*.status' => ['required', 'string', 'max:60'],
            'logs.*.prodi' => ['nullable', 'string', 'max:150'],
            'logs.*.scanned_at' => ['nullable', 'date'],
        ]);

        $syncedIds = [];
        $inserted = 0;
        $skippedDuplicates = 0;

        foreach ($validated['logs'] as $item) {
            $eventId = trim((string) $item['client_event_id']);
            $cardId = trim((string) $item['card_id']);
            $normalizedStatus = VisitorLog::normalizeStatus($item['status']);

            if (VisitorLog::where('client_event_id', $eventId)->exists()) {
                $syncedIds[] = $eventId;
                $skippedDuplicates++;
                continue;
            }

            $user = User::where('kode_kartu', $cardId)
                ->orWhere('nim', $cardId)
                ->orWhereRaw('LOWER(kode_kartu) = ?', [strtolower($cardId)])
                ->first();

            $resolvedProdi = $user
                ? NimProdiMapper::resolve($user->nim, $user->prodi)
                : NimProdiMapper::resolve($cardId, $item['prodi'] ?? null);

            $scannedAt = !empty($item['scanned_at'])
                ? Carbon::parse($item['scanned_at'])->timezone('Asia/Jakarta')
                : Carbon::now('Asia/Jakarta');

            try {
                DB::transaction(function () use ($user, $cardId, $resolvedProdi, $normalizedStatus, $eventId, $scannedAt) {
                    $log = new VisitorLog([
                        'user_id' => $user?->id,
                        'scanned_code' => $cardId,
                        'prodi' => $resolvedProdi,
                        'status' => $normalizedStatus,
                        'client_event_id' => $eventId,
                        'is_offline_sync' => true,
                        'scanned_at' => $scannedAt,
                    ]);
                    $log->created_at = $scannedAt;
                    $log->updated_at = now();
                    $log->save();
                });

                $syncedIds[] = $eventId;
                $inserted++;
            } catch (QueryException $e) {
                // Jika terjadi duplikasi client_event_id secara bersamaan (race condition), anggap idempotent sukses
                if (VisitorLog::where('client_event_id', $eventId)->exists()) {
                    $syncedIds[] = $eventId;
                    $skippedDuplicates++;
                } else {
                    throw $e;
                }
            }
        }

        return response()->json([
            'ok' => true,
            'synced_ids' => $syncedIds,
            'inserted' => $inserted,
            'skipped_duplicates' => $skippedDuplicates,
        ]);
    }
}
