<?php

namespace App\Services;

use App\Models\PerpustakaanClaimRequest;
use App\Models\User;
use App\Support\Uppercase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PerpustakaanClaimService
{
    public function approve(PerpustakaanClaimRequest $claim, User $reviewer, ?string $catatan = null): void
    {
        DB::transaction(function () use ($claim, $reviewer, $catatan): void {
            $claim->update([
                'status' => PerpustakaanClaimRequest::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'catatan_reviewer' => Uppercase::nullableText($catatan),
            ]);

            $claim->perpustakaan()->update([
                'user_id' => $claim->user_id,
            ]);

            PerpustakaanClaimRequest::query()
                ->where('perpustakaan_id', $claim->perpustakaan_id)
                ->where('id', '!=', $claim->id)
                ->where('status', PerpustakaanClaimRequest::STATUS_PENDING)
                ->update([
                    'status' => PerpustakaanClaimRequest::STATUS_REJECTED,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                    'catatan_reviewer' => 'SUDAH DIHUBUNGKAN KE AKUN PENGELOLA LAIN.',
                ]);
        });

        Cache::forget('stats:global');
        Cache::forget('stats:bidang');
        Cache::forget('stats:public');
    }

    public function reject(PerpustakaanClaimRequest $claim, User $reviewer, string $catatan): void
    {
        $claim->update([
            'status' => PerpustakaanClaimRequest::STATUS_REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'catatan_reviewer' => Uppercase::text($catatan),
        ]);
    }
}
