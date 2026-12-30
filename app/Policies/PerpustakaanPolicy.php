<?php

namespace App\Policies;

use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use App\Models\User;

class PerpustakaanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Perpustakaan $perpustakaan): bool
    {
        if ($user->isSuperadmin() || $user->isAdminBidangPerpustakaan() || $user->can('perpustakaan.view-any')) {
            return true;
        }

        return $perpustakaan->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->canCreatePerpustakaan();
    }

    public function update(User $user, Perpustakaan $perpustakaan): bool
    {
        if ($user->isSuperadmin() || $user->can('perpustakaan.update-any')) {
            return true;
        }

        if ($user->isMitra()) {
            return $perpustakaan->user_id === $user->id
                && in_array($perpustakaan->status, [
                    StatusVerifikasi::Draft,
                    StatusVerifikasi::Revision,
                    StatusVerifikasi::Verified,
                ], true);
        }

        return false;
    }

    public function delete(User $user, Perpustakaan $perpustakaan): bool
    {
        if ($user->isSuperadmin() || $user->can('perpustakaan.delete')) {
            return true;
        }

        if ($user->isMitra()) {
            return $perpustakaan->user_id === $user->id
                && $perpustakaan->status === StatusVerifikasi::Draft;
        }

        return false;
    }

    public function verify(User $user, Perpustakaan $perpustakaan): bool
    {
        return $user->isSuperadmin() || $user->isAdminBidangPerpustakaan() || $user->can('perpustakaan.verify');
    }

    public function manageBadges(User $user, Perpustakaan $perpustakaan): bool
    {
        return $user->isSuperadmin() || $user->isAdminBidangPerpustakaan() || $user->can('perpustakaan.badge');
    }

    public function manageKunjungan(User $user, Perpustakaan $perpustakaan): bool
    {
        return $user->isSuperadmin()
            || $user->can('kunjungan.manage-any')
            || ($user->isMitra() && $perpustakaan->user_id === $user->id);
    }
}
