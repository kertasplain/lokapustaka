<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TestGowaNotificationRequest extends FormRequest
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
            'test_phone' => ['nullable', 'string', 'max:100'],
            'test_message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'test_phone.max' => 'Nomor WhatsApp / ID grup tujuan maksimal 100 karakter.',
            'test_message.max' => 'Pesan uji coba maksimal 1000 karakter.',
        ];
    }
}
