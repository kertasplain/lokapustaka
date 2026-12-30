<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveClaimRequest;
use App\Http\Requests\RejectClaimRequest;
use App\Models\PerpustakaanClaimRequest;
use App\Services\PerpustakaanClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KlaimPerpustakaanController extends Controller
{
    public function __construct(private readonly PerpustakaanClaimService $claimService) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', PerpustakaanClaimRequest::STATUS_PENDING);

        $query = PerpustakaanClaimRequest::query()
            ->with([
                'user:id,name,email',
                'perpustakaan:id,npp,nama,kecamatan,desa,alamat,user_id',
                'perpustakaan.user:id,name,email',
                'reviewer:id,name',
            ])
            ->latest();

        if (in_array($status, [
            PerpustakaanClaimRequest::STATUS_PENDING,
            PerpustakaanClaimRequest::STATUS_APPROVED,
            PerpustakaanClaimRequest::STATUS_REJECTED,
        ], true)) {
            $query->where('status', $status);
        }

        $claims = $query
            ->paginate(12)
            ->withQueryString()
            ->through(fn (PerpustakaanClaimRequest $claim): array => [
                'id' => $claim->id,
                'status' => $claim->status,
                'status_label' => $claim->statusLabel(),
                'catatan_pemohon' => $claim->catatan_pemohon,
                'catatan_reviewer' => $claim->catatan_reviewer,
                'created_at' => $claim->created_at?->format('d M Y H:i'),
                'reviewed_at' => $claim->reviewed_at?->format('d M Y H:i'),
                'reviewer_nama' => $claim->reviewer?->name,
                'user' => [
                    'id' => $claim->user?->id,
                    'name' => $claim->user?->name ?? '-',
                    'email' => $claim->user?->email ?? '-',
                ],
                'perpustakaan' => [
                    'id' => $claim->perpustakaan?->id,
                    'npp' => $claim->perpustakaan?->npp ?? '-',
                    'nama' => $claim->perpustakaan?->nama ?? '(TERHAPUS)',
                    'kecamatan' => $claim->perpustakaan?->kecamatan,
                    'desa' => $claim->perpustakaan?->desa,
                    'pemilik_saat_ini' => $claim->perpustakaan?->user?->email ?? '-',
                ],
            ]);

        return Inertia::render('KlaimPerpustakaan/Index', [
            'claims' => $claims,
            'statusFilter' => $status,
            'routePrefix' => 'superadmin.klaim',
            'panelTitle' => 'Persetujuan Hubungkan Akun Mitra (Superadmin)',
            'pendingCount' => PerpustakaanClaimRequest::query()->pending()->count(),
        ]);
    }

    public function approve(ApproveClaimRequest $request, PerpustakaanClaimRequest $claim): RedirectResponse
    {
        if ($claim->status !== PerpustakaanClaimRequest::STATUS_PENDING) {
            return redirect()->route('superadmin.klaim.index')
                ->with('error', 'Permohonan ini sudah diproses sebelumnya.');
        }

        if (! $claim->perpustakaan) {
            return redirect()->route('superadmin.klaim.index')
                ->with('error', 'Data perpustakaan tidak ditemukan.');
        }

        $this->claimService->approve($claim, $request->user(), $request->validated('catatan_reviewer'));

        return redirect()->route('superadmin.klaim.index')
            ->with('success', "Akun {$claim->user?->email} berhasil dihubungkan ke {$claim->perpustakaan->nama}.");
    }

    public function reject(RejectClaimRequest $request, PerpustakaanClaimRequest $claim): RedirectResponse
    {
        if ($claim->status !== PerpustakaanClaimRequest::STATUS_PENDING) {
            return redirect()->route('superadmin.klaim.index')
                ->with('error', 'Permohonan ini sudah diproses sebelumnya.');
        }

        $this->claimService->reject($claim, $request->user(), (string) $request->validated('catatan_reviewer'));

        return redirect()->route('superadmin.klaim.index')
            ->with('success', 'Permohonan penghubungan akun telah ditolak.');
    }
}
