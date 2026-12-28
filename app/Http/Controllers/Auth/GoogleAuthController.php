<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')
                ->with('error', 'Gagal masuk menggunakan akun Google. Silakan coba lagi.');
        }

        $email = $googleUser->getEmail();

        if (empty($email)) {
            return redirect()->route('login')
                ->with('error', 'Email akun Google tidak tersedia.');
        }

        $googleId = (string) $googleUser->getId();

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user && $user->role !== UserRole::Mitra) {
            return redirect()->route('login')
                ->with('error', 'Akun admin wajib masuk menggunakan email dan kata sandi.');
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
                'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'Mitra Perpustakaan',
                'email' => $email,
                'google_id' => $googleId,
                'password' => null,
                'role' => UserRole::Mitra,
                'kabupaten_id' => null,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            $user->assignRole($mitraRole);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('mitra.dashboard'));
    }
}
