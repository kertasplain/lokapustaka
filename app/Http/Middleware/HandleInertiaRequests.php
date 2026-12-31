<?php

namespace App\Http\Middleware;

use App\Services\GoogleAuthSettingService;
use App\Services\HcaptchaSettingService;
use App\Services\SiteSettingCacheService;
use Closure;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function handle(Request $request, Closure $next): Response
    {
        $response = parent::handle($request, $next);

        if ($request->routeIs('login', 'register', 'password.*', 'two-factor.*', 'verification.*', 'mitra.activation.*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'login_email' => fn () => $request->session()->get('login_email'),
            ],
            'authRole' => fn () => $user ? [
                'role' => $user->primaryRoleName(),
                'label' => $user->primaryRoleLabel(),
                'is_superadmin' => $user->isSuperadmin(),
                'is_admin_bidang' => $user->isAdminBidangPerpustakaan(),
                'is_pustakawan' => $user->isPustakawan(),
                'can_manage_events' => $user->canManageEvents(),
                'is_mitra' => $user->isMitra(),
                'can_create_perpustakaan' => $user->canCreatePerpustakaan(),
                'has_linked_claim' => ! $user->isSuperadmin() && $user->hasLinkedPerpustakaanClaim(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                'kabupaten_id' => $user->kabupaten_id,
            ] : null,
            'siteSettings' => fn (): array => app(SiteSettingCacheService::class)->all(),
            'authFeatures' => function (): array {
                $hcaptcha = app(HcaptchaSettingService::class);
                $hcaptchaReady = $hcaptcha->isReady();

                return [
                    'google_enabled' => app(GoogleAuthSettingService::class)->isReady(),
                    'hcaptcha_enabled' => $hcaptchaReady,
                    'hcaptcha_site_key' => $hcaptchaReady ? $hcaptcha->config()['site_key'] : '',
                ];
            },
        ];
    }
}
