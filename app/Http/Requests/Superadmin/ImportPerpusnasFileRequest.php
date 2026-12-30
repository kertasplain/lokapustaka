<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportPerpusnasFileRequest extends FormRequest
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
            'file' => ['required', 'file', 'extensions:xls,html,htm,csv,txt,json', 'max:20480'],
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
            'file.required' => 'Pilih file XLS, HTML, CSV, atau JSON hasil ekspor dari data.perpusnas.go.id.',
            'file.extensions' => 'File harus berekstensi XLS, HTML, HTM, CSV, TXT, atau JSON.',
            'file.max' => 'Ukuran file maksimal 20 MB.',
            'default_status.required' => 'Status default data baru wajib dipilih.',
        ];
    }
}
