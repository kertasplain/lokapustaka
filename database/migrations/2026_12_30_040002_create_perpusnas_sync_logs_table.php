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
        Schema::create('perpusnas_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sumber', 30);
            $table->string('referensi', 255)->nullable();
            $table->string('status', 20)->index();
            $table->unsignedInteger('total_diproses')->default(0);
            $table->unsignedInteger('total_dibuat')->default(0);
            $table->unsignedInteger('total_diperbarui')->default(0);
            $table->unsignedInteger('total_dilewati')->default(0);
            $table->text('ringkasan')->nullable();
            $table->json('detail_errors')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perpusnas_sync_logs');
    }
};
