<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParkingTransaction extends Model
{
    protected $fillable = [
        'vehicle_id', 'slot_id', 'entry_user_id', 'exit_user_id',
        'entered_at', 'exited_at',
    ];

    protected function casts(): array
    {
        return [
            'entered_at' => 'datetime',
            'exited_at'  => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }

    public function entryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entry_user_id');
    }

    public function exitUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exit_user_id');
    }

    // Transaksi aktif = belum punya waktu keluar
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('exited_at');
    }

    public function isActive(): bool
    {
        return $this->exited_at === null;
    }

    // Mengubah menit menjadi teks: 45 -> "45 menit", 60 -> "1 jam", 229 -> "3 jam 49 menit"
    public static function formatDuration(int $menit): string
    {
        $menit = max(0, $menit);
        $jam   = intdiv($menit, 60);
        $sisa  = $menit % 60;

        if ($jam === 0) {
            return "{$sisa} menit";
        }

        return $sisa === 0 ? "{$jam} jam" : "{$jam} jam {$sisa} menit";
    }

    // Lama parkir. Untuk transaksi aktif dihitung sampai sekarang.
    protected function duration(): Attribute
    {
        return Attribute::get(fn () => self::formatDuration(
            (int) floor($this->entered_at->diffInMinutes($this->exited_at ?? now()))
        ));
    }
}
