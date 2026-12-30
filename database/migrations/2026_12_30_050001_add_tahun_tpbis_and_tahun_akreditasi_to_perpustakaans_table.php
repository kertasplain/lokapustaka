<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perpustakaans', function (Blueprint $table): void {
            $table->unsignedSmallInteger('tahun_tpbis')->nullable()->after('badge_tpbis');
            $table->unsignedSmallInteger('tahun_akreditasi')->nullable()->after('badge_akreditasi');
        });
    }

    public function down(): void
    {
        Schema::table('perpustakaans', function (Blueprint $table): void {
            $table->dropColumn(['tahun_tpbis', 'tahun_akreditasi']);
        });
    }
};
