<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('menus')) {
            return;
        }

        $disabilitasIds = DB::table('menus')
            ->where('title', 'Layanan Disabilitas')
            ->pluck('id');

        if ($disabilitasIds->isNotEmpty()) {
            if (Schema::hasTable('steps')) {
                DB::table('steps')->whereIn('menu_id', $disabilitasIds)->delete();
            }

            DB::table('menus')->whereIn('id', $disabilitasIds)->delete();
        }

        // Rapikan nomor urut Kuesioner Layanan (09 -> 08) jika 08 sudah kosong
        $hasNum08 = DB::table('menus')->whereNull('deleted_at')->where('num', '08')->exists();
        if (!$hasNum08) {
            DB::table('menus')
                ->where('title', 'Kuesioner Layanan')
                ->where('num', '09')
                ->update(['num' => '08', 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Penghapusan data menu Layanan Disabilitas tidak dikembalikan otomatis.
    }
};
