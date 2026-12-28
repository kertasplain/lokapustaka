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
        if ($user->isSuperadmin()) {
            return true;
        }

        if ($user->isAdminKabupaten()) {
            return $user->kabupaten_id !== null && $perpustakaan->kabupaten_id === $user->kabupaten_id;
        }

        return $perpustakaan->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isMitra() || $user->isSuperadmin();
    }

    public function update(User $user, Perpustakaan $perpustakaan): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        if ($user->isMitra()) {
            return $perpustakaan->user_id === $user->id
                && in_array($perpustakaan->status, [StatusVerifikasi::Draft, StatusVerifikasi::Revision], true);
        }

        return false;
    }

    public function delete(User $user, Perpustakaan $perpustakaan): bool
    {
        if ($user->isSuperadmin()) {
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
        if ($user->isSuperadmin()) {
            return true;
        }

        if ($user->isAdminKabupaten()) {
            return $user->kabupaten_id !== null && $perpustakaan->kabupaten_id === $user->kabupaten_id;
        }

        return false;
    }
}
