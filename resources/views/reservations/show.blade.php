@extends('layouts.app')
@section('title', 'Detail Reservasi ' . $reservation->booking_code)
@section('header', 'Detail Reservasi #' . $reservation->booking_code)

@section('content')
@php
$room = $reservation->room;
$roomType = $room->roomType;

// Resolusi gambar kamar (dari DB jika tersedia, atau fallback kurasi sesuai tipe kamar)
$rawImage = $roomType->image_url ?? $roomType->image ?? null;
if ($rawImage) {
    $roomImage = \Illuminate\Support\Str::startsWith($rawImage, ['http://', 'https://'])
        ? $rawImage
        : asset('storage/' . ltrim($rawImage, '/'));
} else {
    $typeName = strtolower($roomType->name);
    $roomImage = match (true) {
        str_contains($typeName, 'suite') || str_contains($typeName, 'executive')
            => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=1200&q=80',
        str_contains($typeName, 'superior')
            => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?auto=format&fit=crop&w=1200&q=80',
        default
            => 'https://images.unsplash.com/photo-1618773928121-c32242e63f39?auto=format&fit=crop&w=1200&q=80',
    };
}

// Tahapan progres reservasi
$steps = [
    'pending' => ['step' => 1, 'label' => 'Menunggu Konfirmasi'],
    'confirmed' => ['step' => 2, 'label' => 'Terkonfirmasi'],
    'checked_in' => ['step' => 3, 'label' => 'Checked-In'],
    'checked_out' => ['step' => 4, 'label' => 'Checked-Out'],
];
$currentStep = $steps[$reservation->status]['step'] ?? 0;

$paymentStatus = $reservation->payment_status ?? 'unpaid';
$isPaid = $paymentStatus === 'paid';
$paymentBadge = match ($paymentStatus) {
    'paid' => ['label' => 'Lunas (Paid)', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
    'pending' => ['label' => 'Menunggu Pembayaran', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
    'expired' => ['label' => 'Kedaluwarsa', 'class' => 'bg-stone-100 text-stone-700 border-stone-300'],
    'failed' => ['label' => 'Pembayaran Gagal', 'class' => 'bg-rose-50 text-rose-800 border-rose-200'],
    default => ['label' => 'Belum Dibayar', 'class' => 'bg-stone-100 text-stone-700 border-stone-200'],
};
@endphp

<div x-data="{ modalOpen: false, modalAction: null }" @keydown.escape.window="modalOpen = false">
    <!-- Navigasi Kembali -->
    <div class="mb-5 flex items-center justify-between gap-4">
        <a href="{{ route('reservations.index') }}"
            class="inline-flex items-center gap-2 text-xs font-semibold text-stone-600 hover:text-stone-900 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            <span>Kembali ke Daftar Reservasi</span>
        </a>

        <span class="text-xs text-stone-400 tabular-nums">
            Dibuat {{ $reservation->created_at->format('d M Y, H:i') }}
        </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- KOLOM KIRI: Kartu Folio & Rincian Reservasi (7 Kolom) -->
        <div class="lg:col-span-7 bg-white border border-stone-200 rounded-2xl overflow-hidden">
            <!-- Header Kode Pemesanan & Status -->
            <div class="p-6 sm:p-7 border-b border-stone-200 flex flex-wrap items-start justify-between gap-4 bg-stone-50/40">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">Kode Pemesanan</p>
                    <div class="mt-1.5 flex items-center gap-3">
                        <h2 class="font-mono text-2xl sm:text-3xl font-bold tracking-tight text-stone-900">
                            {{ $reservation->booking_code }}
                        </h2>
                    </div>
                    <p class="mt-1.5 text-xs text-stone-500">
                        Dipesan oleh <span class="font-semibold text-stone-800">{{ $reservation->user->name }}</span>
                        &bull; {{ $reservation->user->email }}
                    </p>
                </div>

                <x-status-badge :status="$reservation->status" class="px-3 py-1.5 text-xs" />
            </div>

            <!-- Stepper Status Perjalanan Menginap -->
            <div class="px-6 sm:px-7 py-4 border-b border-stone-200 bg-white">
                @if($reservation->status === 'cancelled')
                <div class="flex items-center gap-2.5 text-xs text-rose-800 bg-rose-50/70 border border-rose-200/80 rounded-xl px-4 py-3">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="15" y1="9" x2="9" y2="15" />
                        <line x1="9" y1="9" x2="15" y2="15" />
                    </svg>
                    <span>Reservasi ini telah <strong>dibatalkan</strong> dan unit kamar telah dikembalikan ke status tersedia.</span>
                </div>
                @else
                <div class="grid grid-cols-4 gap-2">
                    @foreach($steps as $key => $info)
                    @php
                    $isDone = $currentStep >= $info['step'];
                    $isCurrent = $currentStep === $info['step'];
                    @endphp
                    <div>
                        <div class="h-1.5 rounded-full transition-colors {{ $isDone ? 'bg-amber-800' : 'bg-stone-200' }}"></div>
                        <p class="mt-2 text-[11px] leading-tight {{ $isCurrent ? 'font-semibold text-stone-900' : ($isDone ? 'font-medium text-stone-600' : 'text-stone-400') }}">
                            {{ $info['label'] }}
                        </p>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            <!-- Jadwal Check-In & Check-Out -->
            <div class="p-6 sm:p-7 space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-stone-50/80 border border-stone-200/80">
                        <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-stone-400">
                            <svg class="w-3.5 h-3.5 text-amber-800" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                <path d="M16 2v4M8 2v4M3 10h18" />
                            </svg>
                            <span>Jadwal Check-In</span>
                        </div>
                        <p class="mt-2 text-base font-bold text-stone-900 tabular-nums">
                            {{ $reservation->check_in_date->translatedFormat('d F Y') }}
                        </p>
                        <p class="mt-0.5 text-xs text-stone-500">Mulai pukul 14:00 WIB</p>
                    </div>

                    <div class="p-4 rounded-xl bg-stone-50/80 border border-stone-200/80">
                        <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-stone-400">
                            <svg class="w-3.5 h-3.5 text-amber-800" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                <path d="M16 2v4M8 2v4M3 10h18" />
                            </svg>
                            <span>Jadwal Check-Out</span>
                        </div>
                        <p class="mt-2 text-base font-bold text-stone-900 tabular-nums">
                            {{ $reservation->check_out_date->translatedFormat('d F Y') }}
                        </p>
                        <p class="mt-0.5 text-xs text-stone-500">Maksimal pukul 12:00 WIB</p>
                    </div>
                </div>

                <!-- Permintaan Khusus -->
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-2">Permintaan Khusus Tamu</p>
                    @if($reservation->special_requests)
                    <div class="p-4 rounded-xl bg-amber-50/40 border border-amber-200/80 text-sm text-stone-800 flex items-start gap-3">
                        <svg class="w-4 h-4 text-amber-800 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h6m-6 8l4-4h6a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2h2v4z" />
                        </svg>
                        <p class="leading-relaxed">{{ $reservation->special_requests }}</p>
                    </div>
                    @else
                    <p class="text-sm text-stone-400 italic">Tidak ada catatan permintaan khusus untuk reservasi ini.</p>
                    @endif
                </div>

                <!-- Rincian Folio Pembayaran -->
                <div class="pt-5 border-t border-stone-200">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-3">Rincian Biaya Menginap</p>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between text-stone-600 tabular-nums">
                            <span>Rp {{ number_format($reservation->total_nights > 0 ? $reservation->total_price / $reservation->total_nights : $roomType->nightly_rate, 0, ',', '.') }} &times; {{ $reservation->total_nights }} malam ({{ $roomType->name }})</span>
                            <span class="font-medium text-stone-900">Rp {{ number_format($reservation->total_price, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-stone-500 text-xs">
                            <span>Pajak & Biaya Layanan Hotel</span>
                            <span>Sudah Termasuk</span>
                        </div>
                        <div class="pt-3 border-t border-dashed border-stone-200 flex items-baseline justify-between">
                            <span class="text-sm font-semibold text-stone-900">Total Pembayaran</span>
                            <span class="text-2xl font-bold text-amber-900 tabular-nums">
                                Rp {{ number_format($reservation->total_price, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Kartu Status & Aksi Pembayaran Midtrans -->
                    <div id="midtrans-payment-box"
                        class="mt-5 p-4 rounded-xl border {{ $paymentStatus === 'paid' ? 'bg-emerald-50/50 border-emerald-200/80' : 'bg-stone-50/90 border-stone-200' }}">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Status Pembayaran</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $paymentBadge['class'] }}">
                                        {{ $paymentBadge['label'] }}
                                    </span>
                                </div>

                                @if($paymentStatus === 'paid')
                                <p class="mt-1.5 text-xs text-emerald-900">
                                    Dibayar lunas
                                    @if($reservation->payment_type)
                                        via <span class="font-semibold uppercase">{{ str_replace('_', ' ', $reservation->payment_type) }}</span>
                                    @endif
                                    @if($reservation->paid_at)
                                        pada {{ $reservation->paid_at->format('d M Y, H:i') }} WIB
                                    @endif
                                </p>
                                @elseif($reservation->status === 'cancelled')
                                <p class="mt-1.5 text-xs text-stone-500">
                                    Pembayaran dinonaktifkan karena reservasi telah dibatalkan.
                                </p>
                                @else
                                <p class="mt-1.5 text-xs text-stone-600">
                                    Selesaikan pembayaran online secara instan melalui Virtual Account, QRIS, E-Wallet, atau Kartu Kredit.
                                </p>
                                @endif
                            </div>

                            @if($paymentStatus !== 'paid' && $reservation->status !== 'cancelled')
                            <div class="flex flex-wrap items-center gap-2">
                                @if($reservation->midtrans_order_id)
                                <button type="button"
                                    id="btn-sync-midtrans"
                                    onclick="syncMidtransPayment()"
                                    class="px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-100 transition disabled:opacity-50">
                                    Cek Status Bayar
                                </button>
                                @endif

                                <button type="button"
                                    id="btn-pay-midtrans"
                                    onclick="payWithMidtrans()"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-800 text-white text-xs font-semibold hover:bg-amber-900 transition shadow-xs disabled:opacity-50">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="2" y="5" width="20" height="14" rx="2" />
                                        <line x1="2" y1="10" x2="22" y2="10" />
                                    </svg>
                                    <span id="btn-pay-midtrans-label">
                                        {{ $paymentStatus === 'pending' ? 'Lanjutkan Pembayaran' : 'Bayar Sekarang' }}
                                    </span>
                                </button>
                            </div>
                            @endif
                        </div>

                        <p id="midtrans-feedback" class="hidden mt-3 text-xs font-medium rounded-lg px-3 py-2"></p>
                    </div>
                </div>
            </div>

            <!-- Footer Aksi Operasional -->
            <div class="px-6 sm:px-7 py-4 bg-stone-50/70 border-t border-stone-200 flex flex-wrap items-center justify-between gap-3">
                <!-- Aksi Destruktif (Hapus / Batalkan Tamu) -->
                <div class="flex items-center gap-2.5">
                    @can('delete', $reservation)
                    <form x-ref="deleteForm" action="{{ route('reservations.destroy', $reservation) }}" method="POST">
                        @csrf @method('DELETE')
                        <button type="button"
                            @click="modalAction = 'delete'; modalOpen = true"
                            class="px-4 py-2 rounded-lg border border-rose-200 bg-white text-xs font-semibold text-rose-700 hover:bg-rose-50 transition">
                            Hapus Permanen
                        </button>
                    </form>
                    @endcan

                    @cannot('update', $reservation)
                    @can('cancel', $reservation)
                    <form x-ref="cancelGuestForm" action="{{ route('reservations.cancel', $reservation) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="button"
                            @click="modalAction = 'cancel_guest'; modalOpen = true"
                            class="px-4 py-2 rounded-lg border border-rose-200 bg-white text-xs font-semibold text-rose-700 hover:bg-rose-50 transition">
                            Batalkan Reservasi
                        </button>
                    </form>
                    @endcan
                    @endcannot
                </div>

                <!-- Aksi Cetak, Edit & Transisi Status -->
                <div class="flex flex-wrap items-center gap-2.5 ml-auto">
                    <a href="{{ route('reservations.invoice', $reservation) }}"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#181512] text-amber-50 text-xs font-semibold hover:bg-stone-800 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                        </svg>
                        <span>Cetak Bukti Reservasi</span>
                    </a>

                    @can('update', $reservation)
                    @if(in_array($reservation->status, ['pending', 'confirmed'], true))
                    <a href="{{ route('reservations.edit', $reservation) }}"
                        class="px-4 py-2 rounded-lg border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-100 transition">
                        Edit Reservasi
                    </a>

                    <form x-ref="cancelStaffForm" action="{{ route('reservations.status', $reservation) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="cancelled">
                        <button type="button"
                            @click="modalAction = 'cancel_staff'; modalOpen = true"
                            class="px-4 py-2 rounded-lg border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-100 transition">
                            Batalkan
                        </button>
                    </form>
                    @endif

                    @if($reservation->status === 'pending')
                    <form x-ref="confirmForm" action="{{ route('reservations.status', $reservation) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="confirmed">
                        <button type="button"
                            @click="modalAction = 'confirmed'; modalOpen = true"
                            class="px-5 py-2 rounded-lg bg-emerald-800 text-white text-xs font-semibold hover:bg-emerald-900 transition">
                            Konfirmasi Reservasi
                        </button>
                    </form>
                    @elseif($reservation->status === 'confirmed')
                        @if($isPaid)
                        <form x-ref="checkInForm" action="{{ route('reservations.status', $reservation) }}" method="POST">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="checked_in">
                            <button type="button"
                                @click="modalAction = 'checked_in'; modalOpen = true"
                                class="px-5 py-2 rounded-lg bg-amber-800 text-white text-xs font-semibold hover:bg-amber-900 transition">
                                Proses Check-In
                            </button>
                        </form>
                        @else
                        <button type="button"
                            disabled
                            title="Reservasi harus berstatus Lunas (Paid) sebelum Check-In"
                            class="px-5 py-2 rounded-lg bg-stone-200 text-stone-500 text-xs font-semibold cursor-not-allowed">
                            Proses Check-In (Belum Lunas)
                        </button>
                        @endif
                    @elseif($reservation->status === 'checked_in')
                    <form x-ref="checkOutForm" action="{{ route('reservations.status', $reservation) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="checked_out">
                        <button type="button"
                            @click="modalAction = 'checked_out'; modalOpen = true"
                            class="px-5 py-2 rounded-lg bg-stone-900 text-white text-xs font-semibold hover:bg-stone-800 transition">
                            Proses Check-Out
                        </button>
                    </form>
                    @endif
                    @endcan
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: Kartu Visual & Spesifikasi Kamar (5 Kolom) -->
        <div class="lg:col-span-5 bg-white border border-stone-200 rounded-2xl overflow-hidden lg:sticky lg:top-24">
            <!-- Foto Kamar -->
            <div class="relative aspect-[16/10] bg-stone-200 overflow-hidden">
                <img src="{{ $roomImage }}"
                    alt="Kamar {{ $room->room_number }} - {{ $roomType->name }}"
                    onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1618773928121-c32242e63f39?auto=format&fit=crop&w=1200&q=80';"
                    class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-stone-950/75 via-stone-950/15 to-transparent"></div>

                <div class="absolute top-3.5 left-3.5">
                    <span class="px-2.5 py-1 rounded-md bg-stone-950/75 backdrop-blur-xs text-amber-200 text-[11px] font-semibold tracking-wider uppercase border border-white/10">
                        Unit Kamar {{ $room->room_number }}
                    </span>
                </div>

                <div class="absolute bottom-3.5 left-4 right-4 flex items-end justify-between text-white">
                    <div>
                        <p class="text-[11px] uppercase tracking-widest text-stone-300">Lantai {{ $room->floor }}</p>
                        <h3 class="font-editorial text-2xl text-amber-50 leading-tight mt-0.5">{{ $roomType->name }}</h3>
                    </div>
                    <div class="text-right tabular-nums">
                        <p class="text-sm font-bold text-white">Rp {{ number_format($roomType->nightly_rate, 0, ',', '.') }}</p>
                        <p class="text-[10px] text-stone-300">per malam</p>
                    </div>
                </div>
            </div>

            <!-- Detail & Fasilitas Kamar -->
            <div class="p-5 sm:p-6 space-y-5">
                <div class="grid grid-cols-2 gap-3 pb-4 border-b border-stone-100 text-xs">
                    <div class="flex items-center gap-2.5 text-stone-600">
                        <div class="w-8 h-8 rounded-lg bg-stone-100 text-stone-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Kapasitas</p>
                            <p class="font-semibold text-stone-900">Maks. {{ $roomType->capacity ?? 2 }} Tamu</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 text-stone-600">
                        <div class="w-8 h-8 rounded-lg bg-stone-100 text-stone-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8" />
                                <path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4" />
                                <path d="M2 16h20" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Status Fisik</p>
                            <p class="font-semibold text-stone-900 capitalize">{{ $room->status }}</p>
                        </div>
                    </div>
                </div>

                @if($roomType->description)
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-1.5">Deskripsi Suite</p>
                    <p class="text-xs text-stone-600 leading-relaxed">{{ $roomType->description }}</p>
                </div>
                @endif

                @if($roomType->facilities && $roomType->facilities->isNotEmpty())
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-2">Fasilitas Kamar</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($roomType->facilities as $facility)
                        <span class="px-2.5 py-1 rounded-md bg-stone-100/90 border border-stone-200/80 text-[11px] font-medium text-stone-700">
                            {{ $facility->name }}
                        </span>
                        @endforeach
                    </div>
                </div>
                @endif

                @can('operasional-frontdesk')
                <div class="pt-4 border-t border-stone-100">
                    <a href="{{ route('rooms.show', $room) }}"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-stone-200 bg-stone-50/70 text-xs font-semibold text-stone-700 hover:bg-stone-100 hover:border-stone-300 transition">
                        <span>Lihat Detail Unit Kamar {{ $room->room_number }}</span>
                        <svg class="w-3.5 h-3.5 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>
                @endcan
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Seluruh Transisi Status & Aksi Destruktif -->
    <div x-show="modalOpen"
        x-cloak
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true">
        <!-- Backdrop -->
        <div x-show="modalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="modalOpen = false"
            class="fixed inset-0 bg-stone-950/60 backdrop-blur-xs"></div>

        <!-- Panel Dialog -->
        <div x-show="modalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="relative w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden z-10">

            <div class="p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border"
                            :class="{
                                'bg-rose-50 border-rose-200 text-rose-700': modalAction === 'delete' || modalAction === 'cancel_guest' || modalAction === 'cancel_staff',
                                'bg-emerald-50 border-emerald-200 text-emerald-800': modalAction === 'confirmed',
                                'bg-amber-50 border-amber-200 text-amber-800': modalAction === 'checked_in' || modalAction === 'checked_out'
                            }">
                            <svg x-show="modalAction === 'delete'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <svg x-show="modalAction === 'confirmed' || modalAction === 'checked_in' || modalAction === 'checked_out'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <svg x-show="modalAction === 'cancel_guest' || modalAction === 'cancel_staff'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>

                        <div>
                            <h3 class="font-editorial text-xl text-stone-900 leading-snug"
                                x-text="{
                                    delete: 'Hapus Permanen Reservasi?',
                                    cancel_guest: 'Batalkan Reservasi?',
                                    cancel_staff: 'Batalkan Reservasi?',
                                    confirmed: 'Konfirmasi Reservasi?',
                                    checked_in: 'Proses Check-In Tamu?',
                                    checked_out: 'Proses Check-Out Tamu?'
                                }[modalAction] || 'Konfirmasi Tindakan'"></h3>

                            <p class="mt-2.5 text-xs text-stone-600 leading-relaxed" x-show="modalAction === 'delete'">
                                Data reservasi <span class="font-mono font-semibold text-stone-900">{{ $reservation->booking_code }}</span>
                                atas nama <span class="font-semibold text-stone-900">{{ $reservation->user->name }}</span> akan dihapus permanen.
                            </p>

                            <p class="mt-2.5 text-xs text-stone-600 leading-relaxed" x-show="modalAction === 'cancel_guest' || modalAction === 'cancel_staff'">
                                Reservasi <span class="font-mono font-semibold text-stone-900">{{ $reservation->booking_code }}</span>
                                (Unit {{ $room->room_number }}) akan dibatalkan dan kamar kembali tersedia.
                            </p>

                            <p class="mt-2.5 text-xs text-stone-600 leading-relaxed" x-show="modalAction === 'confirmed'">
                                Status reservasi <span class="font-mono font-semibold text-stone-900">{{ $reservation->booking_code }}</span>
                                atas nama <span class="font-semibold text-stone-900">{{ $reservation->user->name }}</span> akan diubah menjadi <strong>Confirmed</strong>.
                            </p>

                            <p class="mt-2.5 text-xs text-stone-600 leading-relaxed" x-show="modalAction === 'checked_in'">
                                Tamu <span class="font-semibold text-stone-900">{{ $reservation->user->name }}</span> akan dicatat <strong>Checked-In</strong> ke Unit Kamar <strong>{{ $room->room_number }}</strong> dan status kamar berubah menjadi <em>Terisi</em>.
                            </p>

                            <p class="mt-2.5 text-xs text-stone-600 leading-relaxed" x-show="modalAction === 'checked_out'">
                                Reservasi <span class="font-mono font-semibold text-stone-900">{{ $reservation->booking_code }}</span> akan diselesaikan (<strong>Checked-Out</strong>) dan Unit Kamar <strong>{{ $room->room_number }}</strong> kembali tersedia.
                            </p>
                        </div>
                    </div>

                    <button type="button" @click="modalOpen = false"
                        class="text-stone-400 hover:text-stone-700 transition p-1 rounded-lg shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="px-6 py-4 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5">
                <button type="button"
                    @click="modalOpen = false"
                    class="px-4 py-2 rounded-lg border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-100 transition">
                    Batal
                </button>

                <button type="button"
                    @click="
                        if (modalAction === 'delete') $refs.deleteForm.submit();
                        if (modalAction === 'cancel_guest') $refs.cancelGuestForm.submit();
                        if (modalAction === 'cancel_staff') $refs.cancelStaffForm.submit();
                        if (modalAction === 'confirmed') $refs.confirmForm.submit();
                        if (modalAction === 'checked_in') $refs.checkInForm.submit();
                        if (modalAction === 'checked_out') $refs.checkOutForm.submit();
                    "
                    class="px-4 py-2 rounded-lg text-xs font-semibold text-white transition"
                    :class="{
                        'bg-rose-700 hover:bg-rose-800': modalAction === 'delete' || modalAction === 'cancel_guest' || modalAction === 'cancel_staff',
                        'bg-emerald-800 hover:bg-emerald-900': modalAction === 'confirmed',
                        'bg-amber-800 hover:bg-amber-900': modalAction === 'checked_in',
                        'bg-stone-900 hover:bg-stone-800': modalAction === 'checked_out'
                    }"
                    x-text="{
                        delete: 'Ya, Hapus',
                        cancel_guest: 'Ya, Batalkan',
                        cancel_staff: 'Ya, Batalkan',
                        confirmed: 'Ya, Konfirmasi',
                        checked_in: 'Ya, Check-In',
                        checked_out: 'Ya, Check-Out'
                    }[modalAction] || 'Ya, Lanjutkan'">
                </button>
            </div>
        </div>
    </div>
</div>

@if($paymentStatus !== 'paid' && $reservation->status !== 'cancelled')
<script src="{{ config('midtrans.snap_js_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    const midtransTokenUrl = "{{ route('reservations.payment.token', $reservation) }}";
    const midtransSyncUrl = "{{ route('reservations.payment.sync', $reservation) }}";
    const csrfToken = "{{ csrf_token() }}";

    function showMidtransFeedback(message, type = 'info') {
        const el = document.getElementById('midtrans-feedback');
        if (!el) return;

        el.textContent = message;
        el.classList.remove('hidden', 'bg-rose-50', 'text-rose-800', 'border', 'border-rose-200', 'bg-emerald-50', 'text-emerald-800', 'border-emerald-200', 'bg-amber-50', 'text-amber-800', 'border-amber-200');

        if (type === 'error') {
            el.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
        } else if (type === 'success') {
            el.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200');
        } else {
            el.classList.add('bg-amber-50', 'text-amber-800', 'border', 'border-amber-200');
        }
    }

    async function syncMidtransPayment(reloadAfter = true) {
        const syncBtn = document.getElementById('btn-sync-midtrans');
        if (syncBtn) syncBtn.disabled = true;

        try {
            const response = await fetch(midtransSyncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });

            if (response.ok && reloadAfter) {
                window.location.reload();
            }
        } catch (err) {
            if (syncBtn) syncBtn.disabled = false;
        }
    }

    async function payWithMidtrans() {
        const payBtn = document.getElementById('btn-pay-midtrans');
        const payLabel = document.getElementById('btn-pay-midtrans-label');
        const originalText = payLabel ? payLabel.textContent : 'Bayar Sekarang';

        if (typeof window.snap === 'undefined') {
            showMidtransFeedback('Script Midtrans Snap belum termuat. Periksa koneksi internet atau MIDTRANS_CLIENT_KEY.', 'error');
            return;
        }

        if (payBtn) payBtn.disabled = true;
        if (payLabel) payLabel.textContent = 'Memproses...';

        try {
            const response = await fetch(midtransTokenUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });

            const data = await response.json();

            if (!response.ok || !data.snap_token) {
                throw new Error(data.message || 'Gagal mendapatkan token pembayaran Midtrans.');
            }

            window.snap.pay(data.snap_token, {
                onSuccess: async function () {
                    showMidtransFeedback('Pembayaran berhasil! Memperbarui status reservasi...', 'success');
                    await syncMidtransPayment(true);
                },
                onPending: async function () {
                    showMidtransFeedback('Instruksi pembayaran dibuat. Menyinkronkan status...', 'info');
                    await syncMidtransPayment(true);
                },
                onError: function () {
                    showMidtransFeedback('Terjadi kesalahan saat memproses pembayaran di Midtrans.', 'error');
                    if (payBtn) payBtn.disabled = false;
                    if (payLabel) payLabel.textContent = originalText;
                },
                onClose: function () {
                    showMidtransFeedback('Jendela pembayaran ditutup sebelum transaksi selesai. Klik tombol bayar untuk melanjutkan.', 'info');
                    if (payBtn) payBtn.disabled = false;
                    if (payLabel) payLabel.textContent = 'Lanjutkan Pembayaran';
                }
            });
        } catch (error) {
            showMidtransFeedback(error.message, 'error');
            if (payBtn) payBtn.disabled = false;
            if (payLabel) payLabel.textContent = originalText;
        }
    }
</script>
@endif
@endsection