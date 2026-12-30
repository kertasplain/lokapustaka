<?php

namespace App\Http\Requests\Superadmin;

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
            'endpoint_url' => ['required', 'url', 'max:500'],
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
