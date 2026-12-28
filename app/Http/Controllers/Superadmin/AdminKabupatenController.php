<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\StoreAdminKabupatenRequest;
use App\Http\Requests\Superadmin\UpdateAdminKabupatenRequest;
use App\Models\User;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class AdminKabupatenController extends Controller
{
    public function __construct(private readonly WilayahCacheService $wilayahCache) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $provinsiId = (string) $request->query('provinsi_id', '');

        $query = User::query()
            ->where('role', UserRole::AdminKabupaten->value)
            ->with('kabupaten.provinsi')
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($provinsiId !== '') {
            $query->whereHas('kabupaten', function ($subQuery) use ($provinsiId): void {
                $subQuery->where('provinsi_id', (int) $provinsiId);
            });
        }

        $admins = $query
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $admin): array => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'kabupaten_id' => $admin->kabupaten_id,
                'kabupaten_nama' => $admin->kabupaten?->nama,
                'provinsi_id' => $admin->kabupaten?->provinsi_id,
                'provinsi_nama' => $admin->kabupaten?->provinsi?->nama,
                'created_at' => $admin->created_at?->format('d M Y'),
            ]);

        return Inertia::render('Superadmin/AdminKabupaten/Index', [
            'admins' => $admins,
            'filters' => [
                'search' => $search,
                'provinsi_id' => $provinsiId,
            ],
            'provinsis' => $this->wilayahCache->getProvinsis(),
            'kabupatens' => $this->wilayahCache->getKabupatens(),
        ]);
    }

    public function store(StoreAdminKabupatenRequest $request): RedirectResponse
    {
        $admin = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'kabupaten_id' => $request->validated('kabupaten_id'),
            'role' => UserRole::AdminKabupaten,
        ]);

        $admin->forceFill(['email_verified_at' => now()])->save();

        $role = Role::firstOrCreate([
            'name' => UserRole::AdminKabupaten->value,
            'guard_name' => 'web',
        ]);
        $admin->assignRole($role);

        Cache::forget('stats:global');

        return redirect()->route('superadmin.admin-kabupaten.index')
            ->with('success', 'Akun Admin Kabupaten/Kota berhasil ditambahkan.');
    }

    public function update(UpdateAdminKabupatenRequest $request, User $adminKabupaten): RedirectResponse
    {
        if ($adminKabupaten->role !== UserRole::AdminKabupaten) {
            abort(404);
        }

        $attributes = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'kabupaten_id' => $request->validated('kabupaten_id'),
        ];

        if (filled($request->validated('password'))) {
            $attributes['password'] = $request->validated('password');
        }

        $adminKabupaten->update($attributes);

        Cache::forget('stats:global');

        return redirect()->route('superadmin.admin-kabupaten.index')
            ->with('success', 'Akun Admin Kabupaten/Kota berhasil diperbarui.');
    }

    public function destroy(Request $request, User $adminKabupaten): RedirectResponse
    {
        if ($adminKabupaten->role !== UserRole::AdminKabupaten || $adminKabupaten->is($request->user())) {
            abort(403, 'Akun ini tidak dapat dihapus melalui menu Admin Kabupaten.');
        }

        $adminKabupaten->delete();

        Cache::forget('stats:global');

        return redirect()->route('superadmin.admin-kabupaten.index')
            ->with('success', 'Akun Admin Kabupaten/Kota berhasil dihapus.');
    }
}
