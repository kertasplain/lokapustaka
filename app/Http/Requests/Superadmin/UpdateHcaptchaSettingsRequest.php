<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHcaptchaSettingsRequest extends FormRequest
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
            'hcaptcha_enabled' => ['required', 'boolean'],
            'hcaptcha_site_key' => ['nullable', 'string', 'max:255'],
            'hcaptcha_secret_key' => ['nullable', 'string', 'max:255'],
            'clear_secret_key' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hcaptcha_enabled.required' => 'Status aktif hCaptcha wajib ditentukan.',
            'hcaptcha_site_key.max' => 'Site Key hCaptcha maksimal 255 karakter.',
            'hcaptcha_secret_key.max' => 'Secret Key hCaptcha maksimal 255 karakter.',
        ];
    }
}
