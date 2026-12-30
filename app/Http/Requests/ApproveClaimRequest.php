<?php

namespace App\Http\Requests;

use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ApproveClaimRequest extends FormRequest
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
            'catatan_reviewer' => ['nullable', 'string', 'max:500'],
        ];
    }
}
