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
            if ($oldLogoPath !== '' && Storage::disk('public')->exists($oldLogoPath)) {
                Storage::disk('public')->delete($oldLogoPath);
            }
            $payload['site_logo_path'] = '';
        } elseif ($request->hasFile('logo')) {
            if ($oldLogoPath !== '' && Storage::disk('public')->exists($oldLogoPath)) {
                Storage::disk('public')->delete($oldLogoPath);
            }
            $payload['site_logo_path'] = $request->file('logo')->store('branding', 'public');
        }

        $oldFaviconPath = (string) ($current['site_favicon_path'] ?? '');
        if ($request->boolean('remove_favicon') || $request->boolean('favicon_follow_logo')) {
            if ($oldFaviconPath !== '' && Storage::disk('public')->exists($oldFaviconPath)) {
                Storage::disk('public')->delete($oldFaviconPath);
            }
            $payload['site_favicon_path'] = '';
        } elseif ($request->hasFile('favicon')) {
            if ($oldFaviconPath !== '' && Storage::disk('public')->exists($oldFaviconPath)) {
                Storage::disk('public')->delete($oldFaviconPath);
            }
            $payload['site_favicon_path'] = $request->file('favicon')->store('branding', 'public');
        }

        $this->siteSettings->updateMany($payload);

        return redirect()->route('superadmin.settings.edit')
            ->with('success', 'Pengaturan website berhasil diperbarui.');
    }
}
