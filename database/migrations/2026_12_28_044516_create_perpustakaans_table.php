<?php

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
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
        Schema::create('perpustakaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->index('user_id');
            $table->foreignId('provinsi_id')->constrained()->restrictOnDelete();
            $table->index('provinsi_id');
            $table->foreignId('kabupaten_id')->constrained()->restrictOnDelete();
            $table->index('kabupaten_id');

            // Identitas
            $table->string('npp', 20)->unique();
            $table->string('nama', 200)->index();
            $table->string('jenis_perpustakaan', 30)->index();
            $table->string('status_kelembagaan', 50)->nullable();

            // Lokasi
            $table->text('alamat');
            $table->string('kecamatan', 120)->nullable();
            $table->string('desa', 120)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // SDM & Koleksi
            $table->unsignedInteger('jumlah_pustakawan')->default(0);
            $table->unsignedInteger('jumlah_tenaga_teknis')->default(0);
            $table->unsignedInteger('jumlah_judul_buku')->default(0);
            $table->unsignedInteger('jumlah_eksemplar_buku')->default(0);
            $table->unsignedInteger('jumlah_koleksi_digital')->default(0);

            // Sarana & Layanan
            $table->decimal('luas_gedung', 10, 2)->nullable();
            $table->unsignedInteger('jumlah_pengunjung_bulanan')->default(0);
            $table->string('status_akreditasi', 20)->default(StatusAkreditasi::Belum->value)->index();
            $table->string('jam_operasional', 150)->nullable();

            // Legalitas & Verifikasi
            $table->string('dokumen_sk_path', 255)->nullable();
            $table->string('status', 20)->default(StatusVerifikasi::Draft->value)->index();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['kabupaten_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perpustakaans');
    }
};
