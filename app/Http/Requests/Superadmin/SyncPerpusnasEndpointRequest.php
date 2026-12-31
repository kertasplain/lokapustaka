<?php

namespace App\Http\Requests\Superadmin;

use App\Support\UrlSafetyValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncPerpusnasEndpointRequest extends FormRequest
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
            'endpoint_url' => [
                'required',
                'url:http,https',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! UrlSafetyValidator::isSafePublicHttpUrl((string) $value)) {
                        $fail('URL endpoint tidak diizinkan karena mengarah ke alamat lokal/internal.');
                    }
                },
            ],
            'api_token' => ['nullable', 'string', 'max:500'],
            'default_status' => ['required', Rule::in(['verified', 'pending'])],
            'only_magelang' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'endpoint_url.required' => 'URL endpoint Perpusnas / Satu Data wajib diisi.',
            'endpoint_url.url' => 'Format URL endpoint tidak valid.',
            'default_status.required' => 'Status default data baru wajib dipilih.',
        ];
    }
}
