<?php

namespace App\Http\Controllers;

use App\Services\PublicPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class DataNppController extends Controller
{
    public function __construct(private readonly PublicPortalService $portal) {}

    public function __invoke(Request $request): Response
    {
        $filters = $this->portal->extractFilters($request);

        return Inertia::render('DataNpp', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'publicStats' => $this->portal->getPublicStats(),
            'directory' => $this->portal->getDirectory($filters, 15),
            'kecamatans' => $this->portal->getKecamatans(),
            'desasByKecamatan' => $this->portal->getDesasGroupedByKecamatan(),
            'jenisOptions' => $this->portal->getJenisOptions(),
            'akreditasiOptions' => $this->portal->getAkreditasiOptions(),
            'filters' => $filters,
        ]);
    }
}
