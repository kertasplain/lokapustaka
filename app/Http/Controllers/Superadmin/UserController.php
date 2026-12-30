<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\StoreUserRequest;
use App\Http\Requests\Superadmin\UpdateUserRequest;
use App\Models\User;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    public function __construct(private readonly WilayahCacheService $wilayahCache) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $query = User::query()
            ->with('roles:id,name')
            ->orderBy('name');

        if ($search !== '') {
            $searchLower = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function ($subQuery) use ($searchLower): void {
                $subQuery->whereRaw('LOWER(name) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$searchLower]);
            });
        }

        if ($roleFilter !== '') {
            $query->whereHas('roles', fn ($roleQuery) => $roleQuery->where('name', $roleFilter));
        }

        $users = $query
            ->paginate(12)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_name' => $user->primaryRoleName(),
                'role_label' => $user->primaryRoleLabel(),
                'is_google' => filled($user->google_id),
                'created_at' => $user->created_at?->format('d M Y'),
            ]);

        $roles = Role::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Role $role): array => [
                'name' => $role->name,
                'label' => UserRole::tryFrom($role->name)?->label()
                    ?? str($role->name)->replace(['_', '-'], ' ')->title()->toString(),
            ])
            ->values()
            ->all();

        return Inertia::render('Superadmin/Users/Index', [
            'users' => $users,
            'roles' => $roles,
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();
        $roleName = (string) $request->validated('role_name');

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'kabupaten_id' => $magelang['id'],
            'role' => UserRole::tryFrom($roleName),
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles([$roleName]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $newRoleName = (string) $request->validated('role_name');

        if ($user->isSuperadmin() && $newRoleName !== UserRole::Superadmin->value) {
            $superadminCount = User::role(UserRole::Superadmin->value)->count();

            if ($superadminCount <= 1) {
                return redirect()->route('superadmin.users.index')
                    ->with('error', 'Tidak dapat menurunkan role Superadmin terakhir.');
            }
        }

        $payload = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'role' => UserRole::tryFrom($newRoleName),
        ];

        if ($request->filled('password')) {
            $payload['password'] = $request->validated('password');
        }

        $user->update($payload);
        $user->syncRoles([$newRoleName]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('superadmin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isSuperadmin() && User::role(UserRole::Superadmin->value)->count() <= 1) {
            return redirect()->route('superadmin.users.index')
                ->with('error', 'Tidak dapat menghapus Superadmin terakhir.');
        }

        $user->delete();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
