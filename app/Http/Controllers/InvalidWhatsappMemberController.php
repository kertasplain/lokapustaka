<?php

namespace App\Http\Controllers;

use App\Models\InlisliteInvalidWhatsappMember;
use App\Services\GowaNotificationService;
use App\Services\GowaSettingService;
use App\Services\InvalidWhatsappMemberService;
use App\Support\CsvSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvalidWhatsappMemberController extends Controller
{
    public function __construct(
        private readonly InvalidWhatsappMemberService $service,
        private readonly GowaSettingService $gowaSettings,
        private readonly GowaNotificationService $gowaNotifier,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', InlisliteInvalidWhatsappMember::STATUS_PENDING);
        if (! in_array($status, [
            InlisliteInvalidWhatsappMember::STATUS_PENDING,
            InlisliteInvalidWhatsappMember::STATUS_RESOLVED,
            'all',
        ], true)) {
            $status = InlisliteInvalidWhatsappMember::STATUS_PENDING;
        }

        $failureType = (string) $request->query('failure_type', 'all');
        if (! in_array($failureType, [
            'all',
            InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
            InlisliteInvalidWhatsappMember::TYPE_INVALID_FORMAT,
        ], true)) {
            $failureType = 'all';
        }

        $search = trim((string) $request->query('search', ''));

        $members = $this->filteredQuery($status, $failureType, $search)
            ->with('resolvedBy:id,name')
            ->orderByDesc('last_failed_at')
            ->orderBy('member_name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (InlisliteInvalidWhatsappMember $member): array => [
                'id' => $member->id,
                'member_no' => $member->member_no,
                'member_name' => $member->member_name,
                'phone' => $member->phone,
                'failure_type' => $member->failure_type,
                'failure_type_label' => $member->failureTypeLabel(),
                'reason' => $member->reason,
                'failure_count' => $member->failure_count,
                'last_due_date' => $member->last_due_date?->format('d/m/Y'),
                'last_books_summary' => $member->last_books_summary,
                'last_failed_at' => $member->last_failed_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'status' => $member->status,
                'admin_notified_at' => $member->admin_notified_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'resolved_at' => $member->resolved_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'resolved_by_name' => $member->resolvedBy?->name,
                'notes' => $member->notes,
            ]);

        $gowa = $this->gowaSettings->config();

        return Inertia::render('InvalidWhatsapp/Index', [
            'members' => $members,
            'stats' => $this->service->getStats(),
            'filters' => [
                'status' => $status,
                'failure_type' => $failureType,
                'search' => $search,
            ],
            'scheduledNotifyTime' => InvalidWhatsappMemberService::SCHEDULED_NOTIFY_TIME,
            'gowaReady' => $gowa['base_url'] !== '',
            'gowaEnabled' => (bool) $gowa['enabled'],
            'adminBidangRecipientsCount' => count($this->gowaNotifier->parseRecipients($gowa['admin_bidang_phones'])),
            'messageTemplate' => $this->service->getMessageTemplate(),
            'defaultMessageTemplate' => InvalidWhatsappMemberService::DEFAULT_MESSAGE_TEMPLATE,
        ]);
    }

    public function updateTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'message_template' => ['required', 'string', 'min:20', 'max:4000'],
        ], [
            'message_template.required' => 'Template pesan WhatsApp wajib diisi.',
            'message_template.min' => 'Template pesan WhatsApp minimal 20 karakter.',
            'message_template.max' => 'Template pesan WhatsApp maksimal 4000 karakter.',
        ]);

        $this->service->updateMessageTemplate($validated['message_template']);

        return back()->with('success', 'Template pesan WhatsApp pembaruan nomor pemustaka berhasil disimpan.');
    }

    public function resolve(Request $request, InlisliteInvalidWhatsappMember $member): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $member->forceFill([
            'status' => InlisliteInvalidWhatsappMember::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by' => $request->user()?->id,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ])->save();

        return back()->with('success', "Pemustaka {$member->member_name} ({$member->member_no}) ditandai sudah diperbarui.");
    }

    public function reopen(InlisliteInvalidWhatsappMember $member): RedirectResponse
    {
        $member->forceFill([
            'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
            'resolved_at' => null,
            'resolved_by' => null,
            'admin_notified_at' => null,
        ])->save();

        return back()->with('success', "Pemustaka {$member->member_name} ({$member->member_no}) dibuka kembali ke daftar perlu diperbarui.");
    }

    public function notifyAdmin(Request $request): RedirectResponse
    {
        $result = $this->service->notifyAdminBidang(false, null, $request->user());

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function notifySingle(Request $request, InlisliteInvalidWhatsappMember $member): RedirectResponse
    {
        $result = $this->service->notifyAdminBidang(false, $member, $request->user());

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function export(Request $request): StreamedResponse
    {
        $status = (string) $request->query('status', 'all');
        $failureType = (string) $request->query('failure_type', 'all');
        $search = trim((string) $request->query('search', ''));

        $rows = $this->filteredQuery($status, $failureType, $search)
            ->with('resolvedBy:id,name')
            ->orderByDesc('last_failed_at')
            ->orderBy('member_name')
            ->get();

        $filename = 'pemustaka-wa-tidak-valid-'.now('Asia/Jakarta')->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel langsung membaca karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No. Anggota',
                'Nama Pemustaka',
                'Nomor HP',
                'Kategori Masalah',
                'Keterangan',
                'Jumlah Gagal',
                'Jatuh Tempo Terakhir',
                'Ringkasan Buku',
                'Gagal Terakhir (WIB)',
                'Status',
                'Notifikasi Admin (WIB)',
                'Diperbarui Pada (WIB)',
                'Ditandai Oleh',
                'Catatan',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, CsvSanitizer::row([
                    $row->member_no,
                    $row->member_name,
                    $row->phone ?? '',
                    $row->failureTypeLabel(),
                    $row->reason,
                    $row->failure_count,
                    $row->last_due_date?->format('Y-m-d') ?? '',
                    $row->last_books_summary ?? '',
                    $row->last_failed_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i') ?? '',
                    $row->status === InlisliteInvalidWhatsappMember::STATUS_RESOLVED ? 'Sudah Diperbarui' : 'Perlu Diperbarui',
                    $row->admin_notified_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i') ?? '',
                    $row->resolved_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i') ?? '',
                    $row->resolvedBy?->name ?? '',
                    $row->notes ?? '',
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function filteredQuery(string $status, string $failureType, string $search): Builder
    {
        $query = InlisliteInvalidWhatsappMember::query();

        if (in_array($status, [
            InlisliteInvalidWhatsappMember::STATUS_PENDING,
            InlisliteInvalidWhatsappMember::STATUS_RESOLVED,
        ], true)) {
            $query->where('status', $status);
        }

        if (in_array($failureType, [
            InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
            InlisliteInvalidWhatsappMember::TYPE_INVALID_FORMAT,
        ], true)) {
            $query->where('failure_type', $failureType);
        }

        if ($search !== '') {
            $pattern = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw('LOWER(member_name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(member_no) LIKE ?', [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$pattern]);
            });
        }

        return $query;
    }
}
