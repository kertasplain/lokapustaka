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
            $table->string('nama_pengelola', 150)->nullable()->after('status_kelembagaan');
            $table->string('kontak_pengelola', 50)->nullable()->after('nama_pengelola');
            $table->string('email_pengelola', 150)->nullable()->after('kontak_pengelola');
            $table->unsignedInteger('jumlah_anggota')->default(0)->after('jumlah_koleksi_digital');
            $table->boolean('badge_tpbis')->default(false)->index()->after('status_akreditasi');
            $table->boolean('badge_akreditasi')->default(false)->index()->after('badge_tpbis');
            $table->text('badge_catatan')->nullable()->after('badge_akreditasi');
            $table->timestamp('badge_updated_at')->nullable()->after('badge_catatan');
            $table->foreignId('badge_updated_by')->nullable()->after('badge_updated_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 50)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('perpustakaans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('badge_updated_by');
            $table->dropColumn([
                'nama_pengelola',
                'kontak_pengelola',
                'email_pengelola',
                'jumlah_anggota',
                'badge_tpbis',
                'badge_akreditasi',
                'badge_catatan',
                'badge_updated_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->nullable(false)->default('mitra')->change();
        });
    }
};
