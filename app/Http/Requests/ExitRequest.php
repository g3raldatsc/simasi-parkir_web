<?php

namespace App\Http\Requests;

use App\Models\ParkingTransaction;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ExitRequest extends FormRequest
{
    // Bila validasi gagal, kembali ke formulir keluar. Halaman ringkasan hanya menerima POST.
    protected $redirectRoute = 'parking.exit';

    public function authorize(): bool
    {
        return true;   // pembatasan akses ditangani middleware auth
    }

    protected function prepareForValidation(): void
    {
        // "p 1234 xl" menjadi "P1234XL" sebelum divalidasi
        if (is_string($this->plate_number)) {
            $this->merge(['plate_number' => Vehicle::normalize($this->plate_number)]);
        }
    }

    public function rules(): array
    {
        return [
            'plate_number' => ['required', 'max:12', 'regex:' . Vehicle::PLATE_PATTERN],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('plate_number')) {
                    return;
                }

                // Kendaraan hanya dapat dicatat keluar bila punya transaksi yang masih aktif
                $ada = ParkingTransaction::active()
                    ->whereHas('vehicle', fn ($q) => $q->where('plate_number', $this->input('plate_number')))
                    ->exists();

                if (! $ada) {
                    $validator->errors()->add(
                        'plate_number',
                        "Kendaraan {$this->input('plate_number')} tidak terdata di area parkir. Periksa kembali nomor plat."
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'plate_number.required' => 'Nomor plat wajib diisi.',
            'plate_number.max'      => 'Nomor plat maksimal 12 karakter.',
            'plate_number.regex'    => 'Format nomor plat tidak valid. Contoh yang benar: P1234XL.',
        ];
    }
}
