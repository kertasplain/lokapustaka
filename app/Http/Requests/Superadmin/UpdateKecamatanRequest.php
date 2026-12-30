<?php

namespace App\Http\Requests\Superadmin;

use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKecamatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest($this, ['kode', 'nama']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kode' => [
                'required',
                'string',
                'max:10',
                Rule::unique('kecamatans', 'kode')->ignore($this->route('kecamatan')),
            ],
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('kecamatans', 'nama')->ignore($this->route('kecamatan')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return (new StoreKecamatanRequest)->messages();
    }
}
