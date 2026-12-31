<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inlislite_reminder_logs', function (Blueprint $table): void {
            $table->string('notification_type', 20)->default('due_reminder')->after('id')->index();
            $table->index(['notification_type', 'due_date', 'member_no', 'status'], 'inlislite_logs_type_date_member_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('inlislite_reminder_logs', function (Blueprint $table): void {
            $table->dropIndex('inlislite_logs_type_date_member_status_idx');
            $table->dropColumn('notification_type');
        });
    }
};
