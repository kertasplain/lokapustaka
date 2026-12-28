<?php

use App\Enums\UserRole;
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
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique()->after('email');
            $table->foreignId('kabupaten_id')->nullable()->after('google_id')->constrained()->nullOnDelete();
            $table->index('kabupaten_id');
            $table->string('role', 30)->default(UserRole::Mitra->value)->index()->after('kabupaten_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kabupaten_id');
            $table->dropColumn(['google_id', 'role']);
        });
    }
};
