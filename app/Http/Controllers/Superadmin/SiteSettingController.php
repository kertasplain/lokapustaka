<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\UpdateSiteSettingsRequest;
use App\Services\SiteSettingCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingController extends Controller
{
    public function __construct(private readonly SiteSettingCacheService $siteSettings) {}

    public function edit(): Response
    {
        return Inertia::render('Superadmin/Settings/Index', [
            'settings' => $this->siteSettings->all(),
            'defaults' => SiteSettingCacheService::DEFAULTS,
        ]);
    }

    public function update(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $current = $this->siteSettings->all();
        $payload = $request->safe()->except([
            'logo',
            'favicon',
            'remove_logo',
            'remove_favicon',
            'favicon_follow_logo',
        ]);

        $oldLogoPath = (string) ($current['site_logo_path'] ?? '');
        if ($request->boolean('remove_logo')) {
            $this->deleteBrandingFileIfSafe($oldLogoPath);
            $payload['site_logo_path'] = '';
        } elseif ($request->hasFile('logo')) {
            $this->deleteBrandingFileIfSafe($oldLogoPath);
            $payload['site_logo_path'] = $request->file('logo')->store('branding', 'public');
        }

        $oldFaviconPath = (string) ($current['site_favicon_path'] ?? '');
        if ($request->boolean('remove_favicon') || $request->boolean('favicon_follow_logo')) {
            $this->deleteBrandingFileIfSafe($oldFaviconPath);
            $payload['site_favicon_path'] = '';
        } elseif ($request->hasFile('favicon')) {
            $this->deleteBrandingFileIfSafe($oldFaviconPath);
            $payload['site_favicon_path'] = $request->file('favicon')->store('branding', 'public');
        }

        $this->siteSettings->updateMany($payload);

        return redirect()->route('superadmin.settings.edit')
            ->with('success', 'Pengaturan website berhasil diperbarui.');
    }

    private function deleteBrandingFileIfSafe(string $path): void
    {
        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');
        if (
            $normalized === ''
            || str_contains($normalized, '..')
            || ! str_starts_with($normalized, 'branding/')
        ) {
            return;
        }

        if (Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
    }
}
