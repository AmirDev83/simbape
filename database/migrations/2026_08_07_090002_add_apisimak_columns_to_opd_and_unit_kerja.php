<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opd', function (Blueprint $table) {
            $table->string('apisimak_id', 30)->nullable()->unique()->after('id');
            $table->enum('sumber_data', ['apisimak', 'manual'])->default('manual')->after('status_aktif');
            $table->timestamp('synced_at')->nullable()->after('sumber_data');
        });

        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->string('apisimak_id', 30)->nullable()->unique()->after('id');
            $table->enum('sumber_data', ['apisimak', 'manual'])->default('manual')->after('status_aktif');
            $table->timestamp('synced_at')->nullable()->after('sumber_data');
        });
    }

    public function down(): void
    {
        Schema::table('opd', function (Blueprint $table) {
            $table->dropColumn(['apisimak_id', 'sumber_data', 'synced_at']);
        });

        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropColumn(['apisimak_id', 'sumber_data', 'synced_at']);
        });
    }
};
