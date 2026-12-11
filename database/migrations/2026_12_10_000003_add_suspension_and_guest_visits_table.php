<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_suspended')) {
                $table->boolean('is_suspended')->default(false)->after('expired_at')->index();
            }
            if (!Schema::hasColumn('users', 'membership_note')) {
                $table->string('membership_note', 255)->nullable()->after('is_suspended');
            }
        });

        if (!Schema::hasTable('guest_visits')) {
            Schema::create('guest_visits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('name');
                $table->string('identifier', 100)->nullable()->index();
                $table->string('origin_institution', 150)->nullable();
                $table->string('category', 60)->default('Alumni / Lulus')->index();
                $table->string('purpose', 255);
                $table->string('note', 255)->nullable();
                $table->timestamp('visited_at')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_visits');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'membership_note')) {
                $table->dropColumn('membership_note');
            }
            if (Schema::hasColumn('users', 'is_suspended')) {
                $table->dropColumn('is_suspended');
            }
        });
    }
};
