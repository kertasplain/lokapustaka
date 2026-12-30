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
        Schema::create('kunjungan_bulanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perpustakaan_id')->constrained()->cascadeOnDelete();
            $table->index('perpustakaan_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedInteger('jumlah_kunjungan')->default(0);
            $table->unsignedInteger('jumlah_anggota_baru')->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['perpustakaan_id', 'tahun', 'bulan']);
            $table->index(['tahun', 'bulan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kunjungan_bulanans');
    }
};
