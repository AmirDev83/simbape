<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->string('simpeg_id', 30)->nullable()->unique()->after('id');
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('nama');
            $table->enum('sumber_data', ['simpeg', 'manual'])->default('manual')->after('status_aktif');
            $table->timestamp('synced_at')->nullable()->after('sumber_data');
        });
    }

    public function down(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->dropColumn(['simpeg_id', 'jenis_kelamin', 'sumber_data', 'synced_at']);
        });
    }
};
