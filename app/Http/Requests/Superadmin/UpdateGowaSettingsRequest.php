<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGowaSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'gowa_enabled' => ['required', 'boolean'],
            'gowa_base_url' => ['nullable', 'required_if:gowa_enabled,true,1', 'url:http,https', 'max:255'],
            'gowa_username' => ['nullable', 'string', 'max:150'],
            'gowa_password' => ['nullable', 'string', 'max:255'],
            'clear_password' => ['nullable', 'boolean'],
            'gowa_device_id' => ['nullable', 'string', 'max:150'],
            'gowa_admin_bidang_phones' => ['nullable', 'required_if:gowa_enabled,true,1', 'string', 'max:2000'],
            'gowa_message_template' => ['nullable', 'string', 'max:2000'],
            'gowa_timeout' => ['nullable', 'integer', 'min:3', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gowa_enabled.required' => 'Status aktif GOWA wajib ditentukan.',
            'gowa_base_url.required_if' => 'URL server GOWA wajib diisi saat notifikasi diaktifkan.',
            'gowa_base_url.url' => 'URL server GOWA harus diawali http:// atau https://.',
            'gowa_admin_bidang_phones.required_if' => 'Minimal satu nomor WhatsApp / ID grup Admin Bidang wajib diisi saat notifikasi diaktifkan.',
            'gowa_timeout.integer' => 'Batas waktu koneksi harus berupa angka bulat (detik).',
            'gowa_timeout.min' => 'Batas waktu koneksi minimal 3 detik.',
            'gowa_timeout.max' => 'Batas waktu koneksi maksimal 30 detik.',
        ];
    }
}
