@php
    $isEdit = isset($room);
    $typesPayload = $roomTypes->mapWithKeys(fn ($t) => [
        $t->id => [
            'name' => $t->name,
            'base_price' => (float) $t->base_price,
            'facilities' => $t->facilities
                ->map(fn ($f) => ['name' => $f->name, 'price' => (float) $f->additional_price])
                ->values()
                ->all(),
            'facilities_total' => (float) $t->facilities_total,
            'rate' => (float) $t->nightly_rate,
            'capacity' => $t->capacity,
            'cover' => $t->photo_url,
        ],
    ]);
    // Unit yang sedang in-house (terisi) dikelola otomatis lewat check-in/check-out.
    $isOccupied = $isEdit && $room->status === 'terisi';
    $initialStatus = old('status', $isEdit ? ($isOccupied ? '' : $room->status) : 'tersedia');
    $defaultTypeId = (string) old('room_type_id', $isEdit ? $room->room_type_id : ($roomTypes->first()?->id ?? ''));
    $initialFloor = max(1, min(10, (int) old('floor', $isEdit ? $room->floor : 1)));
    $initialRoomNumber = (string) old('room_number', $isEdit ? $room->room_number : (string) $initialFloor);
@endphp

<div x-data="{
        roomNumber: @js($initialRoomNumber),
        floor: {{ $initialFloor }},
        prevFloor: {{ $initialFloor }},
        status: @js($initialStatus),
        statusLabels: { tersedia: 'Tersedia', maintenance: 'Maintenance' },
        occupiedLabel: @js($isOccupied ? 'Terisi (In-House)' : '—'),
        fmt(n) { return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID'); },
        get statusLabel() {
            return this.status ? (this.statusLabels[this.status] || this.status) : this.occupiedLabel;
        },
        get expectedLength() {
            return Number(this.floor) === 10 ? 4 : 3;
        },
        get exampleNumber() {
            return String(this.floor) + '01';
        },
        get isRoomNumberValid() {
            const pattern = new RegExp('^' + this.floor + '(0[1-9]|[1-9]\\d)$');
            return pattern.test(String(this.roomNumber || '').trim());
        },
        onFloorChange() {
            const newPrefix = String(this.floor);
            const oldPrefix = String(this.prevFloor);
            const current = String(this.roomNumber || '').replace(/\D/g, '');

            if (current === '') {
                this.roomNumber = newPrefix;
            } else if (current.startsWith(oldPrefix)) {
                const suffix = current.slice(oldPrefix.length, oldPrefix.length + 2);
                this.roomNumber = newPrefix + suffix;
            } else {
                this.roomNumber = newPrefix + current.slice(-2);
            }

            this.prevFloor = Number(this.floor);
        },
        sanitizeRoomNumber() {
            const prefix = String(this.floor);
            let digits = String(this.roomNumber || '').replace(/\D/g, '');

            if (digits !== '') {
                if (!prefix.startsWith(digits) && !digits.startsWith(prefix)) {
                    digits = prefix + digits;
                }
                digits = digits.slice(0, this.expectedLength);
            }

            this.roomNumber = digits;
        },
        typeId: @js($defaultTypeId),
        types: @js($typesPayload),
        get activeType() {
            return this.types[this.typeId] || {
                name: 'Pilih Tipe Kamar',
                base_price: 0,
                facilities: [],
                facilities_total: 0,
                rate: 0,
                capacity: 2,
                cover: '{{ asset('images/rooms/svara-room.jpg') }}'
            };
        }
     }"
     class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

    <!-- KOLOM KIRI: Form Unit Kamar (6 Kolom) -->
    <div class="lg:col-span-6 svara-card p-6 sm:p-7 space-y-5">
        <div class="pb-4 border-b border-stone-100">
            <h2 class="text-base font-semibold text-stone-900">
                {{ $isEdit ? 'Perbarui Informasi Unit Kamar' : 'Registrasi Unit Kamar Baru' }}
            </h2>
            <p class="text-xs text-stone-500 mt-0.5">Tetapkan nomor pintu unik, lokasi lantai (maks. Lantai 10), kategori kamar, dan status awal unit.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="floor" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1.5">Lokasi Lantai</label>
                <select id="floor"
                        name="floor"
                        x-model.number="floor"
                        @change="onFloorChange()"
                        required
                        class="w-full rounded-lg border-stone-300 text-sm tabular-nums focus:border-amber-800 focus:ring-amber-800">
                    @for($f = 1; $f <= 10; $f++)
                        <option value="{{ $f }}">Lantai {{ $f }}</option>
                    @endfor
                </select>
                @error('floor')
                    <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="room_number" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1.5">Nomor Kamar</label>
                <input type="text"
                       id="room_number"
                       name="room_number"
                       x-model="roomNumber"
                       @input="sanitizeRoomNumber()"
                       :maxlength="expectedLength"
                       inputmode="numeric"
                       required
                       :placeholder="'Contoh: ' + exampleNumber"
                       class="w-full rounded-lg border-stone-300 font-mono text-sm focus:border-amber-800 focus:ring-amber-800">
                <p class="mt-1 text-[11px]"
                   :class="isRoomNumberValid ? 'text-emerald-700' : 'text-stone-400'"
                   x-text="Number(floor) === 10
                        ? 'Format Lantai 10: 4 digit diawali 10 (1001–1099)'
                        : 'Format Lantai ' + floor + ': 3 digit diawali ' + floor + ' (' + floor + '01–' + floor + '99)'">
                </p>
                @error('room_number')
                    <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="room_type_id" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1.5">Tipe Kamar & Tarif</label>
            <select id="room_type_id"
                    name="room_type_id"
                    x-model="typeId"
                    required
                    class="w-full rounded-lg border-stone-300 text-sm focus:border-amber-800 focus:ring-amber-800">
                @foreach($roomTypes as $type)
                    <option value="{{ $type->id }}">
                        {{ $type->name }} — Rp {{ number_format($type->nightly_rate, 0, ',', '.') }} / malam (Maks. {{ $type->capacity }} Tamu)
                    </option>
                @endforeach
            </select>
            <p class="mt-1.5 text-[11px] text-stone-400">Tarif per malam = tarif dasar tipe kamar + biaya tambahan fasilitasnya (rincian di panel kanan).</p>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-2">Status Operasional Unit</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach(['tersedia' => 'Tersedia (Siap Huni)', 'maintenance' => 'Maintenance'] as $val => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="{{ $val }}" x-model="status" class="peer sr-only">
                        <div class="px-3.5 py-2.5 rounded-xl border border-stone-200 bg-stone-50/50 text-xs font-medium text-stone-700 peer-checked:border-amber-800 peer-checked:bg-amber-50/70 peer-checked:text-amber-950 peer-checked:font-semibold transition text-center">
                            {{ $label }}
                        </div>
                    </label>
                @endforeach
            </div>
            @if($isOccupied)
                <p class="mt-2 text-[11px] text-amber-800">Unit ini sedang terisi (in-house). Status dikelola otomatis lewat check-in/check-out; pilih Tersedia atau Maintenance hanya jika ingin mengubahnya secara manual.</p>
            @elseif(! $isEdit)
                <p class="mt-2 text-[11px] text-stone-400">Unit baru otomatis berstatus Tersedia. Status Terisi diatur otomatis saat tamu check-in.</p>
            @endif
        </div>

        @if(\Illuminate\Support\Facades\Schema::hasColumn('rooms', 'notes'))
            <div>
                <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1.5">Catatan Internal Unit (Opsional)</label>
                <textarea id="notes"
                          name="notes"
                          rows="2"
                          placeholder="Contoh: Dekat lift timur, menghadap taman utama..."
                          class="w-full rounded-lg border-stone-300 text-sm focus:border-amber-800 focus:ring-amber-800">{{ old('notes', $isEdit ? $room->notes : '') }}</textarea>
            </div>
        @endif

        <div class="pt-5 border-t border-stone-200 flex items-center justify-end gap-3">
            <a href="{{ route('rooms.index') }}"
               class="px-4 py-2.5 rounded-lg border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-100 transition">
                Batal
            </a>
            <button type="submit"
                    class="px-5 py-2.5 rounded-lg bg-amber-800 text-white text-xs font-semibold hover:bg-amber-900 transition">
                {{ $isEdit ? 'Simpan Perubahan Unit' : 'Simpan Unit Kamar' }}
            </button>
        </div>
    </div>

    <!-- KOLOM KANAN: Live Preview Kartu Unit (6 Kolom) -->
    <div class="lg:col-span-6 svara-card overflow-hidden flex flex-col">
        <div class="relative flex-1 min-h-[16rem] bg-stone-200 overflow-hidden">
            <img :src="activeType.cover"
                 alt="Pratinjau Tipe Kamar"
                 class="absolute inset-0 w-full h-full object-cover transition-all duration-300">
            <div class="absolute inset-0 bg-gradient-to-t from-stone-950/75 via-stone-950/15 to-transparent"></div>

            <div class="absolute top-3 left-3">
                <span class="px-2.5 py-1 rounded-md bg-stone-950/75 backdrop-blur-xs text-amber-200 font-mono text-xs font-semibold border border-white/10"
                      x-text="'Kamar ' + (roomNumber || '---')">
                </span>
            </div>

            <div class="absolute bottom-3.5 left-4 right-4 flex items-end justify-between text-white">
                <div>
                    <p class="text-[10px] uppercase tracking-widest text-stone-300" x-text="'Lantai ' + (floor || 1)"></p>
                    <h4 class="font-editorial text-2xl text-amber-50 leading-tight mt-0.5" x-text="activeType.name"></h4>
                </div>
                <div class="text-right tabular-nums">
                    <p class="text-sm font-bold text-white" x-text="fmt(activeType.rate)"></p>
                    <p class="text-[10px] text-stone-300">/ malam</p>
                </div>
            </div>
        </div>

        <div class="p-5 flex items-center justify-between text-xs text-stone-600">
            <span>Kapasitas: <strong class="text-stone-900" x-text="'Maks. ' + activeType.capacity + ' Tamu'"></strong></span>
            <span class="uppercase font-semibold tracking-wider text-amber-900" x-text="statusLabel"></span>
        </div>

        <div class="px-5 pb-5">
            <div class="p-4 rounded-xl bg-stone-50 border border-stone-200/90 space-y-2 text-xs tabular-nums">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Rincian Tarif / Malam</p>
                <div class="flex items-center justify-between text-stone-600">
                    <span>Tarif dasar tipe kamar</span>
                    <span class="font-medium text-stone-900" x-text="fmt(activeType.base_price)"></span>
                </div>
                <template x-for="fac in activeType.facilities.filter(f => f.price > 0)" :key="fac.name">
                    <div class="flex items-center justify-between text-stone-600">
                        <span x-text="'+ ' + fac.name"></span>
                        <span class="font-medium text-stone-900" x-text="fmt(fac.price)"></span>
                    </div>
                </template>
                <div x-show="activeType.facilities.filter(f => f.price > 0).length === 0" class="text-stone-400">Fasilitas tanpa biaya tambahan.</div>
                <div class="pt-2 border-t border-stone-200 flex items-baseline justify-between">
                    <span class="font-semibold text-stone-800">Tarif per malam</span>
                    <span class="text-base font-bold text-amber-900" x-text="fmt(activeType.rate)"></span>
                </div>
            </div>
        </div>
    </div>
</div>