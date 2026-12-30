<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\StoreAdminBidangRequest;
use App\Http\Requests\Superadmin\UpdateAdminBidangRequest;
use App\Models\User;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class AdminBidangController extends Controller
{
    public function __construct(private readonly WilayahCacheService $wilayahCache) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $query = User::query()
            ->where('role', UserRole::AdminBidangPerpustakaan->value)
            ->orderBy('name');

        if ($search !== '') {
            $searchLower = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function ($subQuery) use ($searchLower): void {
                $subQuery->whereRaw('LOWER(name) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$searchLower]);
            });
        }

        $admins = $query
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $admin): array => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'created_at' => $admin->created_at?->format('d M Y'),
            ]);

        return Inertia::render('Superadmin/AdminBidang/Index', [
            'admins' => $admins,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(StoreAdminBidangRequest $request): RedirectResponse
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        $admin = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'kabupaten_id' => $magelang['id'],
            'role' => UserRole::AdminBidangPerpustakaan,
        ]);

        $admin->forceFill(['email_verified_at' => now()])->save();

        $role = Role::firstOrCreate([
            'name' => UserRole::AdminBidangPerpustakaan->value,
            'guard_name' => 'web',
        ]);
        $admin->assignRole($role);

        Cache::forget('stats:global');

        return redirect()->route('superadmin.admin-bidang.index')
            ->with('success', 'Akun Admin Bidang Perpustakaan berhasil ditambahkan.');
    }

    public function update(UpdateAdminBidangRequest $request, User $adminBidang): RedirectResponse
    {
        if ($adminBidang->role !== UserRole::AdminBidangPerpustakaan) {
            abort(404);
        }

        $attributes = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
        ];

        if (filled($request->validated('password'))) {
            $attributes['password'] = $request->validated('password');
        }

        $adminBidang->update($attributes);

        Cache::forget('stats:global');

        return redirect()->route('superadmin.admin-bidang.index')
            ->with('success', 'Akun Admin Bidang Perpustakaan berhasil diperbarui.');
    }

    public function destroy(Request $request, User $adminBidang): RedirectResponse
    {
        if ($adminBidang->role !== UserRole::AdminBidangPerpustakaan || $adminBidang->is($request->user())) {
            abort(403, 'Akun ini tidak dapat dihapus melalui menu Admin Bidang Perpustakaan.');
        }

        $adminBidang->delete();

        Cache::forget('stats:global');

        return redirect()->route('superadmin.admin-bidang.index')
            ->with('success', 'Akun Admin Bidang Perpustakaan berhasil dihapus.');
    }
}
