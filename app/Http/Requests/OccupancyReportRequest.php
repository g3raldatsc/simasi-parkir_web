<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OccupancyReportRequest extends FormRequest
{
    // Bila filter tidak valid, kembali ke halaman laporan dengan filter bawaan
    protected $redirectRoute = 'reports.occupancy';

    public function authorize(): bool
    {
        return true;   // pembatasan akses ditangani middleware auth dan role:admin
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', Rule::when($this->filled('from'), 'after_or_equal:from')],
        ];
    }

    public function messages(): array
    {
        return [
            'from.date'         => 'Tanggal awal tidak valid.',
            'to.date'           => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }

    /**
     * Bila tidak ada filter di alamat, dipakai bawaan 7 hari terakhir.
     * Filter yang sengaja dikosongkan berarti "semua waktu".
     */
    public function filters(): array
    {
        $tanpaFilter = ! $this->hasAny(['from', 'to']);

        return [
            'from' => $tanpaFilter ? now()->subDays(6)->toDateString() : ($this->input('from') ?: null),
            'to'   => $tanpaFilter ? now()->toDateString() : ($this->input('to') ?: null),
        ];
    }
}
