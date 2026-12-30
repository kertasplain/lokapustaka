<?php

namespace App\Http\Controllers;

use App\Services\PublicPortalService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class StatistikController extends Controller
{
    public function __construct(private readonly PublicPortalService $portal) {}

    public function __invoke(): Response
    {
        return Inertia::render('Statistik', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'publicStats' => $this->portal->getPublicStats(),
            'jenisOptions' => $this->portal->getJenisOptions(),
            'kecamatans' => $this->portal->getKecamatans(),
        ]);
    }
}
