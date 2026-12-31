<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GowaNotificationService;
use Closure;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MitraActivationController extends Controller
{
    public function show(Request $request, int $id, string $hash): Response
    {
        $user = $this->resolveValidActivationUser($request, $id, $hash);

        if (! $user) {
            return Inertia::render('Auth/ActivateAccount', [
                'state' => 'invalid',
                'verifyUrl' => '',
                'userName' => '',
                'userEmail' => '',
                'whatsappNumber' => '',
                'isAuthenticated' => $request->user() !== null,
            ]);
        }

        if ($user->hasVerifiedEmail()) {
            return Inertia::render('Auth/ActivateAccount', [
                'state' => 'already_verified',
                'verifyUrl' => '',
                'userName' => (string) $user->name,
                'userEmail' => (string) $user->email,
                'whatsappNumber' => (string) ($user->whatsapp_number ?? ''),
                'isAuthenticated' => $request->user() !== null && (int) $request->user()->id === (int) $user->id,
            ]);
        }

        return Inertia::render('Auth/ActivateAccount', [
            'state' => 'ready',
            'verifyUrl' => $request->fullUrl(),
            'userName' => (string) $user->name,
            'userEmail' => (string) $user->email,
            'whatsappNumber' => (string) ($user->whatsapp_number ?? ''),
            'isAuthenticated' => $request->user() !== null && (int) $request->user()->id === (int) $user->id,
        ]);
    }

    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = $this->resolveValidActivationUser($request, $id, $hash);

        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'Tautan aktivasi tidak valid atau sudah kedaluwarsa.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        if ($request->user() && (int) $request->user()->id === (int) $user->id) {
            return redirect()->route('dashboard')
                ->with('success', 'Akun Mitra Anda berhasil diaktivasi! Selamat datang di portal.');
        }

        return redirect()->route('login')
            ->with('login_email', $user->email)
            ->with('success', 'Akun Mitra Anda berhasil diaktivasi! Silakan masuk menggunakan email Anda dan kata sandi default "'.User::DEFAULT_MITRA_PASSWORD.'".');
    }

    public function resend(Request $request, GowaNotificationService $gowa): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'whatsapp_number' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) use ($gowa): void {
                    if ($gowa->normalizePhoneNumber((string) $value) === null) {
                        $fail('Masukkan nomor WhatsApp aktif yang valid (contoh: 081234567890).');
                    }
                },
            ],
        ], [
            'whatsapp_number.required' => 'Nomor WhatsApp aktif wajib diisi untuk mengirim ulang tautan aktivasi.',
        ]);

        $normalized = $gowa->normalizePhoneNumber((string) $validated['whatsapp_number']);

        if ($normalized !== null && $user->whatsapp_number !== $normalized) {
            $user->forceFill(['whatsapp_number' => $normalized])->save();
        }

        $result = $gowa->sendMitraActivationLink($user);

        if ($result['ok']) {
            return redirect()->route('verification.notice')
                ->with('status', 'activation-link-sent');
        }

        return redirect()->route('verification.notice')
            ->with('activation_error', $result['error'] ?? 'Gagal mengirim tautan aktivasi via WhatsApp.');
    }

    private function resolveValidActivationUser(Request $request, int $id, string $hash): ?User
    {
        if (! $request->hasValidSignature()) {
            return null;
        }

        $user = User::query()->find($id);
        if (! $user) {
            return null;
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return null;
        }

        return $user;
    }
}
