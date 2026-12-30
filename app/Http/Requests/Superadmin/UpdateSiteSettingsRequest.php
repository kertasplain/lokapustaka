<?php

namespace App\Http\Requests\Superadmin;

use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest(
            $this,
            ['site_name', 'instansi_nama', 'hero_badge', 'hero_title', 'hero_description', 'pengumuman_mitra', 'kontak_alamat', 'kontak_telepon'],
            ['kontak_email'],
        );
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:100'],
            'instansi_nama' => ['required', 'string', 'max:150'],
            'hero_badge' => ['required', 'string', 'max:150'],
            'hero_title' => ['required', 'string', 'max:200'],
            'hero_description' => ['required', 'string', 'max:1000'],
            'pengumuman_mitra' => ['nullable', 'string', 'max:1000'],
            'kontak_alamat' => ['nullable', 'string', 'max:300'],
            'kontak_email' => ['nullable', 'email', 'max:150'],
            'kontak_telepon' => ['nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'file', 'extensions:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'extensions:ico,png,svg,webp,jpg,jpeg', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
            'favicon_follow_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'site_name.required' => 'Nama website wajib diisi.',
            'instansi_nama.required' => 'Nama instansi wajib diisi.',
            'hero_badge.required' => 'Label atas beranda wajib diisi.',
            'hero_title.required' => 'Judul beranda wajib diisi.',
            'hero_description.required' => 'Deskripsi beranda wajib diisi.',
            'kontak_email.email' => 'Format email kontak tidak valid.',
            'logo.extensions' => 'Logo harus berformat PNG, JPG, JPEG, WEBP, atau SVG.',
            'logo.max' => 'Ukuran file logo maksimal 2 MB.',
            'favicon.extensions' => 'Favicon harus berformat ICO, PNG, SVG, WEBP, JPG, atau JPEG.',
            'favicon.max' => 'Ukuran file favicon maksimal 1 MB.',
        ];
    }
}
