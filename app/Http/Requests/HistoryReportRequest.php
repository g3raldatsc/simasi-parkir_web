<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HistoryReportRequest extends FormRequest
{
    // Bila filter tidak valid, kembali ke halaman laporan dengan filter bawaan
    protected $redirectRoute = 'reports.history';

    public function authorize(): bool
    {
        return true;   // pembatasan akses ditangani middleware auth
    }

    public function rules(): array
    {
        return [
            'from'   => ['nullable', 'date'],
            'to'     => ['nullable', 'date', Rule::when($this->filled('from'), 'after_or_equal:from')],
            'block'  => ['nullable', 'integer', 'exists:blocks,id'],
            'status' => ['nullable', Rule::in(['aktif', 'selesai'])],
            'q'      => ['nullable', 'string', 'max:15'],
        ];
    }

    public function messages(): array
    {
        return [
            'from.date'           => 'Tanggal awal tidak valid.',
            'to.date'             => 'Tanggal akhir tidak valid.',
            'to.after_or_equal'   => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'block.exists'        => 'Blok yang dipilih tidak ditemukan.',
            'status.in'           => 'Status yang dipilih tidak valid.',
            'q.max'               => 'Kata kunci plat maksimal 15 karakter.',
        ];
    }

    /**
     * Nilai filter yang dipakai. Bila tidak ada satu pun filter di alamat,
     * dipakai bawaan 7 hari terakhir. Filter yang sengaja dikosongkan berarti "semua".
     */
    public function filters(): array
    {
        $tanpaFilter = ! $this->hasAny(['from', 'to', 'block', 'status', 'q']);

        return [
            'from'   => $tanpaFilter ? now()->subDays(6)->toDateString() : ($this->input('from') ?: null),
            'to'     => $tanpaFilter ? now()->toDateString() : ($this->input('to') ?: null),
            'block'  => $this->filled('block') ? (int) $this->input('block') : null,
            'status' => $this->input('status') ?: null,
            'q'      => trim((string) $this->input('q')),
        ];
    }
}
