<?php

namespace App\Http\Requests\Superadmin;

use App\Services\GoogleAuthSettingService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateGoogleAuthSettingsRequest extends FormRequest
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
            'google_auth_enabled' => ['required', 'boolean'],
            'google_auth_client_id' => ['nullable', 'string', 'max:255'],
            'google_auth_client_secret' => ['nullable', 'string', 'max:500'],
            'clear_client_secret' => ['nullable', 'boolean'],
            'google_auth_redirect_uri' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('google_auth_enabled')) {
                    return;
                }

                $current = app(GoogleAuthSettingService::class)->config();
                $inputClientId = trim((string) $this->input('google_auth_client_id', ''));
                $inputSecret = (string) $this->input('google_auth_client_secret', '');
                $clearSecret = $this->boolean('clear_client_secret');

                $hasClientId = $inputClientId !== '' || $current['env_client_id'] !== '';
                $hasSecret = $inputSecret !== ''
                    || (! $clearSecret && $current['db_client_secret'] !== '')
                    || $current['env_client_secret'] !== '';

                if (! $hasClientId) {
                    $validator->errors()->add(
                        'google_auth_client_id',
                        'Client ID wajib diisi saat Google Auth diaktifkan (tidak ditemukan fallback di .env).'
                    );
                }

                if (! $hasSecret) {
                    $validator->errors()->add(
                        'google_auth_client_secret',
                        'Client Secret wajib diisi saat Google Auth diaktifkan (tidak ditemukan fallback di .env).'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'google_auth_enabled.required' => 'Status aktif Google Auth wajib ditentukan.',
            'google_auth_redirect_uri.url' => 'Redirect URI harus berupa URL valid yang diawali http:// atau https://.',
        ];
    }
}
