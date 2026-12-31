<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateDocumentResponse
{
    public static function serve(?string $path, string $notFoundMessage = 'Dokumen SK tidak ditemukan.'): StreamedResponse
    {
        if ($path === null || $path === '' || str_contains($path, "\0")) {
            abort(404, $notFoundMessage);
        }

        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');

        if (
            $normalized === ''
            || str_contains($normalized, '..')
            || ! str_starts_with($normalized, 'dokumen_sk/')
            || ! Storage::disk('local')->exists($normalized)
        ) {
            abort(404, $notFoundMessage);
        }

        return Storage::disk('local')->response($normalized, basename($normalized), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
