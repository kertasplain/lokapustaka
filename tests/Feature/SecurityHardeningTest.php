<?php

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\InlisliteInvalidWhatsappMember;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Services\InlisliteReminderService;
use App\Support\CsvSanitizer;
use App\Support\SvgSanitizer;
use App\Support\UrlSafetyValidator;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('security headers are applied to web and api responses', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $webResponse = $this->get(route('welcome'));
    $webResponse->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $apiResponse = $this->actingAs($superadmin, 'sanctum')->getJson('/api/user');
    $apiResponse->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
});

test('svg sanitizer blocks malicious payloads and allows clean svg files', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    Storage::fake('public');

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    expect(SvgSanitizer::isSafe('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'))->toBeFalse();
    expect(SvgSanitizer::isSafe('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'))->toBeFalse();
    expect(SvgSanitizer::isSafe('<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg>&xxe;</svg>'))->toBeFalse();
    expect(SvgSanitizer::isSafe('<svg xmlns="http://www.w3.org/2000/svg"><a href="javascript:alert(1)"><text>x</text></a></svg>'))->toBeFalse();
    expect(SvgSanitizer::isSafe('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4"/></svg>'))->toBeTrue();

    $basePayload = [
        'site_name' => 'Lokapustaka',
        'instansi_nama' => 'Dinas Perpustakaan dan Kearsipan Kabupaten Magelang',
        'hero_badge' => 'Portal Resmi',
        'hero_title' => 'LAYANAN PERPUSTAKAAN',
        'hero_description' => 'Deskripsi singkat portal resmi.',
    ];

    $maliciousScript = UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    );

    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.settings.update'), [...$basePayload, 'logo' => $maliciousScript])
        ->assertSessionHasErrors('logo');

    $maliciousOnload = UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><circle cx="5" cy="5" r="4"/></svg>',
    );

    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.settings.update'), [...$basePayload, 'logo' => $maliciousOnload])
        ->assertSessionHasErrors('logo');

    $cleanSvg = UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4"/></svg>',
    );

    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.settings.update'), [...$basePayload, 'logo' => $cleanSvg])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('superadmin.settings.edit'));
});

test('csv sanitizer neutralizes formula injection in exports and sets nosniff headers', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    expect(CsvSanitizer::cell('=CMD|\' /C calc\'!A0'))->toBe("'=CMD|' /C calc'!A0");
    expect(CsvSanitizer::cell('+1+1'))->toBe("'+1+1");
    expect(CsvSanitizer::cell('-2+3'))->toBe("'-2+3");
    expect(CsvSanitizer::cell('@SUM(A1:A2)'))->toBe("'@SUM(A1:A2)");
    expect(CsvSanitizer::cell('-'))->toBe('-');
    expect(CsvSanitizer::cell(null))->toBe('');
    expect(CsvSanitizer::cell('Normal Text'))->toBe('Normal Text');

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    InlisliteInvalidWhatsappMember::create([
        'member_no' => '=1+1',
        'member_name' => '@EVIL',
        'phone' => '+628123456789',
        'failure_type' => InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
        'reason' => '-FORMULA',
        'failure_count' => 1,
        'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
        'last_failed_at' => now(),
    ]);

    $invalidCsv = $this->actingAs($superadmin, 'sanctum')
        ->get(route('invalid-whatsapp.export'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $invalidBody = $invalidCsv->streamedContent();
    expect($invalidBody)->toContain("'=1+1");
    expect($invalidBody)->toContain("'@EVIL");
    expect($invalidBody)->toContain("'+628123456789");
    expect($invalidBody)->toContain("'-FORMULA");

    $kabupaten = Kabupaten::firstOrFail();
    Perpustakaan::factory()->create([
        'user_id' => $superadmin->id,
        'provinsi_id' => $kabupaten->provinsi_id,
        'kabupaten_id' => $kabupaten->id,
        'npp' => '3308011A99999999',
        'nama' => '=HYPERLINK("https://evil.test","Klik")',
        'status' => StatusVerifikasi::Verified->value,
        'status_akreditasi' => StatusAkreditasi::Belum->value,
        'kecamatan' => 'MUNTILAN',
        'desa' => 'MUNTILAN',
    ]);

    $perpusCsv = $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.perpustakaan.export'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($perpusCsv->streamedContent())->toContain("'=HYPERLINK(");
});

test('url safety validator and perpusnas endpoint block ssrf targets', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    expect(UrlSafetyValidator::isSafePublicHttpUrl('http://127.0.0.1/test'))->toBeFalse();
    expect(UrlSafetyValidator::isSafePublicHttpUrl('http://169.254.169.254/latest/meta-data/'))->toBeFalse();
    expect(UrlSafetyValidator::isSafePublicHttpUrl('http://localhost:6379/'))->toBeFalse();
    expect(UrlSafetyValidator::isSafePublicHttpUrl('http://10.0.0.5/api'))->toBeFalse();
    expect(UrlSafetyValidator::isSafePublicHttpUrl('http://192.168.1.1/api'))->toBeFalse();
    expect(UrlSafetyValidator::isSafePublicHttpUrl('file:///etc/passwd'))->toBeFalse();
    expect(UrlSafetyValidator::isSafePublicHttpUrl('https://data.perpusnas.go.id/api/npp'))->toBeTrue();

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    foreach ([
        'http://127.0.0.1/test',
        'http://169.254.169.254/latest/meta-data/',
        'http://localhost:6379/',
        'file:///etc/passwd',
    ] as $blockedUrl) {
        $this->actingAs($superadmin, 'sanctum')
            ->post(route('superadmin.perpusnas-sync.endpoint'), [
                'endpoint_url' => $blockedUrl,
                'default_status' => 'verified',
                'only_magelang' => true,
            ])
            ->assertSessionHasErrors('endpoint_url');
    }
});

test('private dokumen sk responses include nosniff and no-store headers and block path traversal', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    Storage::fake('local');

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $kabupaten = Kabupaten::firstOrFail();

    Storage::disk('local')->put('dokumen_sk/sk-test.pdf', '%PDF-1.4 test');

    $valid = Perpustakaan::factory()->create([
        'user_id' => $superadmin->id,
        'provinsi_id' => $kabupaten->provinsi_id,
        'kabupaten_id' => $kabupaten->id,
        'npp' => '3308011A88888888',
        'nama' => 'PERPUS DOKUMEN AMAN',
        'status' => StatusVerifikasi::Verified->value,
        'status_akreditasi' => StatusAkreditasi::Belum->value,
        'kecamatan' => 'MUNTILAN',
        'desa' => 'MUNTILAN',
        'dokumen_sk_path' => 'dokumen_sk/sk-test.pdf',
    ]);

    $response = $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.perpustakaan.dokumen', $valid));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');

    $traversal = Perpustakaan::factory()->create([
        'user_id' => $superadmin->id,
        'provinsi_id' => $kabupaten->provinsi_id,
        'kabupaten_id' => $kabupaten->id,
        'npp' => '3308011A77777777',
        'nama' => 'PERPUS TRAVERSAL',
        'status' => StatusVerifikasi::Verified->value,
        'status_akreditasi' => StatusAkreditasi::Belum->value,
        'kecamatan' => 'MUNTILAN',
        'desa' => 'MUNTILAN',
        'dokumen_sk_path' => 'dokumen_sk/../.env',
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.perpustakaan.dokumen', $traversal))
        ->assertNotFound();
});

test('inlislite mysql command builder sanitizes binary name and clamps port', function () {
    $service = app(InlisliteReminderService::class);

    $cmd = $service->buildMysqlCommand([
        'mysql_binary' => 'mysql; rm -rf /',
        'db_host' => '127.0.0.1',
        'db_port' => 99999,
        'db_username' => 'ro_user',
        'db_password' => 'secret',
        'db_database' => 'inlislitev33',
    ], 'SELECT 1');

    expect($cmd)->toMatch('/^MYSQL_PWD=[\'"]secret[\'"] mysql --batch/');
    expect($cmd)->not->toContain('rm -rf');
    expect($cmd)->toMatch('/-P [\'"]65535[\'"]/');

    $cmdZeroPort = $service->buildMysqlCommand([
        'mysql_binary' => '--evil-flag',
        'db_host' => '127.0.0.1',
        'db_port' => 0,
        'db_username' => 'ro_user',
        'db_password' => '',
        'db_database' => 'inlislitev33',
    ], 'SELECT 1');

    expect($cmdZeroPort)->toStartWith('mysql --batch');
    expect($cmdZeroPort)->toMatch('/-P [\'"]1[\'"]/');
});
