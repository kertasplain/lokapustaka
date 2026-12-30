<?php

namespace App\Http\Requests;

use App\Models\CalendarEvent;
use App\Support\Uppercase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalendarEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageEvents();
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest($this, [
            'judul',
            'kategori',
            'deskripsi',
            'lokasi',
            'penyelenggara',
        ]);

        $nullable = ['deskripsi', 'penyelenggara', 'tanggal_selesai', 'waktu_mulai', 'waktu_selesai'];
        $merged = [];

        foreach ($nullable as $field) {
            if ($this->has($field) && trim((string) $this->input($field)) === '') {
                $merged[$field] = null;
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'kategori' => ['required', 'string', Rule::in(CalendarEvent::KATEGORI_OPTIONS)],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'lokasi' => ['required', 'string', 'max:255'],
            'penyelenggara' => ['nullable', 'string', 'max:200'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'waktu_mulai' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'waktu_selesai' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'is_published' => ['sometimes', 'boolean'],
            'send_notification' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul kegiatan wajib diisi.',
            'kategori.required' => 'Kategori kegiatan wajib dipilih.',
            'kategori.in' => 'Kategori kegiatan tidak valid.',
            'lokasi.required' => 'Lokasi kegiatan wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'waktu_mulai.regex' => 'Format jam mulai harus HH:MM (contoh: 09:00).',
            'waktu_selesai.regex' => 'Format jam selesai harus HH:MM (contoh: 12:00).',
        ];
    }
}
