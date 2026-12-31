<?php

use App\Models\InlisliteInvalidWhatsappMember;
use App\Models\User;
use App\Services\EnvFileService;
use App\Services\GowaSettingService;
use App\Services\InlisliteSettingService;
use App\Services\InlisliteSshClient;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->tempEnvPath = tempnam(sys_get_temp_dir(), 'sitemo_env_');
    file_put_contents($this->tempEnvPath, "APP_NAME=SITEMO\n");
    config()->set('services.inlislite', [
        'ssh_host' => '',
        'ssh_port' => '',
        'ssh_username' => '',
        'ssh_auth_type' => '',
        'ssh_password' => '',
        'ssh_private_key' => '',
        'ssh_passphrase' => '',
        'db_host' => '',
        'db_port' => '',
        'db_database' => '',
        'db_username' => '',
        'db_password' => '',
        'mysql_binary' => '',
    ]);
    $this->app->singleton(EnvFileService::class, fn (): EnvFileService => new EnvFileService($this->tempEnvPath));
});

afterEach(function (): void {
    Carbon::setTestNow();
    if (isset($this->tempEnvPath) && is_file($this->tempEnvPath)) {
        @unlink($this->tempEnvPath);
    }
});

function setupInlisliteAndGowaForInvalidWa(string $adminPhones = '081234567890'): void
{
    app(InlisliteSettingService::class)->update([
        'inlislite_enabled' => true,
        'inlislite_send_time' => '07:30',
        'inlislite_days_before' => 1,
        'inlislite_ssh_host' => '192.168.10.20',
        'inlislite_ssh_port' => 22,
        'inlislite_ssh_username' => 'inlislite',
        'inlislite_ssh_auth_type' => 'password',
        'inlislite_ssh_password' => 'ssh-secret-pass',
        'inlislite_db_host' => '127.0.0.1',
        'inlislite_db_port' => 3306,
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'readonly',
        'inlislite_db_password' => 'db-secret-pass',
        'inlislite_mysql_binary' => 'mysql',
    ]);

    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_admin_bidang_phones' => $adminPhones,
    ]);
}

test('only superadmin and admin bidang can access invalid whatsapp dashboard and actions', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $pustakawan = User::where('email', 'pustakawan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $member = InlisliteInvalidWhatsappMember::create([
        'member_no' => 'MBR900',
        'member_name' => 'Test Pemustaka',
        'phone' => '6285786326451',
        'failure_type' => InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
        'reason' => 'Nomor tidak ada di Whatsapp',
        'failure_count' => 1,
        'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
        'last_failed_at' => now(),
    ]);

    $this->actingAs($superadmin, 'sanctum')->get(route('invalid-whatsapp.index'))->assertOk();
    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')->get(route('invalid-whatsapp.index'))->assertOk();

    $this->flushSession();
    $this->actingAs($pustakawan, 'sanctum')->get(route('invalid-whatsapp.index'))->assertForbidden();
    $this->actingAs($pustakawan, 'sanctum')->post(route('invalid-whatsapp.notify-admin'))->assertForbidden();
    $this->actingAs($pustakawan, 'sanctum')->patch(route('invalid-whatsapp.resolve', $member))->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->get(route('invalid-whatsapp.index'))->assertForbidden();
    $this->actingAs($mitra, 'sanctum')->get(route('invalid-whatsapp.export'))->assertForbidden();
});

test('reminder send records http 400 and invalid format failures, ignores http 500, and auto-resolves on success', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    setupInlisliteAndGowaForInvalidWa();
    Sleep::fake();

    $targetDate = now('Asia/Jakarta')->addDay()->format('Y-m-d');
    $tsv = implode("\n", [
        "101\tMBR001\tBudi Tidak Wa\t085786326451\tLaskar Pelangi\tBC001\t{$targetDate}\t2026-12-24",
        "102\tMBR002\tSiti Tanpa Hp\t\tBumi Manusia\tBC002\t{$targetDate}\t2026-12-24",
        "103\tMBR003\tAndi Error Server\t081311112222\tNegeri 5 Menara\tBC003\t{$targetDate}\t2026-12-24",
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')->twice()->andReturn([
        'ok' => true,
        'exit_code' => 0,
        'stdout' => $tsv,
        'stderr' => '',
        'error' => null,
    ]);
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    $firstPass = true;
    Http::fake([
        'http://gowa.internal:3000/send/message' => function (Request $request) use (&$firstPass) {
            if (! $firstPass) {
                return Http::response(['code' => 'SUCCESS'], 200);
            }

            if ($request['phone'] === '6285786326451') {
                return Http::response(['message' => 'recipient is not on WhatsApp: 6285786326451'], 400);
            }

            return Http::response(['message' => 'internal server error'], 500);
        },
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.send'), ['due_date' => $targetDate])
        ->assertRedirect(route('superadmin.inlislite.edit'));

    // MBR001 (HTTP 400) & MBR002 (kosong) masuk daftar; MBR003 (HTTP 500) diabaikan
    $mbr1 = InlisliteInvalidWhatsappMember::where('member_no', 'MBR001')->firstOrFail();
    expect($mbr1->failure_type)->toBe(InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP);
    expect($mbr1->reason)->toBe('Nomor tidak ada di Whatsapp');
    expect($mbr1->status)->toBe(InlisliteInvalidWhatsappMember::STATUS_PENDING);
    expect($mbr1->failure_count)->toBe(1);

    $mbr2 = InlisliteInvalidWhatsappMember::where('member_no', 'MBR002')->firstOrFail();
    expect($mbr2->failure_type)->toBe(InlisliteInvalidWhatsappMember::TYPE_INVALID_FORMAT);
    expect($mbr2->status)->toBe(InlisliteInvalidWhatsappMember::STATUS_PENDING);

    expect(InlisliteInvalidWhatsappMember::where('member_no', 'MBR003')->exists())->toBeFalse();

    // Pengiriman berikutnya untuk MBR001 berhasil -> otomatis resolved
    $firstPass = false;

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.send'), ['due_date' => $targetDate, 'force' => true])
        ->assertRedirect(route('superadmin.inlislite.edit'));

    $mbr1->refresh();
    expect($mbr1->status)->toBe(InlisliteInvalidWhatsappMember::STATUS_RESOLVED);
    expect($mbr1->resolved_at)->not->toBeNull();
    expect($mbr1->notes)->toContain('Otomatis terselesaikan');

    // MBR002 gagal lagi -> failure_count bertambah menjadi 2
    $mbr2->refresh();
    expect($mbr2->failure_count)->toBe(2);
    expect($mbr2->status)->toBe(InlisliteInvalidWhatsappMember::STATUS_PENDING);
});

test('scheduled 08:00 wib and manual notifications alert admin bidang with 5s delay and idempotency', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();

    setupInlisliteAndGowaForInvalidWa("081234567890\n120363021234567890@g.us");
    Sleep::fake();

    $member = InlisliteInvalidWhatsappMember::create([
        'member_no' => 'MBR777',
        'member_name' => 'Rina Astuti',
        'phone' => '6285786326451',
        'failure_type' => InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
        'reason' => 'Nomor tidak ada di Whatsapp',
        'failure_count' => 2,
        'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
        'last_failed_at' => now(),
    ]);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // Pukul 07:59 WIB -> tidak mengirim
    Carbon::setTestNow(Carbon::create(2026, 12, 31, 7, 59, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:notify-invalid-whatsapp', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(0);

    // Pukul 08:00 WIB -> mengirim ke 2 penerima dengan jeda 5 detik
    Carbon::setTestNow(Carbon::create(2026, 12, 31, 8, 0, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:notify-invalid-whatsapp', ['--scheduled' => true])->assertSuccessful();

    Http::assertSentCount(2);
    Sleep::assertSequence([Sleep::for(5)->seconds()]);
    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], 'Rina Astuti')
        && str_contains($request['message'], 'MBR777')
        && str_contains($request['message'], '6285786326451')
        && str_contains($request['message'], 'pemustaka-wa-tidak-valid'));

    $member->refresh();
    expect($member->admin_notified_at)->not->toBeNull();

    // Dipanggil lagi di mode terjadwal -> idempoten (tidak kirim ganda)
    $this->artisan('inlislite:notify-invalid-whatsapp', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(2);

    // Admin Bidang dapat mengirim ulang manual untuk satu pemustaka
    $this->actingAs($adminBidang, 'sanctum')
        ->post(route('invalid-whatsapp.notify', $member))
        ->assertRedirect()
        ->assertSessionHas('success');

    Http::assertSentCount(4);
});

test('admin bidang can filter, search, export csv, resolve with notes, reopen, and see dashboard stats', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();

    $pendingNotWa = InlisliteInvalidWhatsappMember::create([
        'member_no' => 'MBR101',
        'member_name' => 'Ahmad Fauzi',
        'phone' => '6285786326451',
        'failure_type' => InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
        'reason' => 'Nomor tidak ada di Whatsapp',
        'failure_count' => 1,
        'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
        'last_failed_at' => now(),
    ]);

    InlisliteInvalidWhatsappMember::create([
        'member_no' => 'MBR102',
        'member_name' => 'Dewi Lestari',
        'phone' => null,
        'failure_type' => InlisliteInvalidWhatsappMember::TYPE_INVALID_FORMAT,
        'reason' => 'Nomor WhatsApp anggota kosong atau tidak valid.',
        'failure_count' => 1,
        'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
        'last_failed_at' => now()->subHour(),
    ]);

    // Dashboard Admin Bidang memuat invalidWhatsappStats
    $this->actingAs($adminBidang, 'sanctum')
        ->get(route('bidang.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('invalidWhatsappStats.pending', 2)
            ->where('invalidWhatsappStats.not_on_whatsapp', 1)
            ->where('invalidWhatsappStats.invalid_format', 1)
            ->where('invalidWhatsappStats.resolved', 0)
        );

    // Filter search & failure_type
    $this->actingAs($adminBidang, 'sanctum')
        ->get(route('invalid-whatsapp.index', [
            'status' => 'pending',
            'failure_type' => 'not_on_whatsapp',
            'search' => 'ahmad',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('InvalidWhatsapp/Index')
            ->has('members.data', 1)
            ->where('members.data.0.member_no', 'MBR101')
            ->where('stats.pending', 2)
        );

    // Resolve dengan catatan
    $this->actingAs($adminBidang, 'sanctum')
        ->patch(route('invalid-whatsapp.resolve', $pendingNotWa), [
            'notes' => 'Sudah dihubungi via telepon rumah, nomor WA diperbarui.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $pendingNotWa->refresh();
    expect($pendingNotWa->status)->toBe(InlisliteInvalidWhatsappMember::STATUS_RESOLVED);
    expect($pendingNotWa->resolved_by)->toBe($adminBidang->id);
    expect($pendingNotWa->notes)->toBe('Sudah dihubungi via telepon rumah, nomor WA diperbarui.');

    // Reopen
    $this->actingAs($adminBidang, 'sanctum')
        ->patch(route('invalid-whatsapp.reopen', $pendingNotWa))
        ->assertRedirect()
        ->assertSessionHas('success');

    $pendingNotWa->refresh();
    expect($pendingNotWa->status)->toBe(InlisliteInvalidWhatsappMember::STATUS_PENDING);
    expect($pendingNotWa->resolved_by)->toBeNull();

    // Export CSV
    $export = $this->actingAs($adminBidang, 'sanctum')
        ->get(route('invalid-whatsapp.export'));
    $export->assertOk();
    expect($export->headers->get('content-type'))->toContain('text/csv');
    $csvContent = $export->streamedContent();
    expect($csvContent)->toContain('Ahmad Fauzi')->toContain('Dewi Lestari');
});

test('admin bidang and superadmin can customize invalid whatsapp message template and mitra is forbidden', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    setupInlisliteAndGowaForInvalidWa('081234567890');
    Carbon::setTestNow(Carbon::create(2026, 12, 31, 9, 0, 0, 'Asia/Jakarta'));

    // Mitra dilarang mengubah template
    $this->actingAs($mitra, 'sanctum')
        ->put(route('invalid-whatsapp.template.update'), [
            'message_template' => 'Halo {jumlah_pemustaka} pemustaka yang perlu update nomor WA.',
        ])
        ->assertForbidden();

    // Admin Bidang dapat menyimpan template kustom
    $customTemplate = "Halo {salam_waktu}!\nAda *{jumlah_pemustaka}* anggota:\n{daftar_pemustaka}\nDetail: {link_daftar}\nInstansi: {nama_instansi}";
    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')
        ->put(route('invalid-whatsapp.template.update'), [
            'message_template' => $customTemplate,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Halaman menampilkan template tersimpan dan template default
    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('invalid-whatsapp.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('messageTemplate', $customTemplate)
            ->has('defaultMessageTemplate')
        );

    // Pengiriman notifikasi memakai template kustom
    $member = InlisliteInvalidWhatsappMember::create([
        'member_no' => 'MBR909',
        'member_name' => 'Siti Nurhaliza',
        'phone' => '6285712345678',
        'failure_type' => InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
        'reason' => 'Nomor tidak ada di Whatsapp',
        'failure_count' => 1,
        'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
        'last_failed_at' => now(),
    ]);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('invalid-whatsapp.notify', $member))
        ->assertRedirect()
        ->assertSessionHas('success');

    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], 'Halo Selamat pagi!')
        && str_contains($request['message'], 'Ada *1* anggota:')
        && str_contains($request['message'], 'Siti Nurhaliza')
        && str_contains($request['message'], 'MBR909')
        && str_contains($request['message'], 'pemustaka-wa-tidak-valid'));

    Carbon::setTestNow();
});
