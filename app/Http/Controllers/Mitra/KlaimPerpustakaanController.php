<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mitra\StorePerpustakaanClaimRequest;
use App\Models\PerpustakaanClaimRequest;
use App\Services\GowaNotificationService;
use Illuminate\Http\RedirectResponse;

class KlaimPerpustakaanController extends Controller
{
    public function store(StorePerpustakaanClaimRequest $request): RedirectResponse
    {
        $claim = PerpustakaanClaimRequest::create([
            'user_id' => $request->user()->id,
            'perpustakaan_id' => (int) $request->validated('perpustakaan_id'),
            'status' => PerpustakaanClaimRequest::STATUS_PENDING,
            'catatan_pemohon' => $request->validated('catatan_pemohon'),
        ]);

        app(GowaNotificationService::class)->notifyAdminBidangNewClaim($claim);

        return redirect()->route('mitra.dashboard')
            ->with('success', 'Permohonan hubungkan akun berhasil dikirim. Menunggu persetujuan Admin Bidang Perpustakaan atau Superadmin.');
    }
}
