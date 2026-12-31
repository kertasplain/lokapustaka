<?php

namespace App\Http\Controllers;

use App\Services\PublicPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class StatistikController extends Controller
{
    public function __construct(private readonly PublicPortalService $portal) {}

    public function index(): Response
    {
        return Inertia::render('Statistik', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'publicStats' => $this->portal->getPublicStats(),
            'libraryPoints' => $this->portal->getMapLibraryPoints(),
            'jenisOptions' => $this->portal->getJenisOptions(),
            'kecamatans' => $this->portal->getKecamatans(),
        ]);
    }

    public function kecamatanLibraries(Request $request): JsonResponse
    {
        $kecamatan = (string) $request->query('kecamatan', '');

        return response()->json($this->portal->getLibrariesByKecamatan($kecamatan));
    }
}
