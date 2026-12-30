<?php

namespace App\Http\Requests\Superadmin;

use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDesaRequest extends FormRequest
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
            'kecamatan_id' => ['required', 'integer', Rule::exists('kecamatans', 'id')],
            'kode' => ['required', 'string', 'max:20', Rule::unique('desas', 'kode')],
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('desas', 'nama')->where(
                    fn ($query) => $query->where('kecamatan_id', $this->input('kecamatan_id')),
                ),
            ],
            'tipe' => ['required', Rule::in(['desa', 'kelurahan'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kecamatan_id.required' => 'Kecamatan wajib dipilih.',
            'kecamatan_id.exists' => 'Kecamatan yang dipilih tidak valid.',
            'kode.required' => 'Kode desa/kelurahan wajib diisi.',
            'kode.unique' => 'Kode desa/kelurahan sudah digunakan.',
            'nama.required' => 'Nama desa/kelurahan wajib diisi.',
            'nama.unique' => 'Nama desa/kelurahan sudah terdaftar pada kecamatan ini.',
            'tipe.required' => 'Tipe wilayah wajib dipilih.',
            'tipe.in' => 'Tipe wilayah harus Desa atau Kelurahan.',
        ];
    }
}
