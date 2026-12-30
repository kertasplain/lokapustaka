<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('guest cannot access api user or api token management pages', function () {
    $this->get(route('api-tokens.index'))->assertRedirect(route('login'));
    $this->getJson('/api/user')->assertUnauthorized();
});

test('mitra role is forbidden from accessing api tokens and api endpoints', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $token = $mitra->tokens()->create([
        'name' => 'Mitra Old Token',
        'token' => Str::random(40),
        'abilities' => ['read'],
    ]);

    $this->actingAs($mitra, 'sanctum')->get('/user/api-tokens')->assertForbidden();
    $this->actingAs($mitra, 'sanctum')->post('/user/api-tokens', [
        'name' => 'Blocked Token',
        'permissions' => ['read'],
    ])->assertForbidden();
    $this->actingAs($mitra, 'sanctum')->put('/user/api-tokens/'.$token->id, [
        'name' => 'Blocked Rename',
        'permissions' => ['read'],
    ])->assertForbidden();
    $this->actingAs($mitra, 'sanctum')->delete('/user/api-tokens/'.$token->id)->assertForbidden();

    Sanctum::actingAs($mitra);
    $this->getJson('/api/user')->assertForbidden();
});

test('admin bidang perpustakaan role is forbidden from accessing api tokens and api endpoints', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $token = $adminBidang->tokens()->create([
        'name' => 'Bidang Old Token',
        'token' => Str::random(40),
        'abilities' => ['read'],
    ]);

    $this->actingAs($adminBidang, 'sanctum')->get('/user/api-tokens')->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->post('/user/api-tokens', [
        'name' => 'Blocked Token',
        'permissions' => ['read'],
    ])->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->put('/user/api-tokens/'.$token->id, [
        'name' => 'Blocked Rename',
        'permissions' => ['read'],
    ])->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->delete('/user/api-tokens/'.$token->id)->assertForbidden();

    Sanctum::actingAs($adminBidang);
    $this->getJson('/api/user')->assertForbidden();
});

test('superadmin can still access api tokens page and api user endpoint', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin, 'sanctum')
        ->get('/user/api-tokens')
        ->assertOk();

    $this->flushSession();
    Sanctum::actingAs($superadmin);
    $this->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('email', 'superadmin@sitemo.test');
});
