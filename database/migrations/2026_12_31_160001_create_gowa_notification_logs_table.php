<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gowa_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('notification_type', 40)->index();
            $table->string('recipient_name', 191)->nullable();
            $table->string('phone', 80)->index();
            $table->text('message');
            $table->string('status', 20)->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('error_message')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trigger_source', 40)->default('system');
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamps();

            $table->index(['notification_type', 'status', 'created_at'], 'gowa_notif_logs_type_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gowa_notification_logs');
    }
};
