<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $rawCounts = Room::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            'all' => $rawCounts->sum(),
            'tersedia' => $rawCounts->get('tersedia', 0),
            'terisi' => $rawCounts->get('terisi', 0),
            'maintenance' => $rawCounts->get('maintenance', 0),
        ];

        $rooms = Room::with([
                'roomType.facilities',
                'reservations' => fn ($q) => $q
                    ->whereIn('status', ['checked_in', 'confirmed'])
                    ->with('user')
                    ->orderBy('check_in_date'),
            ])
            ->when($request->filled('cari'), fn ($q) => $q->where('room_number', 'like', '%' . $request->cari . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('room_type_id'), fn ($q) => $q->where('room_type_id', $request->room_type_id))
            ->when($request->filled('floor'), fn ($q) => $q->where('floor', $request->floor))
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        $roomTypes = RoomType::with('facilities')->orderBy('base_price')->get();
        $floors = Room::select('floor')->distinct()->orderBy('floor')->pluck('floor');

        return view('rooms.index', compact('rooms', 'statusCounts', 'roomTypes', 'floors'));
    }

    public function create()
    {
        $roomTypes = RoomType::with('facilities')->orderBy('base_price')->get();

        return view('rooms.create', compact('roomTypes'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateRoomRequest($request);

        $payload = [
            'room_number' => $validated['room_number'],
            'room_type_id' => $validated['room_type_id'],
            'floor' => $validated['floor'],
            // Unit baru tidak boleh langsung "terisi"; status itu diatur otomatis saat check-in.
            'status' => $validated['status'] ?? 'tersedia',
        ];

        if (Schema::hasColumn('rooms', 'notes')) {
            $payload['notes'] = $validated['notes'] ?? null;
        }

        $room = Room::create($payload);

        return redirect()->route('rooms.index')
            ->with('success', 'Unit Kamar ' . $room->room_number . ' berhasil ditambahkan.');
    }

    public function show(Room $room)
    {
        $room->load([
            'roomType.facilities',
            'reservations' => fn ($q) => $q->with('user')->latest()->take(12),
        ]);

        $activeReservation = $room->reservations->firstWhere('status', 'checked_in');
        $upcomingReservation = $room->reservations
            ->where('status', 'confirmed')
            ->sortBy('check_in_date')
            ->first();

        return view('rooms.show', compact('room', 'activeReservation', 'upcomingReservation'));
    }

    public function edit(Room $room)
    {
        $roomTypes = RoomType::with('facilities')->orderBy('base_price')->get();

        return view('rooms.edit', compact('room', 'roomTypes'));
    }

    public function update(Request $request, Room $room)
    {
        $validated = $this->validateRoomRequest($request, $room);

        $payload = [
            'room_number' => $validated['room_number'],
            'room_type_id' => $validated['room_type_id'],
            'floor' => $validated['floor'],
            // Jika kosong (mis. unit sedang in-house), status lama dipertahankan.
            'status' => $validated['status'] ?? $room->status,
        ];

        if (Schema::hasColumn('rooms', 'notes')) {
            $payload['notes'] = $validated['notes'] ?? $room->notes;
        }

        $room->update($payload);

        if ($request->boolean('quick_status')) {
            return back()->with('success', 'Status Kamar ' . $room->room_number . ' diperbarui menjadi ' . strtoupper($room->status) . '.');
        }

        return redirect()->route('rooms.index')
            ->with('success', 'Data Kamar ' . $room->room_number . ' berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        Gate::authorize('kelola-master-kamar');

        $roomNumber = trim((string) ($room->room_number ?? $room->number));

        DB::transaction(function () use ($room, $roomNumber) {
            $lockedRoom = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();

            if ($lockedRoom->status === 'terisi') {
                throw ValidationException::withMessages([
                    'delete_room' => "Kamar {$roomNumber} sedang terisi tamu. Lakukan check-out terlebih dahulu sebelum menghapus unit.",
                ])->errorBag('deleteRoom');
            }

            $activeReservationsCount = $lockedRoom->reservations()
                ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                ->count();

            if ($activeReservationsCount > 0) {
                throw ValidationException::withMessages([
                    'delete_room' => "Kamar {$roomNumber} masih memiliki {$activeReservationsCount} reservasi aktif/mendatang. Batalkan atau pindahkan reservasi tersebut terlebih dahulu.",
                ])->errorBag('deleteRoom');
            }

            $totalHistoryCount = $lockedRoom->reservations()->count();

            if ($totalHistoryCount > 0) {
                throw ValidationException::withMessages([
                    'delete_room' => "Kamar {$roomNumber} memiliki {$totalHistoryCount} riwayat transaksi dan tidak dapat dihapus permanen demi keutuhan laporan. Ubah status unit menjadi Maintenance jika kamar tidak beroperasi.",
                ])->errorBag('deleteRoom');
            }

            $lockedRoom->delete();
        });

        return redirect()
            ->route('rooms.index')
            ->with('success', "Unit Kamar {$roomNumber} berhasil dihapus secara permanen.");
    }

    private function validateRoomRequest(Request $request, ?Room $room = null): array
    {
        $floor = (int) $request->input('floor');

        return $request->validate([
            'floor' => ['required', 'integer', 'min:1', 'max:10'],
            'room_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('rooms', 'room_number')->ignore($room?->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($floor) {
                    if ($floor < 1 || $floor > 10) {
                        return;
                    }

                    $prefix = (string) $floor;
                    $number = trim((string) $value);

                    // Lantai 1-9: 3 digit (101-999), Lantai 10: 4 digit (1001-1099)
                    if (! preg_match('/^' . preg_quote($prefix, '/') . '(0[1-9]|[1-9]\d)$/', $number)) {
                        if ($floor === 10) {
                            $fail('Nomor kamar untuk Lantai 10 harus 4 digit dengan awalan 10 (contoh: 1001–1099).');
                        } else {
                            $fail("Nomor kamar untuk Lantai {$floor} harus 3 digit dengan awalan {$prefix} (contoh: {$prefix}01–{$prefix}99).");
                        }
                    }
                },
            ],
            'room_type_id' => ['required', 'exists:room_types,id'],
            'status' => ['nullable', 'in:tersedia,maintenance'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'floor.min' => 'Lokasi lantai minimal Lantai 1.',
            'floor.max' => 'Lokasi lantai maksimal sampai Lantai 10.',
            'room_number.unique' => 'Nomor kamar tersebut sudah terdaftar pada unit lain.',
            'status.in' => 'Status unit kamar hanya boleh Tersedia atau Maintenance.',
        ]);
    }
}