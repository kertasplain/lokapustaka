<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('perpustakaans', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun_berdiri')->nullable()->after('status_kelembagaan');
            $table->string('website', 255)->nullable()->after('email_pengelola');
            $table->string('kode_pos', 10)->nullable()->after('desa');
            $table->string('sumber_data', 30)->default('manual')->index()->after('status');
            $table->timestamp('perpusnas_synced_at')->nullable()->after('sumber_data');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('perpustakaans', function (Blueprint $table) {
            $table->dropColumn([
                'tahun_berdiri',
                'website',
                'kode_pos',
                'sumber_data',
                'perpusnas_synced_at',
            ]);
        });
    }
};
