<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;

class SearchPlateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // pencarian terbuka untuk umum
    }

    protected function prepareForValidation(): void
    {
        // "p 1234 xl" menjadi "P1234XL" sebelum divalidasi
        if (is_string($this->plat)) {
            $this->merge(['plat' => Vehicle::normalize($this->plat)]);
        }
    }

    public function rules(): array
    {
        return [
            'plat' => ['required', 'max:12', 'regex:' . Vehicle::PLATE_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'plat.required' => 'Nomor plat wajib diisi.',
            'plat.max'      => 'Nomor plat maksimal 12 karakter.',
            'plat.regex'    => 'Format nomor plat tidak valid. Contoh yang benar: B1234CD.',
        ];
    }
}
