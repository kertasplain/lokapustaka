<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperadmin()) {
            return redirect()->route('superadmin.dashboard');
        }

        if ($user->isPustakawan()) {
            return redirect()->route('pustakawan.dashboard');
        }

        if ($user->isAdminBidangPerpustakaan()) {
            return redirect()->route('bidang.dashboard');
        }

        if ($user->can('dashboard.view-bidang')
            || $user->can('perpustakaan.verify')
            || $user->can('perpustakaan.badge')) {
            return redirect()->route('bidang.dashboard');
        }

        if ($user->can('event.manage')) {
            return redirect()->route('pustakawan.dashboard');
        }

        return redirect()->route('mitra.dashboard');
    }
}
