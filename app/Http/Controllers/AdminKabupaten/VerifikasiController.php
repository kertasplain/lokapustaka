<?php

namespace App\Http\Controllers\AdminKabupaten;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminKabupaten\VerifikasiPerpustakaanRequest;
use App\Models\Perpustakaan;
use App\Models\VerifikasiLog;
use App\Services\VerifikasiPerpustakaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerifikasiController extends Controller
{
    public function __construct(private readonly VerifikasiPerpustakaanService $verifikasiService) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing('kabupaten.provinsi');

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', StatusVerifikasi::Pending->value);
        $jenis = (string) $request->query('jenis', '');

        if ($status === '') {
            $status = StatusVerifikasi::Pending->value;
        }

        $query = Perpustakaan::query()
            ->forUser($user)
            ->where('status', '!=', StatusVerifikasi::Draft->value)
            ->with(['user:id,name,email', 'provinsi:id,nama', 'kabupaten:id,nama'])
            ->latest('updated_at');

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('npp', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        if ($status !== 'semua' && in_array($status, StatusVerifikasi::values(), true) && $status !== StatusVerifikasi::Draft->value) {
            $query->withStatus($status);
        }

        if ($jenis !== '' && in_array($jenis, JenisPerpustakaan::values(), true)) {
            $query->where('jenis_perpustakaan', $jenis);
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
                'pengelola_nama' => $item->user?->name,
                'pengelola_email' => $item->user?->email,
                'status' => $item->status?->value,
                'status_label' => $item->status?->label(),
                'updated_at' => $item->updated_at?->format('d M Y H:i'),
            ]);

        $kabupaten = $user->kabupaten;

        return Inertia::render('AdminKabupaten/Verifikasi/Index', [
            'perpustakaans' => $perpustakaans,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'jenis' => $jenis,
            ],
            'statusOptions' => $this->statusOptions(),
            'jenisOptions' => $this->jenisOptions(),
            'wilayah' => $kabupaten ? "{$kabupaten->nama}, {$kabupaten->provinsi?->nama}" : null,
        ]);
    }

    public function show(Request $request, Perpustakaan $perpustakaan): Response
    {
        Gate::authorize('view', $perpustakaan);

        $perpustakaan->load([
            'user:id,name,email',
            'provinsi:id,nama',
            'kabupaten:id,nama',
            'verifikator:id,name',
            'verifikasiLogs.verifikator:id,name',
        ]);

        $user = $request->user();

        return Inertia::render('AdminKabupaten/Verifikasi/Show', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
                'npp' => $perpustakaan->npp,
                'nama' => $perpustakaan->nama,
                'jenis_label' => $perpustakaan->jenis_perpustakaan?->label(),
                'status_kelembagaan' => $perpustakaan->status_kelembagaan,
                'pengelola_nama' => $perpustakaan->user?->name,
                'pengelola_email' => $perpustakaan->user?->email,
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
                'akreditasi_label' => $perpustakaan->status_akreditasi?->label(),
                'jam_operasional' => $perpustakaan->jam_operasional,
                'status' => $perpustakaan->status?->value,
                'status_label' => $perpustakaan->status?->label(),
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi,
                'verified_at' => $perpustakaan->verified_at?->format('d M Y H:i'),
                'verifikator_nama' => $perpustakaan->verifikator?->name,
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('admin.verifikasi.dokumen', $perpustakaan)
                    : null,
                'can_verify' => Gate::forUser($user)->allows('verify', $perpustakaan)
                    && $perpustakaan->status !== StatusVerifikasi::Draft,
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

    public function decide(VerifikasiPerpustakaanRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        if ($perpustakaan->status === StatusVerifikasi::Draft) {
            return redirect()->route('admin.verifikasi.show', $perpustakaan)
                ->with('error', 'Data perpustakaan yang masih berstatus Draft belum dapat diverifikasi.');
        }

        $targetStatus = StatusVerifikasi::from($request->validated('keputusan'));

        $this->verifikasiService->verify(
            $perpustakaan,
            $request->user(),
            $targetStatus,
            $request->validated('catatan'),
        );

        $message = $targetStatus === StatusVerifikasi::Verified
            ? 'Data perpustakaan berhasil disetujui dan berstatus Terverifikasi.'
            : 'Data perpustakaan dikembalikan kepada Mitra untuk revisi.';

        return redirect()->route('admin.verifikasi.show', $perpustakaan)
            ->with('success', $message);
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
    private function statusOptions(): array
    {
        return array_values(array_map(
            fn (StatusVerifikasi $case): array => ['value' => $case->value, 'label' => $case->label()],
            array_filter(
                StatusVerifikasi::cases(),
                fn (StatusVerifikasi $case): bool => $case !== StatusVerifikasi::Draft,
            ),
        ));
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
}
