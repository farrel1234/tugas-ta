<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tryAddIndex = function (string $tableName, array|string $columns, string $indexName): void {
            if (!Schema::hasTable($tableName)) {
                return;
            }
            try {
                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                });
            } catch (\Throwable $e) {
                // Abaikan jika index sudah ada sebelumnya
            }
        };

        $tryAddIndex('visitor_logs', ['created_at', 'status'], 'idx_visitor_logs_created_status');
        $tryAddIndex('visitor_logs', ['status', 'created_at'], 'idx_visitor_logs_status_created');
        $tryAddIndex('users', 'role', 'idx_users_role');
        $tryAddIndex('users', 'kode_kartu', 'idx_users_kode_kartu');
        $tryAddIndex('users', 'nim', 'idx_users_nim');
        $tryAddIndex('menus', 'deleted_at', 'idx_menus_deleted_at');
    }

    public function down(): void
    {
        $tryDropIndex = function (string $tableName, string $indexName): void {
            if (!Schema::hasTable($tableName)) {
                return;
            }
            try {
                Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                    $table->dropIndex($indexName);
                });
            } catch (\Throwable $e) {
                // Abaikan jika tidak ditemukan
            }
        };

        $tryDropIndex('visitor_logs', 'idx_visitor_logs_created_status');
        $tryDropIndex('visitor_logs', 'idx_visitor_logs_status_created');
        $tryDropIndex('users', 'idx_users_role');
        $tryDropIndex('users', 'idx_users_kode_kartu');
        $tryDropIndex('users', 'idx_users_nim');
        $tryDropIndex('menus', 'idx_menus_deleted_at');
    }
};
