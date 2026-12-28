<?php

namespace App\Http\Requests\Mitra;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perpustakaan = $this->route('perpustakaan');

        return $perpustakaan instanceof Perpustakaan
            && ($this->user()?->can('update', $perpustakaan) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Perpustakaan|null $perpustakaan */
        $perpustakaan = $this->route('perpustakaan');

        return [
            'npp' => [
                'required',
                'string',
                'regex:/^\d{16}$/',
                Rule::unique('perpustakaans', 'npp')->ignore($perpustakaan),
            ],
            'nama' => ['required', 'string', 'max:200'],
            'jenis_perpustakaan' => ['required', Rule::enum(JenisPerpustakaan::class)],
            'status_kelembagaan' => ['nullable', 'string', 'max:50'],
            'provinsi_id' => ['required', 'integer', 'exists:provinsis,id'],
            'kabupaten_id' => [
                'required',
                'integer',
                Rule::exists('kabupatens', 'id')->where('provinsi_id', $this->integer('provinsi_id')),
            ],
            'alamat' => ['required', 'string', 'max:1000'],
            'kecamatan' => ['nullable', 'string', 'max:120'],
            'desa' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'jumlah_pustakawan' => ['required', 'integer', 'min:0'],
            'jumlah_tenaga_teknis' => ['required', 'integer', 'min:0'],
            'jumlah_judul_buku' => ['required', 'integer', 'min:0'],
            'jumlah_eksemplar_buku' => ['required', 'integer', 'min:0'],
            'jumlah_koleksi_digital' => ['required', 'integer', 'min:0'],
            'luas_gedung' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'jumlah_pengunjung_bulanan' => ['required', 'integer', 'min:0'],
            'status_akreditasi' => ['required', Rule::enum(StatusAkreditasi::class)],
            'jam_operasional' => ['nullable', 'string', 'max:150'],
            'dokumen_sk' => [
                Rule::requiredIf(
                    fn (): bool => $this->input('submit_action') === StatusVerifikasi::Pending->value
                        && blank($perpustakaan?->dokumen_sk_path),
                ),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'submit_action' => ['required', Rule::in([StatusVerifikasi::Draft->value, StatusVerifikasi::Pending->value])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return (new StorePerpustakaanRequest)->messages();
    }
}
