<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'booking_code',
        'room_id',
        'check_in_date',
        'check_out_date',
        'total_nights',
        'total_price',
        'status',
        'payment_status',
        'midtrans_order_id',
        'snap_token',
        'payment_type',
        'paid_at',
        'special_requests',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'total_nights' => 'integer',
            'total_price' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public static function autoCheckoutExpired(): int
    {
        return Cache::lock('reservations:auto-checkout', 10)->get(function () {
            return DB::transaction(function () {
                $now = now();
                $today = $now->toDateString();
                $isPastCheckoutHour = $now->format('H:i') >= '12:00';

                // 1. Proses check-out otomatis untuk reservasi yang melewati batas waktu
                $updatedCount = self::query()
                    ->where('status', 'checked_in')
                    ->where(function ($query) use ($today, $isPastCheckoutHour) {
                        $query->whereDate('check_out_date', '<', $today);

                        if ($isPastCheckoutHour) {
                            $query->orWhereDate('check_out_date', '=', $today);
                        }
                    })
                    ->update([
                        'status' => 'checked_out',
                        'updated_at' => $now,
                    ]);

                // 2. Sinkronisasi status fisik kamar:
                // Semua kamar 'occupied' yang tidak lagi punya reservasi aktif 'checked_in' dikembalikan ke 'available'
                $activeCheckedInRoomIds = self::query()
                    ->where('status', 'checked_in')
                    ->pluck('room_id')
                    ->unique();

                $roomsToRelease = Room::query()->where('status', 'occupied');

                if ($activeCheckedInRoomIds->isNotEmpty()) {
                    $roomsToRelease->whereNotIn('id', $activeCheckedInRoomIds);
                }

                $roomsToRelease->update([
                    'status' => 'available',
                    'updated_at' => $now,
                ]);

                return $updatedCount;
            });
        }) ?? 0;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}