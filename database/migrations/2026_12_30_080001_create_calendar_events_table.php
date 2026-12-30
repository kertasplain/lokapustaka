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
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('kategori', 80)->default('LITERASI')->index();
            $table->text('deskripsi')->nullable();
            $table->string('lokasi', 255);
            $table->string('penyelenggara', 200)->nullable();
            $table->date('tanggal_mulai')->index();
            $table->date('tanggal_selesai')->nullable()->index();
            $table->string('waktu_mulai', 10)->nullable();
            $table->string('waktu_selesai', 10)->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('notified_created_at')->nullable();
            $table->timestamp('notified_upcoming_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
