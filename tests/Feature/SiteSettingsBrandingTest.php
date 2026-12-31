<?php

use App\Models\User;
use App\Services\SiteSettingCacheService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function baseSiteSettingsPayload(array $overrides = []): array
{
    return array_merge([
        'site_name' => 'SITEMO NPP',
        'instansi_nama' => 'DISPUSPA KABUPATEN MAGELANG',
        'hero_badge' => 'DISPUSPA KABUPATEN MAGELANG',
        'hero_title' => 'DATABASE & VERIFIKASI DIREKTORI PERPUSTAKAAN',
        'hero_description' => 'Platform pendataan perpustakaan Kabupaten Magelang.',
        'pengumuman_mitra' => 'Mohon perbarui rekap bulanan.',
        'kontak_alamat' => 'Kota Mungkid',
        'kontak_email' => 'dispuspa@magelangkab.go.id',
        'kontak_telepon' => '(0293) 788240',
    ], $overrides);
}

test('superadmin can upload logo with favicon auto-follow custom favicon and reset to default', function () {
    Storage::fake('public');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    // 1. Upload logo only -> favicon URL automatically mirrors logo URL
    $logoFile = UploadedFile::fake()->image('logo-dispuspa.png', 256, 256);

    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.settings.update'), baseSiteSettingsPayload([
            'logo' => $logoFile,
            'favicon_follow_logo' => true,
        ]))
        ->assertRedirect(route('superadmin.settings.edit'));

    $settings = app(SiteSettingCacheService::class)->all();
    $logoPath = $settings['site_logo_path'];

    expect($logoPath)->toStartWith('branding/');
    Storage::disk('public')->assertExists($logoPath);
    expect($settings['site_logo_url'])->toBe('/storage/'.$logoPath);
    expect($settings['site_favicon_path'])->toBe('');
    expect($settings['site_favicon_url'])->toBe('/storage/'.$logoPath);

    // 2. Upload separate favicon
    $faviconFile = UploadedFile::fake()->image('favicon-khusus.png', 64, 64);

    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.settings.update'), baseSiteSettingsPayload([
            'favicon' => $faviconFile,
            'favicon_follow_logo' => false,
        ]))
        ->assertRedirect(route('superadmin.settings.edit'));

    $settings = app(SiteSettingCacheService::class)->all();
    $faviconPath = $settings['site_favicon_path'];

    expect($faviconPath)->toStartWith('branding/');
    Storage::disk('public')->assertExists($faviconPath);
    expect($settings['site_favicon_url'])->toBe('/storage/'.$faviconPath);
    expect($settings['site_logo_url'])->toBe('/storage/'.$logoPath);

    // 3. Normalize uppercase command must preserve branding file paths verbatim
    $this->artisan('sitemo:normalize-uppercase')->assertSuccessful();
    expect(DB::table('site_settings')->where('key', 'site_logo_path')->value('value'))->toBe($logoPath);
    expect(DB::table('site_settings')->where('key', 'site_favicon_path')->value('value'))->toBe($faviconPath);

    // 4. Enable favicon_follow_logo -> deletes custom favicon and mirrors logo again
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.settings.update'), baseSiteSettingsPayload([
            'favicon_follow_logo' => true,
        ]))
        ->assertRedirect(route('superadmin.settings.edit'));

    Storage::disk('public')->assertMissing($faviconPath);
    $settings = app(SiteSettingCacheService::class)->all();
    expect($settings['site_favicon_path'])->toBe('');
    expect($settings['site_favicon_url'])->toBe('/storage/'.$logoPath);

    // 5. Remove logo -> deletes logo file and resets both URLs
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.settings.update'), baseSiteSettingsPayload([
            'remove_logo' => true,
        ]))
        ->assertRedirect(route('superadmin.settings.edit'));

    Storage::disk('public')->assertMissing($logoPath);
    $settings = app(SiteSettingCacheService::class)->all();
    expect($settings['site_logo_url'])->toBe('');
    expect($settings['site_favicon_url'])->toBe('');
});

test('site settings cache returns plain scalar array with serializable classes disabled and rejects non superadmin', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($mitra, 'sanctum')
        ->put(route('superadmin.settings.update'), baseSiteSettingsPayload())
        ->assertForbidden();

    $originalDefault = config('cache.default');
    $originalSerializable = config('cache.serializable_classes');

    try {
        config()->set('cache.default', 'file');
        config()->set('cache.serializable_classes', false);
        Cache::purge('file');
        Cache::store('file')->clear();

        $service = app(SiteSettingCacheService::class);
        $first = $service->all();
        $second = $service->all();

        expect($first)->toBeArray()->toHaveKeys(['site_logo_url', 'site_favicon_url']);
        expect($second)->toBe($first);
    } finally {
        Cache::store('file')->clear();
        config()->set('cache.default', $originalDefault);
        config()->set('cache.serializable_classes', $originalSerializable);
        Cache::purge('file');
    }
});

test('superadmin can edit all public frontend copy preserving natural casing and normalize command skips public keys', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $customCopy = [
        'instansi_nama' => 'Dinas Perpustakaan dan Kearsipan Kabupaten Magelang',
        'hero_badge' => 'DISPUSPA Kabupaten Magelang — Provinsi Jawa Tengah',
        'hero_title' => 'Basis Data Perpustakaan Kabupaten Magelang',
        'hero_description' => 'Platform pendataan mandiri berbasis NPP di Kabupaten Magelang.',
        'pengumuman_mitra' => 'Mohon perbarui rekap kunjungan bulanan tepat waktu.',
        'kontak_alamat' => 'Jalan Dr. Soetomo 8A, Muntilan 56411',
        'public_topbar_text' => 'Portal Resmi Literasi Kabupaten Magelang',
        'public_nav_beranda' => 'Halaman Utama',
        'public_search_title' => 'Cari Perpustakaan Terdekat',
        'public_alur_title' => 'Tahapan Pendaftaran NPP',
        'public_statistik_title' => 'Data Statistik Perpustakaan',
        'public_npp_title' => 'Daftar Direktori Perpustakaan',
        'public_event_title' => 'Agenda Kegiatan Literasi',
        'public_footer_copyright' => 'Hak cipta resmi DISPUSPA.',
    ];

    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.settings.update'), baseSiteSettingsPayload($customCopy))
        ->assertRedirect(route('superadmin.settings.edit'));

    // Ensure normalize-uppercase only uppercases hero_title (H1) and preserves natural casing for other settings
    $this->artisan('sitemo:normalize-uppercase')->assertSuccessful();

    foreach ($customCopy as $key => $value) {
        $expected = $key === 'hero_title' ? mb_strtoupper($value, 'UTF-8') : $value;
        expect(DB::table('site_settings')->where('key', $key)->value('value'))->toBe($expected);
    }

    // Verify all public pages receive the updated siteSettings values
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('siteSettings.instansi_nama', $customCopy['instansi_nama'])
            ->where('siteSettings.kontak_alamat', $customCopy['kontak_alamat'])
            ->where('siteSettings.hero_title', 'BASIS DATA PERPUSTAKAAN KABUPATEN MAGELANG')
            ->where('siteSettings.public_topbar_text', $customCopy['public_topbar_text'])
            ->where('siteSettings.public_nav_beranda', $customCopy['public_nav_beranda'])
            ->where('siteSettings.public_search_title', $customCopy['public_search_title'])
            ->where('siteSettings.public_alur_title', $customCopy['public_alur_title'])
            ->where('siteSettings.public_footer_copyright', $customCopy['public_footer_copyright'])
        );

    $this->get(route('statistik.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('siteSettings.public_statistik_title', $customCopy['public_statistik_title'])
        );

    $this->get(route('data-npp.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('siteSettings.public_npp_title', $customCopy['public_npp_title'])
        );

    $this->get(route('kalender-event.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('siteSettings.public_event_title', $customCopy['public_event_title'])
        );
});
