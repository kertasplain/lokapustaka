<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
        ];
    }
}
