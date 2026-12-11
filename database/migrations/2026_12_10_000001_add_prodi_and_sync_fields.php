<?php

use App\Services\NimProdiMapper;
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
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'prodi')) {
                    $table->string('prodi', 150)->nullable()->index()->after('nim');
                }
            });
        }

        if (Schema::hasTable('visitor_logs')) {
            Schema::table('visitor_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('visitor_logs', 'prodi')) {
                    $table->string('prodi', 150)->nullable()->index()->after('scanned_code');
                }
                if (!Schema::hasColumn('visitor_logs', 'client_event_id')) {
                    $table->string('client_event_id', 64)->nullable()->unique()->after('status');
                }
                if (!Schema::hasColumn('visitor_logs', 'is_offline_sync')) {
                    $table->boolean('is_offline_sync')->default(false)->after('client_event_id');
                }
                if (!Schema::hasColumn('visitor_logs', 'scanned_at')) {
                    $table->timestamp('scanned_at')->nullable()->after('is_offline_sync');
                }
            });
        }

        // Backfill kolom prodi untuk data anggota dan log yang sudah ada secara aman
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'prodi')) {
            DB::table('users')
                ->whereNull('prodi')
                ->orderBy('id')
                ->chunkById(200, function ($users) {
                    foreach ($users as $user) {
                        if (($user->role ?? 'mahasiswa') === 'admin' && empty($user->nim)) {
                            continue;
                        }
                        DB::table('users')
                            ->where('id', $user->id)
                            ->update([
                                'prodi' => NimProdiMapper::resolve($user->nim),
                            ]);
                    }
                });
        }

        if (Schema::hasTable('visitor_logs') && Schema::hasColumn('visitor_logs', 'prodi')) {
            $userProdiMap = Schema::hasTable('users')
                ? DB::table('users')->pluck('prodi', 'id')->all()
                : [];
            $userNimMap = Schema::hasTable('users')
                ? DB::table('users')->pluck('nim', 'id')->all()
                : [];

            DB::table('visitor_logs')
                ->whereNull('prodi')
                ->orderBy('id')
                ->chunkById(200, function ($logs) use ($userProdiMap, $userNimMap) {
                    foreach ($logs as $log) {
                        $resolved = null;
                        if ($log->user_id && isset($userProdiMap[$log->user_id]) && $userProdiMap[$log->user_id]) {
                            $resolved = $userProdiMap[$log->user_id];
                        } elseif ($log->user_id && isset($userNimMap[$log->user_id])) {
                            $resolved = NimProdiMapper::resolve($userNimMap[$log->user_id]);
                        } else {
                            $resolved = NimProdiMapper::resolve($log->scanned_code);
                        }

                        DB::table('visitor_logs')
                            ->where('id', $log->id)
                            ->update(['prodi' => $resolved]);
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('visitor_logs')) {
            Schema::table('visitor_logs', function (Blueprint $table) {
                $cols = array_filter(['prodi', 'client_event_id', 'is_offline_sync', 'scanned_at'], fn ($c) => Schema::hasColumn('visitor_logs', $c));
                if (!empty($cols)) {
                    $table->dropColumn(array_values($cols));
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'prodi')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('prodi');
            });
        }
    }
};
