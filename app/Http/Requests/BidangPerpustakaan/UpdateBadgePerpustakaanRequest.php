<?php

namespace App\Http\Requests\BidangPerpustakaan;

use App\Enums\StatusAkreditasi;
use App\Models\Perpustakaan;
use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBadgePerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perpustakaan = $this->route('perpustakaan');

        return $perpustakaan instanceof Perpustakaan
            && ($this->user()?->can('manageBadges', $perpustakaan) ?? false);
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest($this, ['badge_catatan']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'badge_tpbis' => ['required', 'boolean'],
            'tahun_tpbis' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'badge_akreditasi' => ['required', 'boolean'],
            'tahun_akreditasi' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'status_akreditasi' => [
                Rule::requiredIf(fn (): bool => $this->boolean('badge_akreditasi')),
                'nullable',
                Rule::when(
                    fn (): bool => $this->boolean('badge_akreditasi'),
                    [Rule::in(StatusAkreditasi::accreditedValues())],
                    [Rule::enum(StatusAkreditasi::class)],
                ),
            ],
            'badge_catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'badge_tpbis.required' => 'Status Sudah TPBIS wajib ditentukan.',
            'tahun_tpbis.integer' => 'Tahun TPBIS harus berupa angka tahun.',
            'tahun_tpbis.min' => 'Tahun TPBIS minimal 1990.',
            'tahun_tpbis.max' => 'Tahun TPBIS maksimal 2100.',
            'badge_akreditasi.required' => 'Status Sudah Akreditasi wajib ditentukan.',
            'tahun_akreditasi.integer' => 'Tahun Akreditasi harus berupa angka tahun.',
            'tahun_akreditasi.min' => 'Tahun Akreditasi minimal 1990.',
            'tahun_akreditasi.max' => 'Tahun Akreditasi maksimal 2100.',
            'status_akreditasi.required' => 'Predikat akreditasi wajib dipilih saat Sudah Akreditasi aktif.',
            'status_akreditasi.in' => 'Predikat akreditasi hanya boleh Terakreditasi A, B, atau C.',
            'badge_catatan.max' => 'Keterangan TPBIS & Akreditasi maksimal 500 karakter.',
        ];
    }
}
