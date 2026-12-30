<?php

namespace App\Http\Controllers;

use App\Services\PublicPortalService;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function __construct(private readonly PublicPortalService $portal) {}

    public function __invoke(Request $request): Response
    {
        $filters = $this->portal->extractFilters($request);

        return Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
            'publicStats' => $this->portal->getPublicStats(),
            'directory' => $this->portal->getDirectory($filters, 8),
            'kecamatans' => $this->portal->getKecamatans(),
            'jenisOptions' => $this->portal->getJenisOptions(),
            'filters' => $filters,
        ]);
    }
}
