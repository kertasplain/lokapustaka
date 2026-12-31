<?php

namespace App\Actions\Fortify;

use App\Enums\UserRole;
use App\Models\PerpustakaanClaimRequest;
use App\Models\User;
use App\Services\GowaNotificationService;
use App\Support\Uppercase;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;
use Spatie\Permission\Models\Role;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $gowa = app(GowaNotificationService::class);
        $input['email'] = Uppercase::lowercaseEmail($input['email'] ?? '') ?? '';

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users',
            ],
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
            'hubungkan_perpustakaan' => ['nullable', 'boolean'],
            'perpustakaan_id' => ['required_if:hubungkan_perpustakaan,true,1', 'nullable', 'integer', 'exists:perpustakaans,id'],
            'catatan_pemohon' => ['nullable', 'string', 'max:500'],
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ], [
            'whatsapp_number.required' => 'Nomor WhatsApp aktif wajib diisi untuk menerima tautan aktivasi akun.',
            'perpustakaan_id.required_if' => 'Pilih perpustakaan yang ingin dihubungkan dengan akun Anda.',
            'perpustakaan_id.exists' => 'Perpustakaan yang dipilih tidak ditemukan.',
            'catatan_pemohon.max' => 'Keterangan pengelola maksimal 500 karakter.',
        ])->validate();

        $normalizedWhatsapp = $gowa->normalizePhoneNumber((string) $input['whatsapp_number']);
        $createdClaim = null;

        $user = DB::transaction(function () use ($input, $normalizedWhatsapp, &$createdClaim): User {
            $user = User::create([
                'name' => Uppercase::text($input['name']),
                'email' => Uppercase::lowercaseEmail($input['email']),
                'whatsapp_number' => $normalizedWhatsapp,
                'password' => Hash::make(User::DEFAULT_MITRA_PASSWORD),
                'role' => UserRole::Mitra,
            ]);

            $mitraRole = Role::firstOrCreate([
                'name' => UserRole::Mitra->value,
                'guard_name' => 'web',
            ]);

            $user->assignRole($mitraRole);

            $shouldLink = filter_var($input['hubungkan_perpustakaan'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if ($shouldLink && ! empty($input['perpustakaan_id'])) {
                $createdClaim = PerpustakaanClaimRequest::create([
                    'user_id' => $user->id,
                    'perpustakaan_id' => (int) $input['perpustakaan_id'],
                    'status' => PerpustakaanClaimRequest::STATUS_PENDING,
                    'catatan_pemohon' => Uppercase::nullableText($input['catatan_pemohon'] ?? null),
                ]);
            }

            return $user;
        });

        if ($createdClaim instanceof PerpustakaanClaimRequest) {
            app(GowaNotificationService::class)->notifyAdminBidangNewClaim($createdClaim);
        }

        return $user;
    }
}
