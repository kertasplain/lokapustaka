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
        Schema::create('verifikasi_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perpustakaan_id')->constrained()->cascadeOnDelete();
            $table->index('perpustakaan_id');
            $table->foreignId('verifikator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index('verifikator_id');
            $table->string('status_sebelumnya', 20)->nullable();
            $table->string('status_sesudahnya', 20)->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verifikasi_logs');
    }
};
