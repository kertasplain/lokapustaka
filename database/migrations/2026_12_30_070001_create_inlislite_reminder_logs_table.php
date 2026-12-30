<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inlislite_reminder_logs', function (Blueprint $table): void {
            $table->id();
            $table->date('due_date')->index();
            $table->string('member_no', 100);
            $table->string('member_name', 255);
            $table->string('phone', 50)->nullable();
            $table->unsignedInteger('books_count')->default(1);
            $table->text('books_summary');
            $table->text('loan_item_ids')->nullable();
            $table->string('status', 20)->default('sent');
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['due_date', 'member_no', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inlislite_reminder_logs');
    }
};
