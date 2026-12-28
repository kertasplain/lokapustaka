<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mitra\StorePerpustakaanRequest;
use App\Http\Requests\Mitra\UpdatePerpustakaanRequest;
use App\Models\Perpustakaan;
use App\Models\VerifikasiLog;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerpustakaanController extends Controller
{
    public function __construct(private readonly WilayahCacheService $wilayahCache) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $query = Perpustakaan::query()
            ->forUser($user)
            ->with(['provinsi:id,nama', 'kabupaten:id,nama'])
            ->latest();

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('npp', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && in_array($status, StatusVerifikasi::values(), true)) {
            $query->withStatus($status);
        }

        $perpustakaans = $query
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Perpustakaan $item): array => [
                'id' => $item->id,
                'npp' => $item->npp,
                'nama' => $item->nama,
                'jenis_perpustakaan' => $item->jenis_perpustakaan?->value,
                'jenis_label' => $item->jenis_perpustakaan?->label(),
                'provinsi_nama' => $item->provinsi?->nama,
                'kabupaten_nama' => $item->kabupaten?->nama,
                'status' => $item->status?->value,
                'status_label' => $item->status?->label(),
                'can_edit' => Gate::forUser($user)->allows('update', $item),
                'can_delete' => Gate::forUser($user)->allows('delete', $item),
            ]);

        return Inertia::render('Mitra/Perpustakaan/Index', [
            'perpustakaans' => $perpustakaans,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Perpustakaan::class);

        return Inertia::render('Mitra/Perpustakaan/Form', [
            'perpustakaan' => null,
            'provinsis' => $this->wilayahCache->getProvinsis(),
            'kabupatens' => $this->wilayahCache->getKabupatens(),
            'jenisOptions' => $this->jenisOptions(),
            'akreditasiOptions' => $this->akreditasiOptions(),
        ]);
    }

    public function store(StorePerpustakaanRequest $request): RedirectResponse
    {
        $targetStatus = StatusVerifikasi::from($request->validated('submit_action'));
        $payload = $request->safe()->except(['dokumen_sk', 'submit_action']);

        $perpustakaan = DB::transaction(function () use ($request, $payload, $targetStatus): Perpustakaan {
            if ($request->hasFile('dokumen_sk')) {
                $payload['dokumen_sk_path'] = $request->file('dokumen_sk')->store('dokumen_sk', 'local');
            }

            $payload['user_id'] = $request->user()->id;
            $payload['status'] = $targetStatus;

            $created = Perpustakaan::create($payload);

            if ($targetStatus === StatusVerifikasi::Pending) {
                VerifikasiLog::create([
                    'perpustakaan_id' => $created->id,
                    'verifikator_id' => $request->user()->id,
                    'status_sebelumnya' => null,
                    'status_sesudahnya' => StatusVerifikasi::Pending,
                    'catatan' => 'Pengajuan verifikasi pertama oleh Mitra.',
                ]);
            }

            return $created;
        });

        $message = $targetStatus === StatusVerifikasi::Pending
            ? 'Data perpustakaan berhasil disimpan dan diajukan untuk verifikasi.'
            : 'Data perpustakaan berhasil disimpan sebagai draft.';

        return redirect()->route('mitra.perpustakaan.show', $perpustakaan)
            ->with('success', $message);
    }

    public function show(Request $request, Perpustakaan $perpustakaan): Response
    {
        Gate::authorize('view', $perpustakaan);

        $perpustakaan->load([
            'provinsi:id,nama',
            'kabupaten:id,nama',
            'verifikator:id,name',
            'verifikasiLogs.verifikator:id,name',
        ]);

        $user = $request->user();

        return Inertia::render('Mitra/Perpustakaan/Show', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
                'npp' => $perpustakaan->npp,
                'nama' => $perpustakaan->nama,
                'jenis_perpustakaan' => $perpustakaan->jenis_perpustakaan?->value,
                'jenis_label' => $perpustakaan->jenis_perpustakaan?->label(),
                'status_kelembagaan' => $perpustakaan->status_kelembagaan,
                'provinsi_nama' => $perpustakaan->provinsi?->nama,
                'kabupaten_nama' => $perpustakaan->kabupaten?->nama,
                'kecamatan' => $perpustakaan->kecamatan,
                'desa' => $perpustakaan->desa,
                'alamat' => $perpustakaan->alamat,
                'latitude' => $perpustakaan->latitude,
                'longitude' => $perpustakaan->longitude,
                'jumlah_pustakawan' => $perpustakaan->jumlah_pustakawan,
                'jumlah_tenaga_teknis' => $perpustakaan->jumlah_tenaga_teknis,
                'jumlah_judul_buku' => $perpustakaan->jumlah_judul_buku,
                'jumlah_eksemplar_buku' => $perpustakaan->jumlah_eksemplar_buku,
                'jumlah_koleksi_digital' => $perpustakaan->jumlah_koleksi_digital,
                'luas_gedung' => $perpustakaan->luas_gedung,
                'jumlah_pengunjung_bulanan' => $perpustakaan->jumlah_pengunjung_bulanan,
                'status_akreditasi' => $perpustakaan->status_akreditasi?->value,
                'akreditasi_label' => $perpustakaan->status_akreditasi?->label(),
                'jam_operasional' => $perpustakaan->jam_operasional,
                'status' => $perpustakaan->status?->value,
                'status_label' => $perpustakaan->status?->label(),
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi,
                'verified_at' => $perpustakaan->verified_at?->format('d M Y H:i'),
                'verifikator_nama' => $perpustakaan->verifikator?->name,
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('mitra.perpustakaan.dokumen', $perpustakaan)
                    : null,
                'can_edit' => Gate::forUser($user)->allows('update', $perpustakaan),
                'can_delete' => Gate::forUser($user)->allows('delete', $perpustakaan),
            ],
            'logs' => $perpustakaan->verifikasiLogs->map(fn (VerifikasiLog $log): array => [
                'id' => $log->id,
                'verifikator_nama' => $log->verifikator?->name ?? 'Sistem',
                'status_sebelumnya_label' => $log->status_sebelumnya?->label() ?? 'Baru',
                'status_sesudahnya_label' => $log->status_sesudahnya?->label(),
                'catatan' => $log->catatan,
                'created_at' => $log->created_at?->format('d M Y H:i'),
            ]),
        ]);
    }

    public function edit(Perpustakaan $perpustakaan): Response
    {
        Gate::authorize('update', $perpustakaan);

        return Inertia::render('Mitra/Perpustakaan/Form', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
                'npp' => $perpustakaan->npp,
                'nama' => $perpustakaan->nama,
                'jenis_perpustakaan' => $perpustakaan->jenis_perpustakaan?->value,
                'status_kelembagaan' => $perpustakaan->status_kelembagaan ?? '',
                'provinsi_id' => $perpustakaan->provinsi_id,
                'kabupaten_id' => $perpustakaan->kabupaten_id,
                'alamat' => $perpustakaan->alamat,
                'kecamatan' => $perpustakaan->kecamatan ?? '',
                'desa' => $perpustakaan->desa ?? '',
                'latitude' => $perpustakaan->latitude ?? '',
                'longitude' => $perpustakaan->longitude ?? '',
                'jumlah_pustakawan' => $perpustakaan->jumlah_pustakawan,
                'jumlah_tenaga_teknis' => $perpustakaan->jumlah_tenaga_teknis,
                'jumlah_judul_buku' => $perpustakaan->jumlah_judul_buku,
                'jumlah_eksemplar_buku' => $perpustakaan->jumlah_eksemplar_buku,
                'jumlah_koleksi_digital' => $perpustakaan->jumlah_koleksi_digital,
                'luas_gedung' => $perpustakaan->luas_gedung ?? '',
                'jumlah_pengunjung_bulanan' => $perpustakaan->jumlah_pengunjung_bulanan,
                'status_akreditasi' => $perpustakaan->status_akreditasi?->value,
                'jam_operasional' => $perpustakaan->jam_operasional ?? '',
                'status' => $perpustakaan->status?->value,
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi,
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('mitra.perpustakaan.dokumen', $perpustakaan)
                    : null,
            ],
            'provinsis' => $this->wilayahCache->getProvinsis(),
            'kabupatens' => $this->wilayahCache->getKabupatens(),
            'jenisOptions' => $this->jenisOptions(),
            'akreditasiOptions' => $this->akreditasiOptions(),
        ]);
    }

    public function update(UpdatePerpustakaanRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        $targetStatus = StatusVerifikasi::from($request->validated('submit_action'));
        $payload = $request->safe()->except(['dokumen_sk', 'submit_action']);

        DB::transaction(function () use ($request, $perpustakaan, $payload, $targetStatus): void {
            $previousStatus = $perpustakaan->status;

            if ($request->hasFile('dokumen_sk')) {
                if ($perpustakaan->dokumen_sk_path && Storage::disk('local')->exists($perpustakaan->dokumen_sk_path)) {
                    Storage::disk('local')->delete($perpustakaan->dokumen_sk_path);
                }

                $payload['dokumen_sk_path'] = $request->file('dokumen_sk')->store('dokumen_sk', 'local');
            }

            $payload['status'] = $targetStatus;

            if ($targetStatus === StatusVerifikasi::Pending) {
                $payload['catatan_verifikasi'] = null;
            }

            $perpustakaan->update($payload);

            if ($targetStatus === StatusVerifikasi::Pending) {
                VerifikasiLog::create([
                    'perpustakaan_id' => $perpustakaan->id,
                    'verifikator_id' => $request->user()->id,
                    'status_sebelumnya' => $previousStatus,
                    'status_sesudahnya' => StatusVerifikasi::Pending,
                    'catatan' => $previousStatus === StatusVerifikasi::Revision
                        ? 'Pengajuan ulang setelah perbaikan oleh Mitra.'
                        : 'Pengajuan verifikasi oleh Mitra.',
                ]);
            }
        });

        $message = $targetStatus === StatusVerifikasi::Pending
            ? 'Perubahan data berhasil disimpan dan diajukan untuk verifikasi.'
            : 'Perubahan draft perpustakaan berhasil disimpan.';

        return redirect()->route('mitra.perpustakaan.show', $perpustakaan)
            ->with('success', $message);
    }

    public function destroy(Perpustakaan $perpustakaan): RedirectResponse
    {
        Gate::authorize('delete', $perpustakaan);

        $perpustakaan->delete();

        return redirect()->route('mitra.perpustakaan.index')
            ->with('success', 'Draft perpustakaan berhasil dihapus.');
    }

    public function dokumen(Perpustakaan $perpustakaan): StreamedResponse
    {
        Gate::authorize('view', $perpustakaan);

        if (! $perpustakaan->dokumen_sk_path || ! Storage::disk('local')->exists($perpustakaan->dokumen_sk_path)) {
            abort(404, 'Dokumen SK tidak ditemukan.');
        }

        return Storage::disk('local')->response($perpustakaan->dokumen_sk_path);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function jenisOptions(): array
    {
        return array_map(
            fn (JenisPerpustakaan $case): array => ['value' => $case->value, 'label' => $case->label()],
            JenisPerpustakaan::cases(),
        );
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function akreditasiOptions(): array
    {
        return array_map(
            fn (StatusAkreditasi $case): array => ['value' => $case->value, 'label' => $case->label()],
            StatusAkreditasi::cases(),
        );
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_map(
            fn (StatusVerifikasi $case): array => ['value' => $case->value, 'label' => $case->label()],
            StatusVerifikasi::cases(),
        );
    }
}
