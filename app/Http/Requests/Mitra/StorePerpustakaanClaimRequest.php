<?php

namespace App\Http\Requests\Mitra;

use App\Support\Uppercase;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePerpustakaanClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMitra() ?? false;
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest($this, ['catatan_pemohon']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'perpustakaan_id' => [
                'required',
                'integer',
                Rule::exists('perpustakaans', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value || ! $this->user()) {
                        return;
                    }

                    if ($this->user()->hasLinkedPerpustakaanClaim()) {
                        $fail('Anda sudah memiliki permohonan hubungkan akun yang sedang menunggu persetujuan atau telah disetujui.');
                    }
                },
            ],
            'catatan_pemohon' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'perpustakaan_id.required' => 'Pilih perpustakaan yang ingin dihubungkan.',
            'perpustakaan_id.exists' => 'Data perpustakaan tidak ditemukan.',
            'catatan_pemohon.max' => 'Keterangan pengelola maksimal 500 karakter.',
        ];
    }
}
