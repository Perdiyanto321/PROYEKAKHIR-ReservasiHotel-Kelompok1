<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RoomType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'base_price',
        'capacity',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'capacity' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (RoomType $roomType) {
            if (empty($roomType->slug) && ! empty($roomType->name)) {
                $roomType->slug = static::generateUniqueSlug($roomType->name);
            }
        });

        static::updating(function (RoomType $roomType) {
            if ((empty($roomType->slug) || $roomType->isDirty('name')) && ! $roomType->isDirty('slug')) {
                $roomType->slug = static::generateUniqueSlug($roomType->name, $roomType->id);
            }
        });
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'room-type';
        $slug = $baseSlug;
        $counter = 2;

        while (static::slugExists($slug, $ignoreId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    protected static function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        $query = method_exists(static::class, 'withTrashed')
            ? static::withTrashed()
            : static::query();

        return $query
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class);
    }

    /**
     * Total biaya tambahan per malam dari semua fasilitas tipe kamar ini.
     */
    public function getFacilitiesTotalAttribute(): float
    {
        return (float) $this->facilities->sum(fn ($facility) => (float) $facility->additional_price);
    }

    /**
     * Tarif per malam = tarif dasar + total biaya fasilitas.
     */
    public function getNightlyRateAttribute(): float
    {
        return (float) $this->base_price + $this->facilities_total;
    }

    public function getCoverUrlAttribute(): string
    {
        $raw = $this->image ?? $this->image_url ?? null;

        if ($raw) {
            if (Str::startsWith($raw, ['http://', 'https://', 'data:image/'])) {
                return $raw;
            }

            $path = str_replace('\\', '/', ltrim($raw, '/\\'));
            $path = preg_replace('#^public/#', '', $path);
            $encodedPath = implode('/', array_map('rawurlencode', explode('/', $path)));

            if (Str::startsWith($path, ['images/', 'storage/'])) {
                return asset($encodedPath);
            }

            return asset('storage/' . $encodedPath);
        }

        $typeName = strtolower($this->name ?? '');

        return match (true) {
            str_contains($typeName, 'suite') || str_contains($typeName, 'executive')
                => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=1200&q=80',
            str_contains($typeName, 'superior')
                => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?auto=format&fit=crop&w=1200&q=80',
            default
                => 'https://images.unsplash.com/photo-1618773928121-c32242e63f39?auto=format&fit=crop&w=1200&q=80',
        };
    }

    /**
     * Foto kartu kamar per tipe, diambil dari public/images/room-types.
     * Dipetakan lewat nama tipe; jika tidak cocok memakai foto default.
     */
    public static function photoUrlForName(?string $name): string
    {
        $typeName = strtolower($name ?? '');

        $file = match (true) {
            str_contains($typeName, 'deluxe') => 'Deluxe Garden View.png',
            str_contains($typeName, 'executive') || str_contains($typeName, 'suite') => 'Executive Svara.png',
            str_contains($typeName, 'superior') => 'Superior King Room.png',
            default => null,
        };

        if ($file === null) {
            return asset('images/rooms/svara-room.jpg');
        }

        return asset('images/room-types/' . rawurlencode($file));
    }

    public function getPhotoUrlAttribute(): string
    {
        if (! empty($this->image)) {
            return $this->cover_url;
        }

        return static::photoUrlForName($this->name);
    }

    public function getHasLocalImageAttribute(): bool
    {
        return ! empty($this->image) && ! Str::startsWith($this->image, ['http://', 'https://']);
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