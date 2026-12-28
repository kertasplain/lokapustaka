<?php

namespace App\Http\Requests\Mitra;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Perpustakaan::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'npp' => ['required', 'string', 'regex:/^\d{16}$/', Rule::unique('perpustakaans', 'npp')],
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
            'npp.regex' => 'NPP harus terdiri dari tepat 16 digit angka.',
            'npp.unique' => 'NPP tersebut sudah terdaftar di sistem.',
            'nama.required' => 'Nama perpustakaan wajib diisi.',
            'jenis_perpustakaan.required' => 'Jenis perpustakaan wajib dipilih.',
            'provinsi_id.required' => 'Provinsi wajib dipilih.',
            'provinsi_id.exists' => 'Provinsi yang dipilih tidak valid.',
            'kabupaten_id.required' => 'Kabupaten/Kota wajib dipilih.',
            'kabupaten_id.exists' => 'Kabupaten/Kota tidak sesuai dengan provinsi yang dipilih.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'latitude.between' => 'Latitude harus bernilai antara -90 dan 90.',
            'longitude.between' => 'Longitude harus bernilai antara -180 dan 180.',
            'jumlah_pustakawan.required' => 'Jumlah pustakawan wajib diisi.',
            'jumlah_tenaga_teknis.required' => 'Jumlah tenaga teknis wajib diisi.',
            'jumlah_judul_buku.required' => 'Jumlah judul buku wajib diisi.',
            'jumlah_eksemplar_buku.required' => 'Jumlah eksemplar buku wajib diisi.',
            'jumlah_koleksi_digital.required' => 'Jumlah koleksi digital wajib diisi.',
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
