<?php

namespace App\Http\Requests\Superadmin;

use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKecamatanRequest extends FormRequest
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
            'kode' => ['required', 'string', 'max:10', Rule::unique('kecamatans', 'kode')],
            'nama' => ['required', 'string', 'max:120', Rule::unique('kecamatans', 'nama')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode kecamatan wajib diisi.',
            'kode.unique' => 'Kode kecamatan sudah digunakan.',
            'nama.required' => 'Nama kecamatan wajib diisi.',
            'nama.unique' => 'Nama kecamatan sudah terdaftar.',
        ];
    }
}
