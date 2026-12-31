<?php

namespace App\Http\Requests\Mitra;

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Perpustakaan;
use App\Services\MasterJenisCacheService;
use App\Support\Uppercase;
use Closure;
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

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest(
            $this,
            ['npp', 'nama', 'sub_jenis_perpustakaan', 'lembaga_induk', 'status_kelembagaan', 'nama_pengelola', 'kontak_pengelola', 'alamat', 'kecamatan', 'desa', 'jam_operasional'],
            ['email_pengelola'],
        );
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Perpustakaan|null $perpustakaan */
        $perpustakaan = $this->route('perpustakaan');
        $isVerified = $perpustakaan?->status === StatusVerifikasi::Verified;
        $validJenis = app(MasterJenisCacheService::class)->getValidCodes();

        if ($perpustakaan && ! in_array($perpustakaan->jenisCode(), $validJenis, true)) {
            $validJenis[] = $perpustakaan->jenisCode();
        }

        return [
            'npp' => [
                $isVerified ? 'nullable' : 'required',
                'string',
                'regex:/^[A-Za-z0-9]{15,16}$/',
                Rule::unique('perpustakaans', 'npp')->ignore($perpustakaan),
            ],
            'nama' => ['required', 'string', 'max:200'],
            'jenis_perpustakaan' => ['required', 'string', Rule::in($validJenis)],
            'sub_jenis_perpustakaan' => ['nullable', 'string', 'max:120'],
            'lembaga_induk' => ['nullable', 'string', 'max:200'],
            'status_kelembagaan' => ['nullable', 'string', 'max:50'],
            'nama_pengelola' => ['nullable', 'string', 'max:150'],
            'kontak_pengelola' => ['nullable', 'string', 'max:50'],
            'email_pengelola' => ['nullable', 'email', 'max:150'],
            'alamat' => ['required', 'string', 'max:1000'],
            'kecamatan' => ['required', 'string', 'max:120', Rule::exists('kecamatans', 'nama')],
            'desa' => [
                'nullable',
                'string',
                'max:120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }

                    $kec = Kecamatan::query()->where('nama', (string) $this->input('kecamatan'))->first();
                    if (! $kec || ! Desa::query()->where('kecamatan_id', $kec->id)->exists()) {
                        return;
                    }

                    if (! Desa::query()->where('kecamatan_id', $kec->id)->where('nama', (string) $value)->exists()) {
                        $fail('Desa/Kelurahan harus sesuai dengan kecamatan yang dipilih.');
                    }
                },
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'jumlah_pustakawan' => ['required', 'integer', 'min:0'],
            'jumlah_tenaga_teknis' => ['required', 'integer', 'min:0'],
            'jumlah_judul_buku' => ['required', 'integer', 'min:0'],
            'jumlah_eksemplar_buku' => ['required', 'integer', 'min:0'],
            'jumlah_koleksi_digital' => ['required', 'integer', 'min:0'],
            'jumlah_anggota' => ['nullable', 'integer', 'min:0'],
            'luas_gedung' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'jumlah_pengunjung_bulanan' => ['required', 'integer', 'min:0'],
            'status_akreditasi' => ['required', Rule::enum(StatusAkreditasi::class)],
            'jam_operasional' => ['nullable', 'string', 'max:150'],
            'dokumen_sk' => [
                Rule::requiredIf(
                    fn (): bool => ! $isVerified
                        && $this->input('submit_action') === StatusVerifikasi::Pending->value
                        && blank($perpustakaan?->dokumen_sk_path),
                ),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'submit_action' => $isVerified
                ? ['nullable', Rule::in([StatusVerifikasi::Verified->value, StatusVerifikasi::Draft->value, StatusVerifikasi::Pending->value])]
                : ['required', Rule::in([StatusVerifikasi::Draft->value, StatusVerifikasi::Pending->value])],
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
