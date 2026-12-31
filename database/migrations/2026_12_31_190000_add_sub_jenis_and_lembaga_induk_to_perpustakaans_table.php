<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perpustakaans', function (Blueprint $table): void {
            $table->string('sub_jenis_perpustakaan', 120)->nullable()->after('jenis_perpustakaan');
            $table->string('lembaga_induk', 200)->nullable()->after('sub_jenis_perpustakaan');
        });
    }

    public function down(): void
    {
        Schema::table('perpustakaans', function (Blueprint $table): void {
            $table->dropColumn(['sub_jenis_perpustakaan', 'lembaga_induk']);
        });
    }
};
