<?php

namespace App\Http\Requests\Superadmin;

use App\Support\SvgSanitizer;
use App\Support\Uppercase;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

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
            ['hero_title'],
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
            'logo' => [
                'nullable',
                'file',
                'extensions:png,jpg,jpeg,webp,svg',
                'max:2048',
                $this->svgSafetyRule(),
            ],
            'favicon' => [
                'nullable',
                'file',
                'extensions:ico,png,svg,webp,jpg,jpeg',
                'max:1024',
                $this->svgSafetyRule(),
            ],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
            'favicon_follow_logo' => ['nullable', 'boolean'],
            // Top Bar, Navigasi, Tombol Header & Footer
            'public_topbar_text' => ['nullable', 'string', 'max:200'],
            'public_topbar_wilayah' => ['nullable', 'string', 'max:120'],
            'public_nav_beranda' => ['nullable', 'string', 'max:60'],
            'public_nav_statistik' => ['nullable', 'string', 'max:60'],
            'public_nav_data_npp' => ['nullable', 'string', 'max:60'],
            'public_nav_kalender' => ['nullable', 'string', 'max:60'],
            'public_btn_masuk' => ['nullable', 'string', 'max:60'],
            'public_btn_daftar' => ['nullable', 'string', 'max:60'],
            'public_btn_dashboard' => ['nullable', 'string', 'max:60'],
            'public_footer_copyright' => ['nullable', 'string', 'max:200'],
            // Beranda Publik
            'public_hero_cta_google' => ['nullable', 'string', 'max:100'],
            'public_hero_cta_login' => ['nullable', 'string', 'max:100'],
            'public_hero_cta_directory' => ['nullable', 'string', 'max:100'],
            'public_search_title' => ['nullable', 'string', 'max:200'],
            'public_search_subtitle' => ['nullable', 'string', 'max:500'],
            'public_search_placeholder' => ['nullable', 'string', 'max:200'],
            'public_search_button' => ['nullable', 'string', 'max:60'],
            'public_feature_statistik_title' => ['nullable', 'string', 'max:150'],
            'public_feature_statistik_desc' => ['nullable', 'string', 'max:500'],
            'public_feature_statistik_cta' => ['nullable', 'string', 'max:80'],
            'public_feature_npp_title' => ['nullable', 'string', 'max:150'],
            'public_feature_npp_desc' => ['nullable', 'string', 'max:500'],
            'public_feature_npp_cta' => ['nullable', 'string', 'max:80'],
            'public_alur_title' => ['nullable', 'string', 'max:200'],
            'public_alur_subtitle' => ['nullable', 'string', 'max:500'],
            'public_alur_1_title' => ['nullable', 'string', 'max:150'],
            'public_alur_1_desc' => ['nullable', 'string', 'max:500'],
            'public_alur_2_title' => ['nullable', 'string', 'max:150'],
            'public_alur_2_desc' => ['nullable', 'string', 'max:500'],
            'public_alur_3_title' => ['nullable', 'string', 'max:150'],
            'public_alur_3_desc' => ['nullable', 'string', 'max:500'],
            // Halaman Statistik
            'public_statistik_badge' => ['nullable', 'string', 'max:150'],
            'public_statistik_title' => ['nullable', 'string', 'max:200'],
            'public_statistik_desc' => ['nullable', 'string', 'max:500'],
            'public_statistik_cta' => ['nullable', 'string', 'max:100'],
            'public_statistik_jenis_title' => ['nullable', 'string', 'max:150'],
            'public_statistik_jenis_desc' => ['nullable', 'string', 'max:500'],
            'public_statistik_akreditasi_title' => ['nullable', 'string', 'max:150'],
            'public_statistik_akreditasi_desc' => ['nullable', 'string', 'max:500'],
            'public_statistik_kecamatan_title' => ['nullable', 'string', 'max:150'],
            'public_statistik_kecamatan_desc' => ['nullable', 'string', 'max:500'],
            // Halaman Direktori Data NPP
            'public_npp_badge' => ['nullable', 'string', 'max:150'],
            'public_npp_title' => ['nullable', 'string', 'max:200'],
            'public_npp_desc' => ['nullable', 'string', 'max:500'],
            'public_npp_cta' => ['nullable', 'string', 'max:100'],
            'public_npp_search_placeholder' => ['nullable', 'string', 'max:200'],
            'public_npp_filter_hint' => ['nullable', 'string', 'max:500'],
            'public_npp_empty_text' => ['nullable', 'string', 'max:500'],
            // Halaman Calendar of Event Publik
            'public_event_badge' => ['nullable', 'string', 'max:150'],
            'public_event_title' => ['nullable', 'string', 'max:200'],
            'public_event_desc' => ['nullable', 'string', 'max:500'],
            'public_event_search_placeholder' => ['nullable', 'string', 'max:200'],
            'public_event_upcoming_title' => ['nullable', 'string', 'max:150'],
            'public_event_upcoming_desc' => ['nullable', 'string', 'max:500'],
            'public_event_empty_text' => ['nullable', 'string', 'max:500'],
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

    private function svgSafetyRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $value instanceof UploadedFile) {
                return;
            }

            $extension = strtolower($value->getClientOriginalExtension());
            $mime = strtolower((string) $value->getMimeType());
            if ($extension !== 'svg' && ! str_contains($mime, 'svg')) {
                return;
            }

            $content = @file_get_contents($value->getRealPath());
            if ($content === false || ! SvgSanitizer::isSafe($content)) {
                $fail('File SVG mengandung elemen atau skrip yang tidak aman.');
            }
        };
    }
}
