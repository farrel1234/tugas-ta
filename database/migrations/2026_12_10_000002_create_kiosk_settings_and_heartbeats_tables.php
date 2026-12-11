<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('kiosk_settings')) {
            Schema::create('kiosk_settings', function (Blueprint $table) {
                $table->id();
                $table->json('ticker_messages')->nullable();
                $table->unsignedInteger('max_tank_capacity')->default(400);
                $table->unsignedInteger('cooldown_seconds')->default(30);
                $table->string('gate_mode', 30)->default('normal');
                $table->boolean('emergency_active')->default(false);
                $table->text('emergency_message')->nullable();
                $table->string('force_refresh_token', 64)->nullable();
                $table->timestamp('refresh_requested_at')->nullable();
                $table->timestamps();
            });

            DB::table('kiosk_settings')->insert([
                'ticker_messages' => json_encode([
                    [
                        'id' => 'default-1',
                        'text' => 'Selamat datang di UPA Perpustakaan Politeknik Negeri Batam. Silakan tap KTP/KTM Anda pada Gate Scanner sebelum memasuki area perpustakaan.',
                        'active' => true,
                    ],
                    [
                        'id' => 'default-2',
                        'text' => 'Jam Layanan: Senin - Kamis (08.00 - 22.00 WIB) & Jumat (09.00 - 22.00 WIB).',
                        'active' => true,
                    ],
                    [
                        'id' => 'default-3',
                        'text' => 'INFO JEDA LAYANAN (Shift/Sholat): Pukul 17.00 - 18.30 WIB (Setiap Hari) & 11.30 - 13.30 WIB (Khusus Jumat).',
                        'active' => true,
                    ],
                    [
                        'id' => 'default-4',
                        'text' => 'INFO AKSES GATE: Mohon keluarkan kartu KTP/KTM dari dompet sebelum di-tap pada scanner untuk menghindari bentrok sensor pembacaan ganda.',
                        'active' => true,
                    ],
                ]),
                'max_tank_capacity' => 400,
                'cooldown_seconds' => 30,
                'gate_mode' => 'normal',
                'emergency_message' => null,
                'force_refresh_token' => null,
                'refresh_requested_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!Schema::hasTable('kiosk_heartbeats')) {
            Schema::create('kiosk_heartbeats', function (Blueprint $table) {
                $table->id();
                $table->string('kiosk_key', 64)->unique();
                $table->timestamp('last_heartbeat_at')->nullable()->index();
                $table->string('client_status', 30)->default('online');
                $table->unsignedInteger('pending_offline_logs')->default(0);
                $table->json('client_info')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kiosk_heartbeats');
        Schema::dropIfExists('kiosk_settings');
    }
};
