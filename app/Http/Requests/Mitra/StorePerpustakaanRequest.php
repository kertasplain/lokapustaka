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

class StorePerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Perpustakaan::class) ?? false;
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
        $validJenis = app(MasterJenisCacheService::class)->getValidCodes();

        return [
            'npp' => ['required', 'string', 'regex:/^[A-Za-z0-9]{15,16}$/', Rule::unique('perpustakaans', 'npp')],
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
                Rule::requiredIf(fn (): bool => $this->input('submit_action') === StatusVerifikasi::Pending->value),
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
        return [
            'npp.required' => 'NPP wajib diisi.',
            'npp.regex' => 'NPP harus terdiri dari 15 atau 16 karakter huruf/angka standar Perpusnas.',
            'npp.unique' => 'NPP tersebut sudah terdaftar di sistem.',
            'nama.required' => 'Nama perpustakaan wajib diisi.',
            'jenis_perpustakaan.required' => 'Jenis perpustakaan wajib dipilih.',
            'jenis_perpustakaan.in' => 'Jenis perpustakaan tidak valid atau tidak aktif.',
            'kecamatan.required' => 'Kecamatan wajib dipilih.',
            'kecamatan.exists' => 'Kecamatan wajib dipilih dari wilayah Kabupaten Magelang.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'latitude.between' => 'Latitude harus bernilai antara -90 dan 90.',
            'longitude.between' => 'Longitude harus bernilai antara -180 dan 180.',
            'jumlah_pustakawan.required' => 'Jumlah pustakawan wajib diisi.',
            'jumlah_tenaga_teknis.required' => 'Jumlah tenaga teknis wajib diisi.',
            'jumlah_judul_buku.required' => 'Jumlah judul buku wajib diisi.',
            'jumlah_eksemplar_buku.required' => 'Jumlah eksemplar buku wajib diisi.',
            'jumlah_koleksi_digital.required' => 'Jumlah koleksi digital wajib diisi.',
            'jumlah_anggota.integer' => 'Jumlah anggota harus berupa angka.',
            'jumlah_anggota.min' => 'Jumlah anggota tidak boleh bernilai negatif.',
            'email_pengelola.email' => 'Format email pengelola tidak valid.',
            'jumlah_pengunjung_bulanan.required' => 'Jumlah pengunjung per bulan wajib diisi.',
            'status_akreditasi.required' => 'Status akreditasi wajib dipilih.',
            'dokumen_sk.required' => 'Dokumen SK Pendirian / Sertifikat NPP wajib diunggah saat mengajukan verifikasi.',
            'dokumen_sk.mimes' => 'Dokumen SK harus berformat PDF, JPG, JPEG, atau PNG.',
            'dokumen_sk.max' => 'Ukuran dokumen SK maksimal 5 MB.',
            'submit_action.required' => 'Aksi penyimpanan tidak valid.',
            'submit_action.in' => 'Aksi penyimpanan harus Draft atau Ajukan Verifikasi.',
        ];
    }
}
