<?php

namespace App\Http\Requests\BidangPerpustakaan;

use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifikasiPerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perpustakaan = $this->route('perpustakaan');

        return $perpustakaan instanceof Perpustakaan
            && ($this->user()?->can('verify', $perpustakaan) ?? false);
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
                ]),
            ],
            'catatan' => [
                Rule::requiredIf(fn (): bool => $this->input('keputusan') === StatusVerifikasi::Revision->value),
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
            'keputusan.required' => 'Keputusan verifikasi wajib dipilih.',
            'keputusan.in' => 'Keputusan verifikasi harus Setujui (Terverifikasi) atau Kembalikan untuk Revisi.',
            'catatan.required' => 'Catatan perbaikan wajib diisi saat mengembalikan data untuk revisi.',
            'catatan.max' => 'Catatan verifikasi maksimal 1000 karakter.',
        ];
    }
}
