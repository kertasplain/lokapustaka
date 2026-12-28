<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKabupatenRequest extends FormRequest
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
            'provinsi_id' => ['required', 'integer', 'exists:provinsis,id'],
            'kode' => ['required', 'string', 'max:10', Rule::unique('kabupatens', 'kode')],
            'nama' => ['required', 'string', 'max:150'],
            'tipe' => ['required', Rule::in(['kabupaten', 'kota'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'provinsi_id.required' => 'Provinsi wajib dipilih.',
            'provinsi_id.exists' => 'Provinsi tidak valid.',
            'kode.required' => 'Kode kabupaten/kota wajib diisi.',
            'kode.unique' => 'Kode kabupaten/kota sudah digunakan.',
            'nama.required' => 'Nama kabupaten/kota wajib diisi.',
            'tipe.required' => 'Tipe wilayah wajib dipilih.',
            'tipe.in' => 'Tipe wilayah harus kabupaten atau kota.',
        ];
    }
}
