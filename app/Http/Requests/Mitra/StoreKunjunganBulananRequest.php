<?php

namespace App\Http\Requests\Mitra;

use App\Models\Perpustakaan;
use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreKunjunganBulananRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perpustakaan = $this->route('perpustakaan');

        return $perpustakaan instanceof Perpustakaan
            && ($this->user()?->can('manageKunjungan', $perpustakaan) ?? false);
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
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'jumlah_kunjungan' => ['required', 'integer', 'min:0'],
            'jumlah_anggota_baru' => ['nullable', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun.required' => 'Tahun rekap wajib diisi.',
            'tahun.min' => 'Tahun rekap minimal 2020.',
            'tahun.max' => 'Tahun rekap maksimal 2100.',
            'bulan.required' => 'Bulan rekap wajib dipilih.',
            'bulan.between' => 'Bulan rekap harus antara Januari (1) sampai Desember (12).',
            'jumlah_kunjungan.required' => 'Jumlah kunjungan wajib diisi.',
            'jumlah_kunjungan.min' => 'Jumlah kunjungan tidak boleh bernilai negatif.',
            'jumlah_anggota_baru.min' => 'Jumlah anggota baru tidak boleh bernilai negatif.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
