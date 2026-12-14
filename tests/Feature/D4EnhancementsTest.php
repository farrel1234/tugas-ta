<?php

namespace Tests\Feature;

use App\Models\KioskHeartbeat;
use App\Models\KioskSetting;
use App\Models\User;
use App\Models\VisitorLog;
use App\Services\GateSecurityStatsService;
use App\Services\MembershipExpiryService;
use App\Services\NimProdiMapper;
use App\Services\OccupancyAndHeatmapService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class D4EnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        KioskSetting::clearCache();
        parent::tearDown();
    }

    /**
     * BVA Anti-Passback Cooldown:
     * - detik ke-29 ditolak (orange, Ditolak (Cooldown))
     * - detik ke-30 diizinkan masuk kembali (green, Bisa Masuk)
     * - mengikuti konfigurasi dinamis cooldown_seconds di kiosk_settings
     */
    public function test_bva_anti_passback_cooldown_boundaries_and_dynamic_setting(): void
    {
        KioskSetting::query()->update(['cooldown_seconds' => 30]);
        KioskSetting::clearCache();

        $user = User::factory()->create([
            'name' => 'Farrel Ariq Nadhil',
            'nim' => '4342301035',
            'kode_kartu' => '058945125E9200',
            'expired_at' => Carbon::now('Asia/Jakarta')->addMonths(6),
        ]);

        $t0 = Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($t0);

        // Tap pertama berhasil
        $this->postJson('/api/scan', ['kode_scan' => '058945125E9200'])
            ->assertStatus(200)
            ->assertJson([
                'color' => 'green',
                'prodi' => 'D4 Teknologi Rekayasa Perangkat Lunak',
            ]);

        // Detik ke-29 -> ditolak cooldown (orange)
        Carbon::setTestNow($t0->copy()->addSeconds(29));
        $this->postJson('/api/scan', ['kode_scan' => '058945125E9200'])
            ->assertStatus(200)
            ->assertJson([
                'color' => 'orange',
                'message' => 'Kartu baru saja digunakan. Tunggu 30 detik!',
            ]);

        // Detik ke-30 -> tepat mencapai batas cooldown, harus lolos
        Carbon::setTestNow($t0->copy()->addSeconds(30));
        $this->postJson('/api/scan', ['kode_scan' => '058945125E9200'])
            ->assertStatus(200)
            ->assertJson([
                'color' => 'green',
                'message' => 'Silakan Masuk',
            ]);
    }

    /**
     * BVA Pengingat Masa Berlaku (H-30, H-14, H-7, dan Expired) + integrasi Pop-up Tap & Admin Members.
     */
    public function test_bva_membership_expiry_reminders_service_and_scan_popup(): void
    {
        $now = Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);
        $today = $now->copy()->startOfDay();

        // Unit BVA untuk setiap batas hari
        $this->assertTrue(MembershipExpiryService::evaluate($today->copy()->subDay(), $today)['is_expired']);
        $this->assertSame('expired', MembershipExpiryService::evaluate($today->copy(), $today)['code']);
        $this->assertSame('H-7', MembershipExpiryService::evaluate($today->copy()->addDays(1), $today)['code']);
        $this->assertSame('danger', MembershipExpiryService::evaluate($today->copy()->addDays(7), $today)['level']);
        $this->assertSame('H-14', MembershipExpiryService::evaluate($today->copy()->addDays(8), $today)['code']);
        $this->assertSame('warning', MembershipExpiryService::evaluate($today->copy()->addDays(14), $today)['level']);
        $this->assertSame('H-30', MembershipExpiryService::evaluate($today->copy()->addDays(15), $today)['code']);
        $this->assertSame('info', MembershipExpiryService::evaluate($today->copy()->addDays(30), $today)['level']);

        $active31 = MembershipExpiryService::evaluate($today->copy()->addDays(31), $today);
        $this->assertSame('active', $active31['code']);
        $this->assertFalse($active31['should_warn']);

        // Scan gerbang untuk tiap boundary
        $uExpired = User::factory()->create(['kode_kartu' => 'EXP_0', 'expired_at' => $today->copy()]);
        $uH7 = User::factory()->create(['kode_kartu' => 'EXP_7', 'expired_at' => $today->copy()->addDays(7)]);
        $uH14 = User::factory()->create(['kode_kartu' => 'EXP_14', 'expired_at' => $today->copy()->addDays(14)]);
        $uH30 = User::factory()->create(['kode_kartu' => 'EXP_30', 'expired_at' => $today->copy()->addDays(30)]);
        $uNormal = User::factory()->create(['kode_kartu' => 'EXP_31', 'expired_at' => $today->copy()->addDays(31)]);

        $this->postJson('/api/scan', ['kode_scan' => $uExpired->kode_kartu])
            ->assertJson(['color' => 'gray', 'message' => 'Belum Perpanjang']);

        $this->postJson('/api/scan', ['kode_scan' => $uH7->kode_kartu])
            ->assertJson([
                'color' => 'green',
                'expiry_reminder' => ['code' => 'H-7', 'level' => 'danger', 'days_remaining' => 7],
            ]);

        $this->postJson('/api/scan', ['kode_scan' => $uH14->kode_kartu])
            ->assertJson([
                'color' => 'green',
                'expiry_reminder' => ['code' => 'H-14', 'level' => 'warning', 'days_remaining' => 14],
            ]);

        $this->postJson('/api/scan', ['kode_scan' => $uH30->kode_kartu])
            ->assertJson([
                'color' => 'green',
                'expiry_reminder' => ['code' => 'H-30', 'level' => 'info', 'days_remaining' => 30],
            ]);

        $this->postJson('/api/scan', ['kode_scan' => $uNormal->kode_kartu])
            ->assertJson([
                'color' => 'green',
                'expiry_reminder' => null,
            ]);

        // Cek halaman Data Anggota & filter cepat "Akan Habis Masa Berlaku (<= 30 Hari)"
        $admin = User::factory()->create(['role' => 'admin']);
        $membersResp = $this->actingAs($admin)->get('/admin/members?filter=expiring_soon');
        $membersResp->assertStatus(200)
            ->assertSee($uH7->name)
            ->assertSee('H-7')
            ->assertSee('H-14')
            ->assertSee('H-30')
            ->assertDontSee($uNormal->name);
    }

    /**
     * Log Segregation:
     * Log penolakan cooldown harus terpisah dari metrik Kunjungan Valid / Tank / Analitik,
     * namun muncul di Statistik Keamanan & Cooldown.
     */
    public function test_cooldown_logs_are_excluded_from_valid_metrics_and_tracked_in_security_stats(): void
    {
        $now = Carbon::create(2026, 12, 10, 11, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'name' => 'Mahasiswa Uji Cooldown',
            'nim' => '4342301099',
            'kode_kartu' => 'CD_CARD_01',
            'expired_at' => $now->copy()->addYear(),
        ]);

        // 1 tap masuk sah + 2 tap ditolak cooldown (1 via API, 1 via alias rejected_cooldown)
        VisitorLog::create([
            'user_id' => $student->id,
            'scanned_code' => 'CD_CARD_01',
            'prodi' => 'D4 Teknologi Rekayasa Perangkat Lunak',
            'status' => VisitorLog::STATUS_VALID,
            'created_at' => $now,
        ]);
        VisitorLog::create([
            'user_id' => $student->id,
            'scanned_code' => 'CD_CARD_01',
            'prodi' => 'D4 Teknologi Rekayasa Perangkat Lunak',
            'status' => VisitorLog::STATUS_COOLDOWN,
            'created_at' => $now->copy()->addSeconds(5),
        ]);
        VisitorLog::create([
            'user_id' => $student->id,
            'scanned_code' => 'CD_CARD_01',
            'prodi' => 'D4 Teknologi Rekayasa Perangkat Lunak',
            'status' => VisitorLog::STATUS_COOLDOWN_ALIAS,
            'created_at' => $now->copy()->addSeconds(10),
        ]);

        // Live traffic hanya menghitung 1 kunjungan sah pada Tank
        $this->getJson('/api/live-traffic')
            ->assertStatus(200)
            ->assertJson([
                'total' => 1,
                'status_counts' => [
                    'bisa_masuk' => 1,
                    'belum_perpanjang' => 0,
                    'belum_daftar' => 0,
                ],
                'security_stats' => [
                    'total_cooldown' => 2,
                    'total_attempts' => 3,
                    'anomaly_ratio' => 66.7,
                ],
            ]);

        // Halaman Analitik & service statistik keamanan
        $service = app(GateSecurityStatsService::class);
        $monthlyStats = $service->getMonthlySecurityStats(12, 2026);
        $this->assertSame(2, $monthlyStats['total_cooldown']);
        $this->assertSame(3, $monthlyStats['total_attempts']);
        $this->assertSame(66.7, $monthlyStats['anomaly_ratio']);
        $this->assertSame('CD_CARD_01', $monthlyStats['top_triggers'][0]['scanned_code']);
        $this->assertSame(2, $monthlyStats['top_triggers'][0]['total']);

        $this->actingAs($admin)
            ->get('/admin/analytics?month=12&year=2026')
            ->assertStatus(200)
            ->assertSee('Statistik Keamanan')
            ->assertSee('CD_CARD_01')
            ->assertSee('66.7%');
    }

    /**
     * NIM-to-Prodi Mapping & 4 titik integrasi (Tap, Analitik + Filter, Kiosk, Export CSV/Excel/PDF).
     */
    public function test_nim_to_prodi_mapping_backfill_and_all_integration_points(): void
    {
        $now = Carbon::create(2026, 12, 10, 13, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $this->assertSame('D4 Teknologi Rekayasa Perangkat Lunak', NimProdiMapper::resolve('4342301035'));
        $this->assertSame('D3 Teknik Informatika', NimProdiMapper::resolve('3312001005'));
        $this->assertSame('Lainnya / Non-Mahasiswa', NimProdiMapper::resolve('99912345'));
        $this->assertSame('Lainnya / Non-Mahasiswa', NimProdiMapper::resolve(null));

        $admin = User::factory()->create(['role' => 'admin']);
        $trplUser = User::factory()->create([
            'name' => 'Farrel TRPL',
            'nim' => '4342301035',
            'kode_kartu' => 'PRODI_434',
            'expired_at' => $now->copy()->addMonths(4),
        ]);

        $this->assertSame('D4 Teknologi Rekayasa Perangkat Lunak', $trplUser->prodi);

        VisitorLog::create([
            'user_id' => $trplUser->id,
            'scanned_code' => 'PRODI_434',
            'prodi' => $trplUser->prodi,
            'status' => VisitorLog::STATUS_VALID,
            'created_at' => $now,
        ]);

        // 1) Kiosk Top Prodi
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('widgetTopProdi')
            ->assertSee('D4 Teknologi Rekayasa Perangkat Lunak');

        // 2) Analytics + Filter Prodi
        $this->actingAs($admin)
            ->get('/admin/analytics?month=12&year=2026&prodi=' . urlencode('D4 Teknologi Rekayasa Perangkat Lunak'))
            ->assertStatus(200)
            ->assertSee('Statistik Kunjungan per Program Studi')
            ->assertSee('D4 Teknologi Rekayasa Perangkat Lunak');

        // 3) Export CSV & Excel & PDF Analytics menyertakan kolom Prodi
        $csvResp = $this->actingAs($admin)->get('/admin/analytics/export?type=csv&month=12&year=2026');
        $csvResp->assertStatus(200);
        $csvContent = $csvResp->streamedContent();
        $this->assertStringContainsString('PRODI', $csvContent);
        $this->assertStringContainsString('D4 Teknologi Rekayasa Perangkat Lunak', $csvContent);

        $excelResp = $this->actingAs($admin)->get('/admin/analytics/export?type=excel&month=12&year=2026');
        $excelResp->assertStatus(200);
        $xlsxBytes = $excelResp->streamedContent();
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tmpXlsx, $xlsxBytes);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpXlsx) === true);
        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml') ?: '';
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml') ?: '';
        $zip->close();
        @unlink($tmpXlsx);
        $this->assertStringContainsString('PRODI', $sharedStrings . $sheetXml);
        $this->assertStringContainsString('D4 Teknologi Rekayasa Perangkat Lunak', $sharedStrings . $sheetXml);

        $analyticsPdf = $this->actingAs($admin)
            ->get('/admin/analytics/export?type=pdf&month=12&year=2026')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $analyticsPdf->getContent());

        $visitorPdfHtml = view('admin.exports.visitor_pdf', [
            'logs' => VisitorLog::with('user')->validVisits()->get(),
            'monthName' => 'Desember',
            'year' => 2026,
            'prodiFilter' => 'all',
        ])->render();
        $this->assertStringContainsString('Prodi', $visitorPdfHtml);
        $this->assertStringContainsString('D4 Teknologi Rekayasa Perangkat Lunak', $visitorPdfHtml);

        // 4) Export Members Excel & PDF
        $membersExcel = $this->actingAs($admin)->get('/admin/members/export?type=excel');
        $membersExcel->assertStatus(200);
        $tmpMembersXlsx = tempnam(sys_get_temp_dir(), 'test_members_xlsx_');
        file_put_contents($tmpMembersXlsx, $membersExcel->streamedContent());
        $zipMembers = new \ZipArchive();
        $this->assertTrue($zipMembers->open($tmpMembersXlsx) === true);
        $membersStrings = ($zipMembers->getFromName('xl/sharedStrings.xml') ?: '') . ($zipMembers->getFromName('xl/worksheets/sheet1.xml') ?: '');
        $zipMembers->close();
        @unlink($tmpMembersXlsx);
        $this->assertStringContainsString('PRODI', $membersStrings);
        $this->assertStringContainsString('D4 Teknologi Rekayasa Perangkat Lunak', $membersStrings);

        $membersPdf = $this->actingAs($admin)
            ->get('/admin/members/export?type=pdf')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $membersPdf->getContent());

        $membersPdfHtml = view('admin.exports.members_pdf', [
            'members' => User::where('role', '!=', 'admin')->get(),
        ])->render();
        $this->assertStringContainsString('Prodi', $membersPdfHtml);
        $this->assertStringContainsString('D4 Teknologi Rekayasa Perangkat Lunak', $membersPdfHtml);
    }

    /**
     * Dynamic Kiosk Settings, Heartbeat Online/Offline (>60s) & Remote Control (Refresh Token, Emergency, Gate Modes).
     */
    public function test_dynamic_settings_heartbeat_threshold_and_remote_controls(): void
    {
        $now = Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $admin = User::factory()->create(['role' => 'admin']);

        // Update pengaturan dinamis melalui panel admin
        $this->actingAs($admin)->put('/admin/settings', [
            'max_tank_capacity' => 500,
            'cooldown_seconds' => 45,
            'gate_mode' => 'normal',
            'emergency_active' => '1',
            'emergency_message' => 'Perpustakaan tutup sementara 15 menit untuk sterilisasi.',
            'ticker_texts' => ['Pengumuman Resmi Polibatam'],
            'ticker_actives' => ['1'],
        ])->assertRedirect('/admin/settings');

        // Halaman Admin Settings & Heartbeat Status JSON
        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertStatus(200)
            ->assertSee('Pengaturan Kiosk')
            ->assertSee('500')
            ->assertSee('45');

        $this->actingAs($admin)
            ->getJson('/admin/settings/heartbeat-status')
            ->assertStatus(200)
            ->assertJsonStructure([
                'heartbeat' => ['is_online', 'status_label', 'last_seen_text'],
                'settings' => ['max_tank_capacity', 'cooldown_seconds', 'gate_mode'],
            ]);

        $setting = KioskSetting::current();
        $this->assertSame(500, $setting->max_tank_capacity);
        $this->assertSame(45, $setting->cooldown_seconds);
        $this->assertTrue($setting->emergency_active);

        // Kiosk view menampilkan emergency banner & pengumuman ticker
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Pengumuman Resmi Polibatam')
            ->assertSee('Perpustakaan tutup sementara 15 menit untuk sterilisasi.');

        // Heartbeat mengirim sinyal -> Status Online (<= 60 detik)
        $this->postJson('/api/kiosk/heartbeat', [
            'kiosk_key' => KioskHeartbeat::MAIN_KIOSK_KEY,
            'client_status' => 'online',
            'pending_offline_logs' => 2,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertTrue(KioskHeartbeat::getStatusSummary()['is_online']);

        // Maju 65 detik (> 60s) -> Status harus berubah menjadi Offline
        Carbon::setTestNow($now->copy()->addSeconds(65));
        $summaryAfter = KioskHeartbeat::getStatusSummary();
        $this->assertFalse($summaryAfter['is_online']);
        $this->assertSame('Offline', $summaryAfter['status_label']);

        // Remote Refresh menghasilkan token baru
        $this->actingAs($admin)
            ->postJson('/admin/settings/remote-refresh')
            ->assertStatus(200)
            ->assertJson(['ok' => true]);
        $this->assertNotNull(KioskSetting::current()->force_refresh_token);

        // Gate Mode: locked -> menolak seluruh tap
        $this->actingAs($admin)->postJson('/admin/settings/quick-remote', [
            'gate_mode' => 'locked',
            'emergency_active' => false,
        ])->assertStatus(200);

        $this->postJson('/api/scan', ['kode_scan' => 'ANY_CARD'])
            ->assertStatus(200)
            ->assertJson([
                'color' => 'red',
                'gate_mode' => 'locked',
                'message' => 'Gerbang Sedang Dikunci oleh Admin',
            ]);

        // Gate Mode: event_free -> menerima kartu belum terdaftar sekalipun sebagai kunjungan event
        $this->actingAs($admin)->postJson('/admin/settings/quick-remote', [
            'gate_mode' => 'event_free',
        ])->assertStatus(200);

        $this->postJson('/api/scan', ['kode_scan' => 'TAMU_EVENT_01'])
            ->assertStatus(200)
            ->assertJson([
                'color' => 'green',
                'gate_mode' => 'event_free',
                'message' => 'Mode Event — Silakan Masuk',
            ]);
    }

    /**
     * Offline-First Snapshot & Idempotent Offline Log Sync (0% data loss, 0% duplikasi).
     */
    public function test_offline_snapshot_excludes_sensitive_data_and_sync_is_idempotent(): void
    {
        $now = Carbon::create(2026, 12, 10, 15, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $student = User::factory()->create([
            'name' => 'Mahasiswa Offline Sync',
            'email' => 'rahasia@polibatam.ac.id',
            'nim' => '4342301077',
            'kode_kartu' => 'OFFLINE_CARD_77',
            'expired_at' => $now->copy()->addMonths(3),
        ]);

        // 1) Snapshot offline harus menyertakan card_id/nim/prodi tanpa password/email
        $snapshotResp = $this->getJson('/api/kiosk/offline-snapshot');
        $snapshotResp->assertStatus(200)->assertJson(['ok' => true]);
        $members = $snapshotResp->json('members');
        $this->assertNotEmpty($members);
        $first = collect($members)->firstWhere('nim', '4342301077');
        $this->assertNotNull($first);
        $this->assertArrayNotHasKey('password', $first);
        $this->assertArrayNotHasKey('email', $first);
        $this->assertSame('D4 Teknologi Rekayasa Perangkat Lunak', $first['prodi']);

        // 2) Kirim batch log offline 2 KALI dengan client_event_id sama -> hanya tersimpan 1 kali per ID
        $eventValid = (string) Str::uuid();
        $eventCooldown = (string) Str::uuid();

        $payload = [
            'logs' => [
                [
                    'client_event_id' => $eventValid,
                    'card_id' => $student->kode_kartu,
                    'status' => 'Bisa Masuk',
                    'prodi' => 'D4 Teknologi Rekayasa Perangkat Lunak',
                    'scanned_at' => $now->toIso8601String(),
                ],
                [
                    'client_event_id' => $eventCooldown,
                    'card_id' => $student->kode_kartu,
                    'status' => 'rejected_cooldown',
                    'prodi' => 'D4 Teknologi Rekayasa Perangkat Lunak',
                    'scanned_at' => $now->copy()->addSeconds(5)->toIso8601String(),
                ],
            ],
        ];

        // Sync pertama: 2 inserted, 0 duplicate
        $this->postJson('/api/kiosk/sync-offline-logs', $payload)
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'inserted' => 2,
                'skipped_duplicates' => 0,
            ]);

        // Sync kedua (retry jaringan): 0 inserted, 2 skipped_duplicates
        $this->postJson('/api/kiosk/sync-offline-logs', $payload)
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'inserted' => 0,
                'skipped_duplicates' => 2,
            ]);

        $this->assertSame(1, VisitorLog::where('client_event_id', $eventValid)->count());
        $this->assertSame(1, VisitorLog::where('client_event_id', $eventCooldown)->count());
        $this->assertDatabaseHas('visitor_logs', [
            'client_event_id' => $eventCooldown,
            'status' => VisitorLog::STATUS_COOLDOWN,
            'is_offline_sync' => 1,
        ]);
    }

    /**
     * Pengumuman Darurat 1-Klik:
     * - Jika aktif dengan pesan kosong, otomatis mengisi pesan default (tidak blank di Kiosk)
     * - Tidak tertimpa saat admin menyimpan parameter Running Text / Cooldown
     * - Dapat langsung dimatikan via quick-remote dan tercermin di /api/live-traffic + Dashboard
     */
    public function test_one_click_emergency_applies_default_message_and_persists_across_settings_save(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // 1) Aktifkan darurat via quick-remote tanpa teks pesan khusus
        $this->actingAs($admin)
            ->postJson('/admin/settings/quick-remote', [
                'emergency_active' => 1,
                'emergency_message' => '',
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'settings' => [
                    'emergency_active' => true,
                    'emergency_message' => KioskSetting::DEFAULT_EMERGENCY_MESSAGE,
                ],
            ]);

        // Kiosk & Dashboard menampilkan status darurat aktif + pesan default
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('display: flex;', false)
            ->assertSee(KioskSetting::DEFAULT_EMERGENCY_MESSAGE);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('DARURAT AKTIF')
            ->assertSee('Darurat ON');

        // 2) Simpan parameter operasional tanpa field emergency -> darurat tetap aktif
        $this->actingAs($admin)->put('/admin/settings', [
            'max_tank_capacity' => 450,
            'cooldown_seconds' => 25,
            'gate_mode' => 'normal',
            'ticker_texts' => ['Info Perpustakaan'],
            'ticker_actives' => ['1'],
        ])->assertRedirect('/admin/settings');

        $this->assertTrue(KioskSetting::current()->emergency_active);

        // 3) Matikan darurat via quick-remote -> overlay Kiosk tersembunyi
        $this->actingAs($admin)
            ->postJson('/admin/settings/quick-remote', [
                'emergency_active' => 0,
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'settings' => [
                    'emergency_active' => false,
                ],
            ]);

        $this->getJson('/api/live-traffic')
            ->assertStatus(200)
            ->assertJson([
                'settings' => [
                    'emergency_active' => false,
                ],
            ]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('display: none;', false);
    }

    /**
     * Tunda Keanggotaan (mis. LULUS / Alumni):
     * - Ditolak di gate meskipun expired_at masih lama
     * - Tidak masuk hitungan kunjungan valid / Traffic Tank
     * - Tercatat di snapshot offline
     * - Dapat diubah statusnya lewat Admin Data Anggota & difilter
     */
    public function test_suspended_or_lulus_member_is_rejected_at_gate_and_directed_to_guest_form(): void
    {
        $now = Carbon::create(2026, 12, 10, 16, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $admin = User::factory()->create(['role' => 'admin']);
        $alumni = User::factory()->create([
            'name' => 'Alumni Polibatam',
            'nim' => '4342101001',
            'kode_kartu' => 'ALUMNI_434_01',
            'expired_at' => $now->copy()->addYear(),
            'is_suspended' => true,
            'membership_note' => 'LULUS',
        ]);

        // 1) Scan gerbang menolak meskipun expired_at masih aktif 1 tahun ke depan
        $this->postJson('/api/scan', ['kode_scan' => 'ALUMNI_434_01'])
            ->assertStatus(200)
            ->assertJson([
                'status_type' => 'suspended',
                'is_suspended' => true,
                'membership_note' => 'LULUS',
                'name' => 'Alumni Polibatam',
                'prodi' => 'D4 Teknologi Rekayasa Perangkat Lunak',
                'message' => 'Anda Sudah Lulus',
                'subtext' => 'Anda sudah lulus / alumni sehingga keanggotaan ditunda. Silakan mengisi daftar tamu.',
            ]);

        $this->assertDatabaseHas('visitor_logs', [
            'user_id' => $alumni->id,
            'status' => VisitorLog::STATUS_SUSPENDED,
        ]);

        // 2) Tidak dihitung sebagai kunjungan valid maupun Traffic Tank utama
        $this->getJson('/api/live-traffic')
            ->assertStatus(200)
            ->assertJson([
                'total' => 0,
                'status_counts' => [
                    'bisa_masuk' => 0,
                    'ditunda' => 1,
                ],
            ]);

        // 3) Snapshot offline menyertakan flag is_suspended & membership_note
        $snapshotMember = collect($this->getJson('/api/kiosk/offline-snapshot')->json('members'))
            ->firstWhere('nim', '4342101001');
        $this->assertNotNull($snapshotMember);
        $this->assertTrue((bool) $snapshotMember['is_suspended']);
        $this->assertSame('LULUS', $snapshotMember['membership_note']);

        // 4) Admin Data Anggota: filter suspended & update status
        $this->actingAs($admin)
            ->get('/admin/members?filter=suspended')
            ->assertStatus(200)
            ->assertSee('Alumni Polibatam')
            ->assertSee('Ditunda • LULUS');

        $this->actingAs($admin)
            ->put("/admin/members/{$alumni->id}/status", [
                'is_suspended' => '0',
                'membership_note' => 'Diaktifkan Kembali',
            ])
            ->assertRedirect('/admin/members');

        $this->assertFalse((bool) $alumni->fresh()->is_suspended);
    }

    /**
     * Ide 1 & 2:
     * - Dwell-Time Occupancy Decay & Busy-Hour Heatmap Analytics
     * - Asisten Tanya-Jawab Analitik Bahasa Indonesia (NLQ Parser via POST /admin/analytics/ask)
     */
    public function test_dwell_time_occupancy_heatmap_and_nlq_assistant(): void
    {
        // Kamis 10 Des 2026 pukul 15:00 WIB (jam layanan normal, bukan jeda sholat/istirahat)
        $now = Carbon::create(2026, 12, 10, 15, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $admin = User::factory()->create(['role' => 'admin']);

        $trplFemale = User::factory()->create([
            'name' => 'Siti Batam Kota',
            'nim' => '4342301501',
            'kode_kartu' => 'NLQ_TRPL_P',
            'gender' => 'P',
            'kecamatan_domisili' => 'Batam Kota',
            'expired_at' => $now->copy()->addDays(5), // H-7
        ]);

        $tiMale = User::factory()->create([
            'name' => 'Budi Sekupang',
            'nim' => '3312301502',
            'kode_kartu' => 'NLQ_TI_L',
            'gender' => 'L',
            'kecamatan_domisili' => 'Sekupang',
            'expired_at' => $now->copy()->addYear(),
        ]);

        // Dwell-time: 2 tap penuh (<= 90 mnt: bobot 2.0) + 2 tap setengah meluruh (135 mnt: bobot 2 * 0.5 = 1.0) + 1 tap lewat 180 mnt (bobot 0.0)
        VisitorLog::create(['user_id' => $trplFemale->id, 'scanned_code' => 'NLQ_TRPL_P', 'prodi' => 'D4 Teknologi Rekayasa Perangkat Lunak', 'status' => VisitorLog::STATUS_VALID, 'created_at' => $now->copy()->subMinutes(20)]);
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_VALID, 'created_at' => $now->copy()->subMinutes(45)]);
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_VALID, 'created_at' => $now->copy()->subMinutes(135)]);
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_VALID, 'created_at' => $now->copy()->subMinutes(135)]);
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_VALID, 'created_at' => $now->copy()->subMinutes(195)]);

        // Log cooldown minggu ini (bobot okupansi harus 0)
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_COOLDOWN, 'created_at' => $now->copy()->subMinutes(10)]);
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_COOLDOWN, 'created_at' => $now->copy()->subMinutes(5)]);

        // Log Jumat minggu lalu jam 10:00 WIB (3 kunjungan sah -> slot teramai hari Jumat = 10:00)
        $lastFriday = Carbon::create(2026, 12, 4, 10, 15, 0, 'Asia/Jakarta');
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_VALID, 'created_at' => $lastFriday->copy()]);
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_VALID, 'created_at' => $lastFriday->copy()->addMinutes(5)]);
        VisitorLog::create(['user_id' => $tiMale->id, 'scanned_code' => 'NLQ_TI_L', 'prodi' => 'D3 Teknik Informatika', 'status' => VisitorLog::STATUS_VALID, 'created_at' => $lastFriday->copy()->addMinutes(10)]);

        $occService = app(OccupancyAndHeatmapService::class);
        $occupancy = $occService->estimateCurrentOccupancy($now, 400);
        $this->assertSame(3, $occupancy['estimated_count']);
        $this->assertSame(2, $occupancy['active_recent_taps']);
        $this->assertSame(2, $occupancy['decaying_taps']);

        // Endpoint Kiosk, Live Traffic, Dashboard & Analytics memuat data okupansi/heatmap
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('~3 di ruangan');

        $this->getJson('/api/live-traffic')
            ->assertStatus(200)
            ->assertJson(['occupancy' => ['estimated_count' => 3]]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('Estimasi di Dalam Ruangan');

        $this->actingAs($admin)
            ->get('/admin/analytics?month=12&year=2026')
            ->assertStatus(200)
            ->assertSee('Asisten Tanya-Jawab Data Kunjungan')
            ->assertSee('Peta Jam Ramai');

        // Pengujian Asisten Tanya-Jawab Bahasa Indonesia (NLQ)
        $this->actingAs($admin)
            ->postJson('/admin/analytics/ask', ['question' => 'Berapa pengunjung perempuan dari Batam Kota bulan ini?'])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'intent' => 'visit_count',
                'primary_value' => '1',
            ]);

        $this->actingAs($admin)
            ->postJson('/admin/analytics/ask', ['question' => 'Siapa yang paling sering ditolak cooldown minggu ini?'])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'intent' => 'cooldown_top',
                'primary_value' => '2',
            ]);

        $this->actingAs($admin)
            ->postJson('/admin/analytics/ask', ['question' => 'Jam paling ramai hari Jumat?'])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'intent' => 'busy_hours',
                'primary_value' => '10:00 WIB',
            ]);

        $this->actingAs($admin)
            ->postJson('/admin/analytics/ask', ['question' => 'Berapa anggota akan expired dalam 7 hari?'])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'intent' => 'expiry_soon',
                'primary_value' => '1',
            ]);
    }
}
