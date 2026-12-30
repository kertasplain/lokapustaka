<?php

namespace App\Http\Requests;

use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RejectClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->isSuperadmin() || $user->isAdminBidangPerpustakaan() || $user->can('perpustakaan.verify'));
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest($this, ['catatan_reviewer']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catatan_reviewer' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_reviewer.required' => 'Alasan penolakan wajib diisi.',
            'catatan_reviewer.max' => 'Alasan penolakan maksimal 500 karakter.',
        ];
    }
}
