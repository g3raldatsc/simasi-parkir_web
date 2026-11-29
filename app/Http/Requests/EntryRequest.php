<?php

namespace App\Http\Requests;

use App\Models\ParkingTransaction;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EntryRequest extends FormRequest
{
    // Bila validasi gagal, kembali ke formulir. Halaman rekomendasi hanya menerima POST,
    // jadi redirect balik otomatis ke sana akan menghasilkan error 405.
    protected $redirectRoute = 'parking.entry';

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
            // Wajib hanya saat konfirmasi. Pada tahap rekomendasi, kosong berarti "pilih otomatis".
            'slot_id' => [
                $this->routeIs('parking.entry.store') ? 'required' : 'nullable',
                'integer',
                'exists:slots,id',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('plate_number')) {
                    return;
                }

                $aktif = ParkingTransaction::active()
                    ->whereHas('vehicle', fn ($q) => $q->where('plate_number', $this->input('plate_number')))
                    ->with('slot.block')
                    ->first();

                if ($aktif) {
                    $validator->errors()->add(
                        'plate_number',
                        "Kendaraan {$this->input('plate_number')} sedang terparkir di {$aktif->slot->label}. Catat kendaraan keluar terlebih dahulu."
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
            'slot_id.required'      => 'Slot parkir wajib dipilih.',
            'slot_id.integer'       => 'Slot parkir tidak valid.',
            'slot_id.exists'        => 'Slot yang dipilih tidak ditemukan.',
        ];
    }
}
