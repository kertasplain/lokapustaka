<?php

namespace App\Http\Requests\Superadmin;

use App\Enums\StatusVerifikasi;
use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OverrideStatusPerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest($this, ['catatan']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'keputusan' => [
                'required',
                Rule::in([
                    StatusVerifikasi::Verified->value,
                    StatusVerifikasi::Revision->value,
                    StatusVerifikasi::Suspended->value,
                ]),
            ],
            'catatan' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('keputusan'), [
                    StatusVerifikasi::Revision->value,
                    StatusVerifikasi::Suspended->value,
                ], true)),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keputusan.required' => 'Keputusan status wajib dipilih.',
            'keputusan.in' => 'Keputusan harus Terverifikasi, Perlu Revisi, atau Ditangguhkan.',
            'catatan.required' => 'Catatan wajib diisi saat mengembalikan untuk revisi atau menangguhkan data.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
