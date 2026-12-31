<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSecurityNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'security_notif_enabled' => ['required', 'boolean'],
            'security_notif_recipients' => ['nullable', 'string', 'max:2000'],
            'security_notif_login_enabled' => ['required', 'boolean'],
            'security_notif_login_scope' => ['required', 'in:all,admin'],
            'security_notif_bot_enabled' => ['required', 'boolean'],
            'security_notif_foreign_ip_enabled' => ['required', 'boolean'],
            'security_notif_foreign_ip_mode' => ['required', 'in:foreign_country,non_whitelist'],
            'security_notif_allowed_countries' => ['nullable', 'string', 'max:200'],
            'security_notif_trusted_ips' => ['nullable', 'string', 'max:2000'],
            'security_notif_foreign_ip_scope' => ['required', 'in:sensitive,all'],
            'security_notif_cooldown_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'security_notif_enabled.required' => 'Status aktif notifikasi keamanan wajib ditentukan.',
            'security_notif_login_scope.in' => 'Cakupan login tidak valid.',
            'security_notif_foreign_ip_mode.in' => 'Mode deteksi IP luar tidak valid.',
            'security_notif_foreign_ip_scope.in' => 'Cakupan halaman IP luar tidak valid.',
            'security_notif_cooldown_minutes.min' => 'Jeda anti-spam minimal 1 menit.',
            'security_notif_cooldown_minutes.max' => 'Jeda anti-spam maksimal 1440 menit (24 jam).',
        ];
    }
}
