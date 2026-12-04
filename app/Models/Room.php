<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_type_id',
        'room_number',
        'floor',
        'status',
        'notes',
    ];

    protected $attributes = [
        'status' => 'tersedia',
    ];

    protected function casts(): array
    {
        return [
            'floor' => 'integer',
        ];
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('status', 'tersedia');
    }

    public function getNightlyRateAttribute(): float
    {
        return (float) ($this->roomType?->nightly_rate ?? 0);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function syncStatusFromReservations(): void
    {
        if ($this->status === 'maintenance') {
            return;
        }

        $hasCheckedIn = $this->reservations()
            ->where('status', 'checked_in')
            ->exists();

        $targetStatus = $hasCheckedIn ? 'terisi' : 'tersedia';

        if ($this->status !== $targetStatus) {
            $this->update(['status' => $targetStatus]);
        }
    }
}