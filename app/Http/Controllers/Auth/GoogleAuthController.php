<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Perpustakaan;
use App\Models\PerpustakaanClaimRequest;
use App\Models\User;
use App\Services\GoogleAuthSettingService;
use App\Services\GowaNotificationService;
use App\Support\Uppercase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Mockery\MockInterface;
use Spatie\Permission\Models\Role;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(private readonly GoogleAuthSettingService $googleAuthSettings) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->googleAuthSettings->isEnabled()) {
            return redirect()->route('login')
                ->with('error', 'Masuk / daftar menggunakan akun Google sedang dinonaktifkan oleh Superadmin.');
        }

        $cfg = $this->googleAuthSettings->applyRuntimeConfig();

        if (! $cfg['is_configured'] && ! (Socialite::getFacadeRoot() instanceof MockInterface)) {
            return redirect()->route('login')
                ->with('error', 'Google Auth belum dikonfigurasi. Hubungi Superadmin untuk mengatur Client ID dan Client Secret.');
        }

        $perpustakaanId = filter_var($request->query('perpustakaan_id'), FILTER_VALIDATE_INT);

        if ($perpustakaanId && Perpustakaan::whereKey($perpustakaanId)->exists()) {
            $request->session()->put('google_pending_claim', [
                'perpustakaan_id' => $perpustakaanId,
                'catatan_pemohon' => mb_substr(trim((string) $request->query('catatan_pemohon', '')), 0, 500),
            ]);
        } else {
            $request->session()->forget('google_pending_claim');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->googleAuthSettings->isEnabled()) {
            return redirect()->route('login')
                ->with('error', 'Masuk / daftar menggunakan akun Google sedang dinonaktifkan oleh Superadmin.');
        }

        $cfg = $this->googleAuthSettings->applyRuntimeConfig();

        if (! $cfg['is_configured'] && ! (Socialite::getFacadeRoot() instanceof MockInterface)) {
            return redirect()->route('login')
                ->with('error', 'Google Auth belum dikonfigurasi. Hubungi Superadmin untuk mengatur Client ID dan Client Secret.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')
                ->with('error', 'Gagal masuk menggunakan akun Google. Silakan coba lagi.');
        }

        $email = $googleUser->getEmail();
        $normalizedEmail = Uppercase::lowercaseEmail($email);

        if (empty($normalizedEmail)) {
            return redirect()->route('login')
                ->with('error', 'Email akun Google tidak tersedia.');
        }

        $googleId = (string) $googleUser->getId();

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if ($user && (! $user->isMitra() || $user->isSuperadmin() || $user->isAdminBidangPerpustakaan() || $user->isPustakawan())) {
            $roleLabel = $user->primaryRoleLabel();

            return redirect()->route('login')
                ->with('error', "Akun {$roleLabel} ({$normalizedEmail}) wajib masuk menggunakan email dan kata sandi, bukan melalui tombol Masuk dengan Google.")
                ->with('login_email', $normalizedEmail);
        }

        $mitraRole = Role::firstOrCreate([
            'name' => UserRole::Mitra->value,
            'guard_name' => 'web',
        ]);

        if ($user) {
            if (! $user->google_id) {
                $user->google_id = $googleId;
            }

            if (! $user->email_verified_at) {
                $user->email_verified_at = now();
            }

            if ($user->isDirty()) {
                $user->save();
            }

            if (! $user->hasRole($mitraRole)) {
                $user->assignRole($mitraRole);
            }
        } else {
            $user = User::create([
                'name' => Uppercase::text($googleUser->getName() ?: $googleUser->getNickname() ?: 'MITRA PERPUSTAKAAN'),
                'email' => $normalizedEmail,
                'google_id' => $googleId,
                'password' => Hash::make(User::DEFAULT_MITRA_PASSWORD),
                'role' => UserRole::Mitra,
                'kabupaten_id' => null,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            $user->assignRole($mitraRole);
        }

        $pendingClaim = $request->session()->pull('google_pending_claim');

        Auth::login($user, true);

        if (is_array($pendingClaim) && ! empty($pendingClaim['perpustakaan_id'])) {
            $perpustakaan = Perpustakaan::find((int) $pendingClaim['perpustakaan_id']);

            if ($perpustakaan && (int) $perpustakaan->user_id !== (int) $user->id) {
                $alreadyPending = PerpustakaanClaimRequest::query()
                    ->where('user_id', $user->id)
                    ->where('perpustakaan_id', $perpustakaan->id)
                    ->where('status', PerpustakaanClaimRequest::STATUS_PENDING)
                    ->exists();

                if (! $alreadyPending) {
                    $claim = PerpustakaanClaimRequest::create([
                        'user_id' => $user->id,
                        'perpustakaan_id' => $perpustakaan->id,
                        'status' => PerpustakaanClaimRequest::STATUS_PENDING,
                        'catatan_pemohon' => Uppercase::nullableText($pendingClaim['catatan_pemohon'] ?? null),
                    ]);

                    app(GowaNotificationService::class)->notifyAdminBidangNewClaim($claim);

                    $request->session()->flash(
                        'success',
                        'Akun Google berhasil terhubung dan permohonan penghubungan perpustakaan telah dikirim untuk persetujuan Admin Bidang Perpustakaan / Superadmin.'
                    );
                }
            }
        }

        $request->session()->regenerate();

        return redirect()->intended(route('mitra.dashboard'));
    }
}
