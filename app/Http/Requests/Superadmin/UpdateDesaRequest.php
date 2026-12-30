<?php

namespace App\Http\Requests\Superadmin;

use App\Models\Desa;
use App\Support\Uppercase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        Uppercase::applyToRequest($this, ['kode', 'nama']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Desa|null $desa */
        $desa = $this->route('desa');

        return [
            'kecamatan_id' => ['required', 'integer', Rule::exists('kecamatans', 'id')],
            'kode' => ['required', 'string', 'max:20', Rule::unique('desas', 'kode')->ignore($desa)],
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('desas', 'nama')
                    ->where(fn ($query) => $query->where('kecamatan_id', $this->input('kecamatan_id')))
                    ->ignore($desa),
            ],
            'tipe' => ['required', Rule::in(['desa', 'kelurahan'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return (new StoreDesaRequest)->messages();
    }
}
