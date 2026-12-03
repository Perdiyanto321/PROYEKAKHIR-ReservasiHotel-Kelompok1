<div
    x-data="{
        open: {{ $errors->deleteRoomType->any() ? 'true' : 'false' }},
        submitting: false,
        typeId: @js(old('room_type_id', '')),
        typeName: @js(old('room_type_name', '')),
        typeRate: @js(old('room_type_rate', '-')),
        typeCapacity: @js(old('room_type_capacity', '-')),
        actionUrl: @js(old('room_type_id') ? route('room-types.destroy', old('room_type_id')) : ''),
        openModal(detail) {
            this.typeId = detail.id;
            this.typeName = String(detail.name ?? '').trim();
            this.typeRate = detail.rate ?? '-';
            this.typeCapacity = detail.capacity ?? '-';
            this.actionUrl = detail.actionUrl;
            this.submitting = false;
            this.open = true;
            this.$nextTick(() => this.$refs.confirmDeleteTypeBtn?.focus());
        },
        closeModal() {
            if (this.submitting) return;
            this.open = false;
        }
    }"
    @open-delete-room-type.window="openModal($event.detail)"
    @keydown.escape.window="closeModal()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="delete-room-type-title"
>
    <!-- Backdrop Gelap -->
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closeModal()"
        style="background-color: rgba(12, 10, 9, 0.65); backdrop-filter: blur(4px);"
        class="fixed inset-0 bg-stone-950/60"
    ></div>

    <!-- Panel Modal -->
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-3 sm:scale-95"
        style="background-color: #FAF8F5;"
        class="relative w-full max-w-md rounded-2xl bg-[#FAF8F5] border border-stone-200 shadow-2xl overflow-hidden"
    >
        <!-- Header -->
        <div class="px-6 pt-6 pb-4 flex items-start gap-3.5">
            <div style="background-color: #FFE4E6;" class="w-11 h-11 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h3 id="delete-room-type-title" class="font-editorial text-2xl text-stone-900 leading-tight">
                    Hapus Tipe Kamar <span x-text="typeName"></span>?
                </h3>
                <p class="mt-1 text-xs text-stone-500">
                    Pastikan kategori kamar ini sudah tidak digunakan lagi.
                </p>
            </div>
            <button
                type="button"
                @click="closeModal()"
                class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-200/60 transition"
                aria-label="Tutup dialog"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form :action="actionUrl" method="POST" @submit="submitting = true" class="px-6 pb-6 space-y-4">
            @csrf
            @method('DELETE')

            <!-- Metadata agar modal tetap utuh jika validasi backend menolak -->
            <input type="hidden" name="room_type_id" :value="typeId">
            <input type="hidden" name="room_type_name" :value="typeName">
            <input type="hidden" name="room_type_rate" :value="typeRate">
            <input type="hidden" name="room_type_capacity" :value="typeCapacity">

            <!-- Pesan Error Validasi Backend -->
            @if ($errors->deleteRoomType->any())
                <div style="background-color: #FFF1F2;" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 leading-relaxed">
                    {{ $errors->deleteRoomType->first() }}
                </div>
            @endif

            <!-- Ringkasan Tipe Kamar yang Akan Dihapus -->
            <div style="background-color: #FFFFFF;" class="p-3.5 rounded-xl bg-white border border-stone-200/90 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-stone-500">Nama Kategori</span>
                    <span class="font-bold text-stone-900 text-right" x-text="typeName"></span>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="text-stone-500">Tarif per Malam</span>
                    <span class="font-semibold text-stone-800 tabular-nums" x-text="typeRate"></span>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="text-stone-500">Kapasitas Maksimal</span>
                    <span class="font-medium text-stone-800" x-text="typeCapacity"></span>
                </div>
            </div>

            <div style="background-color: #FFFBEB;" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed">
                Penghapusan bersifat permanen. Sistem otomatis menolak jika tipe kamar ini masih memiliki unit kamar atau riwayat reservasi.
            </div>

            <!-- Footer Aksi -->
            <div class="pt-1 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    @click="closeModal()"
                    :disabled="submitting"
                    class="px-4 py-2.5 rounded-xl border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-100 disabled:opacity-50 transition"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    x-ref="confirmDeleteTypeBtn"
                    :disabled="submitting"
                    style="background-color: #E11D48; color: #FFFFFF;"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white shadow-sm hover:bg-rose-700 disabled:opacity-60 disabled:cursor-not-allowed transition"
                >
                    <svg x-show="!submitting" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                    </svg>
                    <span x-text="submitting ? 'Menghapus...' : 'Ya, Hapus Permanen'"></span>
                </button>
            </div>
        </form>
    </div>
</div>