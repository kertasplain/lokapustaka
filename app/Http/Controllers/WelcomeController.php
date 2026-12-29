<?php

namespace App\Http\Controllers;

use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\Provinsi;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        $publicStats = [
            'total_perpustakaan' => 0,
            'terverifikasi' => 0,
            'provinsi' => 0,
            'kabupaten' => 0,
        ];

        try {
            if (Schema::hasTable('perpustakaans')) {
                $publicStats = Cache::remember('stats:public', now()->addMinutes(10), fn (): array => [
                    'total_perpustakaan' => Perpustakaan::query()->count(),
                    'terverifikasi' => Perpustakaan::query()->withStatus(StatusVerifikasi::Verified)->count(),
                    'provinsi' => Provinsi::query()->count(),
                    'kabupaten' => Kabupaten::query()->count(),
                ]);
            }
        } catch (Throwable) {
            // Fallback stats when database is unavailable or not yet migrated.
        }

        return Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
            'publicStats' => $publicStats,
        ]);
    }
}
