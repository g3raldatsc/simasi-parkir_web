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

    // Lama parkir, misalnya "2 jam 10 menit". Untuk transaksi aktif dihitung sampai sekarang.
    protected function duration(): Attribute
    {
        return Attribute::get(function () {
            $menit = max(0, (int) floor($this->entered_at->diffInMinutes($this->exited_at ?? now())));
            $jam   = intdiv($menit, 60);

            return $jam > 0 ? "{$jam} jam " . ($menit % 60) . ' menit' : "{$menit} menit";
        });
    }
}
