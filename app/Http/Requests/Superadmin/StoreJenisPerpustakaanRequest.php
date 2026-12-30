<?php

namespace App\Http\Requests\Superadmin;

use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJenisPerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest($this, ['nama', 'deskripsi']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', Rule::unique('jenis_perpustakaans', 'kode')],
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode jenis perpustakaan wajib diisi.',
            'kode.regex' => 'Kode hanya boleh huruf kecil, angka, dan garis bawah (_).',
            'kode.unique' => 'Kode jenis perpustakaan sudah digunakan.',
            'nama.required' => 'Nama jenis perpustakaan wajib diisi.',
        ];
    }
}
