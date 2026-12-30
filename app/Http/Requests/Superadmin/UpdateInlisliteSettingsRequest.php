<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInlisliteSettingsRequest extends FormRequest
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
            'inlislite_enabled' => ['required', 'boolean'],
            'inlislite_send_time' => ['required', 'date_format:H:i'],
            'inlislite_days_before' => ['required', 'integer', 'min:1', 'max:7'],
            'inlislite_ssh_host' => ['nullable', 'string', 'max:255'],
            'inlislite_ssh_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'inlislite_ssh_username' => ['nullable', 'string', 'max:150'],
            'inlislite_ssh_auth_type' => ['required', Rule::in(['password', 'key'])],
            'inlislite_ssh_password' => ['nullable', 'string', 'max:500'],
            'inlislite_ssh_private_key' => ['nullable', 'string', 'max:10000'],
            'inlislite_ssh_passphrase' => ['nullable', 'string', 'max:500'],
            'clear_ssh_password' => ['nullable', 'boolean'],
            'clear_ssh_private_key' => ['nullable', 'boolean'],
            'clear_ssh_passphrase' => ['nullable', 'boolean'],
            'inlislite_db_host' => ['nullable', 'string', 'max:255'],
            'inlislite_db_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'inlislite_db_database' => ['nullable', 'string', 'max:150'],
            'inlislite_db_username' => ['nullable', 'string', 'max:150'],
            'inlislite_db_password' => ['nullable', 'string', 'max:500'],
            'clear_db_password' => ['nullable', 'boolean'],
            'inlislite_mysql_binary' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\/\.\-]+$/'],
            'inlislite_message_template' => ['nullable', 'string', 'max:2500'],
            'inlislite_sync_enabled' => ['nullable', 'boolean'],
            'inlislite_target_perpustakaan_id' => ['nullable', 'integer', 'exists:perpustakaans,id'],
            'inlislite_sync_months' => ['nullable', 'integer', 'min:1', 'max:24'],
            'inlislite_daily_report_enabled' => ['nullable', 'boolean'],
            'inlislite_daily_report_time' => ['nullable', 'date_format:H:i'],
            'inlislite_daily_report_template' => ['nullable', 'string', 'max:2500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'inlislite_send_time.date_format' => 'Jam kirim harus menggunakan format HH:MM (contoh: 08:00).',
            'inlislite_days_before.min' => 'Pengingat minimal H-1 (1 hari sebelum jatuh tempo).',
            'inlislite_days_before.max' => 'Pengingat maksimal H-7.',
            'inlislite_ssh_port.min' => 'Port SSH tidak valid.',
            'inlislite_ssh_port.max' => 'Port SSH tidak valid.',
            'inlislite_db_port.min' => 'Port database MySQL tidak valid.',
            'inlislite_db_port.max' => 'Port database MySQL tidak valid.',
            'inlislite_mysql_binary.regex' => 'Path binary mysql hanya boleh berisi huruf, angka, garis miring, titik, strip, dan garis bawah.',
        ];
    }
}
