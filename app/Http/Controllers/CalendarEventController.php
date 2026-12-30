<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCalendarEventRequest;
use App\Http\Requests\UpdateCalendarEventRequest;
use App\Models\CalendarEvent;
use App\Services\CalendarEventNotificationService;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class CalendarEventController extends Controller
{
    public function __construct(
        private readonly CalendarEventNotificationService $notifier,
        private readonly WilayahCacheService $wilayahCache,
    ) {}

    public function publicIndex(Request $request): Response
    {
        $now = now(CalendarEvent::TIMEZONE);
        [$month, $year, $monthNumber] = $this->resolveMonth((string) $request->query('month', ''), $now);
        $kategori = trim(mb_strtoupper((string) $request->query('kategori', ''), 'UTF-8'));
        $search = trim((string) $request->query('search', ''));

        $monthQuery = CalendarEvent::query()
            ->published()
            ->inMonth($year, $monthNumber)
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai');

        if ($kategori !== '') {
            $monthQuery->where('kategori', $kategori);
        }

        if ($search !== '') {
            $this->applySearch($monthQuery, $search);
        }

        $monthEvents = $monthQuery
            ->get()
            ->map(fn (CalendarEvent $event): array => $event->toDisplayArray($now))
            ->values()
            ->all();

        $upcomingQuery = CalendarEvent::query()
            ->published()
            ->upcoming($now)
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai');

        if ($kategori !== '') {
            $upcomingQuery->where('kategori', $kategori);
        }

        if ($search !== '') {
            $this->applySearch($upcomingQuery, $search);
        }

        $upcomingEvents = $upcomingQuery
            ->limit(20)
            ->get()
            ->map(fn (CalendarEvent $event): array => $event->toDisplayArray($now))
            ->values()
            ->all();

        return Inertia::render('CalendarEvent/PublicIndex', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'kecamatanCount' => count($this->wilayahCache->getKecamatans()),
            'month' => $month,
            'monthEvents' => $monthEvents,
            'upcomingEvents' => $upcomingEvents,
            'kategoriOptions' => CalendarEvent::KATEGORI_OPTIONS,
            'filters' => [
                'month' => $month,
                'kategori' => $kategori,
                'search' => $search,
            ],
            'summary' => [
                'month_count' => count($monthEvents),
                'upcoming_count' => CalendarEvent::query()->published()->upcoming($now)->count(),
                'total_published' => CalendarEvent::query()->published()->count(),
            ],
        ]);
    }

    public function index(Request $request): Response
    {
        $now = now(CalendarEvent::TIMEZONE);
        [$month, $year, $monthNumber] = $this->resolveMonth((string) $request->query('month', ''), $now);
        $kategori = trim(mb_strtoupper((string) $request->query('kategori', ''), 'UTF-8'));
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', 'semua'));

        $monthEvents = CalendarEvent::query()
            ->with('creator:id,name')
            ->inMonth($year, $monthNumber)
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai')
            ->get()
            ->map(fn (CalendarEvent $event): array => $event->toDisplayArray($now))
            ->values()
            ->all();

        $listQuery = CalendarEvent::query()
            ->with('creator:id,name')
            ->orderByDesc('tanggal_mulai')
            ->orderBy('waktu_mulai');

        if ($kategori !== '') {
            $listQuery->where('kategori', $kategori);
        }

        if ($search !== '') {
            $this->applySearch($listQuery, $search);
        }

        $today = $now->copy()->startOfDay()->toDateString();

        match ($status) {
            'akan_datang' => $listQuery->where('is_published', true)->upcoming($now),
            'selesai' => $listQuery->where(function ($query) use ($today): void {
                $query->where(function ($sub) use ($today): void {
                    $sub->whereNotNull('tanggal_selesai')
                        ->whereDate('tanggal_selesai', '<', $today);
                })->orWhere(function ($sub) use ($today): void {
                    $sub->whereNull('tanggal_selesai')
                        ->whereDate('tanggal_mulai', '<', $today);
                });
            }),
            'draft' => $listQuery->where('is_published', false),
            default => null,
        };

        $events = $listQuery
            ->paginate(12)
            ->withQueryString()
            ->through(fn (CalendarEvent $event): array => $event->toDisplayArray($now));

        return Inertia::render('CalendarEvent/Manage', [
            'month' => $month,
            'monthEvents' => $monthEvents,
            'events' => $events,
            'kategoriOptions' => CalendarEvent::KATEGORI_OPTIONS,
            'filters' => [
                'month' => $month,
                'kategori' => $kategori,
                'search' => $search,
                'status' => $status,
            ],
            'stats' => [
                'total' => CalendarEvent::query()->count(),
                'upcoming' => CalendarEvent::query()->published()->upcoming($now)->count(),
                'month_count' => count($monthEvents),
                'draft_count' => CalendarEvent::query()->where('is_published', false)->count(),
            ],
            'gowaReady' => $this->notifier->isReady(),
            'adminBidangRecipientsCount' => $this->notifier->recipientsCount(),
        ]);
    }

    public function store(StoreCalendarEventRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $sendNotification = $request->has('send_notification')
            ? $request->boolean('send_notification')
            : true;

        $event = CalendarEvent::create([
            'judul' => $validated['judul'],
            'kategori' => $validated['kategori'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'lokasi' => $validated['lokasi'],
            'penyelenggara' => $validated['penyelenggara'] ?? null,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
            'waktu_mulai' => $validated['waktu_mulai'] ?? null,
            'waktu_selesai' => $validated['waktu_selesai'] ?? null,
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : true,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        $flashMessage = 'Event berhasil ditambahkan ke Calendar of Event.';

        if ($sendNotification && $event->is_published && $event->isUpcoming()) {
            $notifyResult = $this->notifier->notifyNewEventIfUpcoming($event);
            if (! $notifyResult['skipped']) {
                $flashMessage .= ' '.$notifyResult['message'];
            }
        }

        return back()->with('success', $flashMessage);
    }

    public function update(UpdateCalendarEventRequest $request, CalendarEvent $event): RedirectResponse
    {
        $validated = $request->validated();

        $event->update([
            'judul' => $validated['judul'],
            'kategori' => $validated['kategori'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'lokasi' => $validated['lokasi'],
            'penyelenggara' => $validated['penyelenggara'] ?? null,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
            'waktu_mulai' => $validated['waktu_mulai'] ?? null,
            'waktu_selesai' => $validated['waktu_selesai'] ?? null,
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : $event->is_published,
            'updated_by' => $request->user()?->id,
        ]);

        $flashMessage = 'Data event berhasil diperbarui.';

        if ($event->is_published && $event->isUpcoming() && $event->notified_created_at === null) {
            $notifyResult = $this->notifier->notifyNewEventIfUpcoming($event);
            if (! $notifyResult['skipped']) {
                $flashMessage .= ' '.$notifyResult['message'];
            }
        }

        return back()->with('success', $flashMessage);
    }

    public function destroy(CalendarEvent $event): RedirectResponse
    {
        $event->delete();

        return back()->with('success', 'Event berhasil dihapus dari Calendar of Event.');
    }

    public function notify(CalendarEvent $event): RedirectResponse
    {
        $result = $this->notifier->notifySingleEvent($event);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function notifyUpcoming(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:7'],
            'force' => ['nullable', 'boolean'],
        ]);

        $days = (int) ($validated['days'] ?? 1);
        $force = $request->boolean('force');

        $result = $this->notifier->notifyUpcomingEvents($days, $force);

        if ($result['skipped']) {
            return back()->with('error', $result['message']);
        }

        if ($result['sent'] === 0 && $result['failed'] > 0) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    private function resolveMonth(string $rawMonth, Carbon $now): array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', trim($rawMonth), $matches) === 1) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            if ($year >= 2000 && $year <= 2100 && $month >= 1 && $month <= 12) {
                return [sprintf('%04d-%02d', $year, $month), $year, $month];
            }
        }

        return [$now->format('Y-m'), $now->year, $now->month];
    }

    private function applySearch($query, string $search): void
    {
        $like = '%'.mb_strtolower($search, 'UTF-8').'%';

        $query->where(function ($subQuery) use ($like): void {
            $subQuery->whereRaw('LOWER(judul) LIKE ?', [$like])
                ->orWhereRaw('LOWER(lokasi) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(penyelenggara, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(deskripsi, \'\')) LIKE ?', [$like]);
        });
    }
}
