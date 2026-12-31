<?php

namespace App\Services;

use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use App\Notifications\StatusVerifikasiPerpustakaanNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class VerifikasiPerpustakaanService
{
    public function verify(
        Perpustakaan $perpustakaan,
        User $verifikator,
        StatusVerifikasi $targetStatus,
        ?string $catatan = null,
    ): Perpustakaan {
        $updated = DB::transaction(function () use ($perpustakaan, $verifikator, $targetStatus, $catatan): Perpustakaan {
            $previousStatus = $perpustakaan->status;

            $attributes = [
                'status' => $targetStatus,
                'catatan_verifikasi' => $catatan,
            ];

            if ($targetStatus === StatusVerifikasi::Verified) {
                $attributes['verified_at'] = now();
                $attributes['verified_by'] = $verifikator->id;
            } else {
                $attributes['verified_at'] = null;
                $attributes['verified_by'] = null;
            }

            $perpustakaan->update($attributes);

            VerifikasiLog::create([
                'perpustakaan_id' => $perpustakaan->id,
                'verifikator_id' => $verifikator->id,
                'status_sebelumnya' => $previousStatus,
                'status_sesudahnya' => $targetStatus,
                'catatan' => $catatan,
            ]);

            return $perpustakaan;
        });

        Cache::forget('stats:bidang');
        Cache::forget('stats:global');
        Cache::forget('stats:public');
        Cache::forget(PublicPortalService::MAP_POINTS_CACHE_KEY);

        $updated->loadMissing('user');

        if ($updated->user) {
            $updated->user->notify(
                new StatusVerifikasiPerpustakaanNotification($updated, $targetStatus, $catatan),
            );
        }

        return $updated->fresh();
    }
}
