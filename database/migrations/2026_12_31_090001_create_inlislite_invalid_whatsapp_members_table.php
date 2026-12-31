<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inlislite_invalid_whatsapp_members', function (Blueprint $table): void {
            $table->id();
            $table->string('member_no', 100)->unique();
            $table->string('member_name', 255);
            $table->string('phone', 50)->nullable();
            $table->string('failure_type', 30)->default('not_on_whatsapp')->index();
            $table->string('reason', 255);
            $table->unsignedInteger('failure_count')->default(1);
            $table->date('last_due_date')->nullable();
            $table->text('last_books_summary')->nullable();
            $table->timestamp('last_failed_at')->nullable()->index();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('admin_notified_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        if (! Schema::hasTable('inlislite_reminder_logs')) {
            return;
        }

        $failedLogs = DB::table('inlislite_reminder_logs')
            ->where('status', 'failed')
            ->orderBy('id')
            ->get();

        if ($failedLogs->isEmpty()) {
            return;
        }

        $lastSentByMember = DB::table('inlislite_reminder_logs')
            ->where('status', 'sent')
            ->selectRaw('member_no, MAX(COALESCE(sent_at, created_at)) as last_sent_at')
            ->groupBy('member_no')
            ->pluck('last_sent_at', 'member_no')
            ->all();

        $aggregated = [];
        $now = now();

        foreach ($failedLogs as $log) {
            $errorMessage = (string) ($log->error_message ?? '');
            $failureType = null;
            $reason = null;

            if (
                stripos($errorMessage, 'Nomor tidak ada di Whatsapp') !== false
                || stripos($errorMessage, 'status HTTP 400') !== false
                || stripos($errorMessage, 'not on WhatsApp') !== false
            ) {
                $failureType = 'not_on_whatsapp';
                $reason = 'Nomor tidak ada di Whatsapp';
            } elseif (
                stripos($errorMessage, 'kosong atau tidak valid') !== false
                || stripos($errorMessage, 'Format nomor WhatsApp') !== false
            ) {
                $failureType = 'invalid_format';
                $reason = 'Nomor WhatsApp anggota kosong atau tidak valid.';
            }

            if ($failureType === null) {
                continue;
            }

            $memberNo = (string) $log->member_no;
            if (! isset($aggregated[$memberNo])) {
                $aggregated[$memberNo] = [
                    'member_no' => $memberNo,
                    'member_name' => (string) $log->member_name,
                    'phone' => $log->phone,
                    'failure_type' => $failureType,
                    'reason' => $reason,
                    'failure_count' => 1,
                    'last_due_date' => $log->due_date,
                    'last_books_summary' => $log->books_summary,
                    'last_failed_at' => $log->created_at ?? $now,
                ];
            } else {
                $aggregated[$memberNo]['member_name'] = (string) $log->member_name;
                $aggregated[$memberNo]['phone'] = $log->phone;
                $aggregated[$memberNo]['failure_type'] = $failureType;
                $aggregated[$memberNo]['reason'] = $reason;
                $aggregated[$memberNo]['failure_count']++;
                $aggregated[$memberNo]['last_due_date'] = $log->due_date;
                $aggregated[$memberNo]['last_books_summary'] = $log->books_summary;
                $aggregated[$memberNo]['last_failed_at'] = $log->created_at ?? $now;
            }
        }

        foreach ($aggregated as $memberNo => $row) {
            $lastSentAt = $lastSentByMember[$memberNo] ?? null;
            $isResolved = $lastSentAt !== null && strtotime((string) $lastSentAt) > strtotime((string) $row['last_failed_at']);

            DB::table('inlislite_invalid_whatsapp_members')->insert([
                ...$row,
                'status' => $isResolved ? 'resolved' : 'pending',
                'admin_notified_at' => null,
                'resolved_at' => $isResolved ? $lastSentAt : null,
                'resolved_by' => null,
                'notes' => $isResolved ? 'Otomatis terselesaikan: pengiriman reminder WhatsApp berhasil.' : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inlislite_invalid_whatsapp_members');
    }
};
