<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\RoomType;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
class RoomTypeController extends Controller
{
    public function index()
    {
        $roomTypes = RoomType::with('facilities')
            ->withCount('rooms')
            ->orderBy('base_price')
            ->get();

        return view('room-types.index', compact('roomTypes'));
    }

    public function create()
    {
        $facilities = Facility::orderBy('name')->get();

        return view('room-types.create', compact('facilities'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:room_types,name'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'capacity' => ['required', 'integer', 'min:1', 'max:5'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['exists:facilities,id'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->storeUploadedImage($request->file('image'));
        }

        $payload = [
            'name' => $validated['name'],
            'slug' => RoomType::generateUniqueSlug($validated['name']),
            'base_price' => $validated['base_price'],
            'capacity' => $validated['capacity'],
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
        ];

        try {
            $roomType = RoomType::create($payload);
        } catch (QueryException $e) {
            if ($this->isStringTruncationError($e)) {
                $payload['image'] = null;
                $roomType = RoomType::create($payload);
            } else {
                throw $e;
            }
        }

        $roomType->facilities()->sync($validated['facilities'] ?? []);

        return redirect()->route('room-types.index')
            ->with('success', 'Tipe kamar "' . $roomType->name . '" berhasil ditambahkan.');
    }

    public function show(RoomType $roomType)
    {
        return redirect()->route('room-types.edit', $roomType);
    }

    public function edit(RoomType $roomType)
    {
        $roomType->load('facilities');
        $facilities = Facility::orderBy('name')->get();

        return view('room-types.edit', compact('roomType', 'facilities'));
    }

    public function update(Request $request, RoomType $roomType)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('room_types', 'name')->ignore($roomType->id)],
            'base_price' => ['required', 'numeric', 'min:0'],
            'capacity' => ['required', 'integer', 'min:1', 'max:5'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['exists:facilities,id'],
        ]);

        $previousImage = $roomType->image;
        $imagePath = $previousImage;

        if ($request->boolean('remove_image') && $imagePath) {
            $this->deleteLocalImageIfNeeded($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            $this->deleteLocalImageIfNeeded($imagePath);
            $imagePath = $this->storeUploadedImage($request->file('image'));
        }

        $payload = [
            'name' => $validated['name'],
            'slug' => ($roomType->name !== $validated['name'] || empty($roomType->slug))
                ? RoomType::generateUniqueSlug($validated['name'], $roomType->id)
                : $roomType->slug,
            'base_price' => $validated['base_price'],
            'capacity' => $validated['capacity'],
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
        ];

        try {
            $roomType->update($payload);
        } catch (QueryException $e) {
            if ($this->isStringTruncationError($e)) {
                $payload['image'] = $previousImage;
                $roomType->update($payload);
            } else {
                throw $e;
            }
        }

        $roomType->facilities()->sync($validated['facilities'] ?? []);

        return redirect()->route('room-types.index')
            ->with('success', 'Perubahan tipe kamar "' . $roomType->name . '" berhasil disimpan.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        Gate::authorize('kelola-master-kamar');

        $typeName = $roomType->name;
        $imagePath = $roomType->image;

        DB::transaction(function () use ($roomType, $typeName) {
            $lockedType = RoomType::whereKey($roomType->id)->lockForUpdate()->firstOrFail();

            $roomsCount = $lockedType->rooms()->count();

            if ($roomsCount > 0) {
                throw ValidationException::withMessages([
                    'delete_room_type' => "Tipe kamar \"{$typeName}\" masih memiliki {$roomsCount} unit kamar terdaftar. Hapus atau pindahkan seluruh unit kamar tersebut terlebih dahulu.",
                ])->errorBag('deleteRoomType');
            }

            if (Schema::hasColumn('reservations', 'room_type_id')) {
                $reservationsCount = DB::table('reservations')
                    ->where('room_type_id', $lockedType->id)
                    ->count();

                if ($reservationsCount > 0) {
                    throw ValidationException::withMessages([
                        'delete_room_type' => "Tipe kamar \"{$typeName}\" masih tercatat pada {$reservationsCount} data reservasi sehingga tidak dapat dihapus demi keutuhan laporan.",
                    ])->errorBag('deleteRoomType');
                }
            }

            $lockedType->facilities()->detach();
            $lockedType->delete();
        });

        // Hapus file foto lokal khusus unggahan user (abaikan foto bawaan seeder & filesystem read-only)
        if (! empty($imagePath) && ! Str::startsWith($imagePath, ['http://', 'https://'])) {
            $defaultFiles = [
                'Deluxe Garden View.png',
                'Executive Svara.png',
                'Superior King Room.png',
            ];

            if (! in_array(basename($imagePath), $defaultFiles, true)) {
                try {
                    $fullPath = public_path(ltrim($imagePath, '/'));
                    if (File::exists($fullPath)) {
                        File::delete($fullPath);
                    }
                } catch (\Throwable) {
                    // Abaikan jika environment deployment bersifat read-only
                }
            }
        }

        return redirect()
            ->route('room-types.index')
            ->with('success', "Tipe kamar \"{$typeName}\" berhasil dihapus secara permanen.");
    }

    private function canUsePublicStorage(): bool
    {
        if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || env('VERCEL')) {
            return false;
        }

        return is_dir(storage_path('app')) && is_writable(storage_path('app'));
    }

    private function storeUploadedImage(UploadedFile $file): string
    {
        if ($this->canUsePublicStorage()) {
            return $file->store('room-types', 'public');
        }

        $rawBytes = file_get_contents($file->getRealPath());

        if (function_exists('imagecreatefromstring')) {
            $source = @imagecreatefromstring($rawBytes);

            if ($source !== false) {
                $origW = imagesx($source);
                $origH = imagesy($source);
                $maxW = 960;

                if ($origW > $maxW) {
                    $newW = $maxW;
                    $newH = (int) round(($origH / $origW) * $newW);
                } else {
                    $newW = $origW;
                    $newH = $origH;
                }

                $canvas = imagecreatetruecolor($newW, $newH);
                $white = imagecolorallocate($canvas, 255, 255, 255);
                imagefill($canvas, 0, 0, $white);
                imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                ob_start();
                imagejpeg($canvas, null, 75);
                $compressed = ob_get_clean();

                if ($compressed !== false) {
                    return 'data:image/jpeg;base64,' . base64_encode($compressed);
                }
            }
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode($rawBytes);
    }

    private function deleteLocalImageIfNeeded(?string $imagePath): void
    {
        if (! $imagePath || Str::startsWith($imagePath, ['http://', 'https://', 'data:image/', 'images/'])) {
            return;
        }

        if ($this->canUsePublicStorage()) {
            Storage::disk('public')->delete($imagePath);
        }
    }

    private function isStringTruncationError(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, '22001') || str_contains($message, 'value too long');
    }
}