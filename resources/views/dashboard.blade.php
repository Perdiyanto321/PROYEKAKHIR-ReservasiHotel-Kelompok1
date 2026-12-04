@extends('layouts.app')
@section('title', 'Dashboard')
@section('header', 'Dashboard')

@section('content')
@if($isGuest)
    @php
        $guestActiveCount = $myReservations->whereIn('status', ['pending', 'confirmed', 'checked_in'])->count();
        $guestCompletedCount = $myReservations->where('status', 'checked_out')->count();
        $activeStay = $myReservations->firstWhere('status', 'checked_in')
            ?? $myReservations->whereIn('status', ['confirmed', 'pending'])->sortBy('check_in_date')->first();
        $fallbackPhoto = asset('images/rooms/svara-room.jpg');
        $heroPhoto = $fallbackPhoto;
        $imgFallback = "this.onerror=null;this.src='{$fallbackPhoto}'";
    @endphp

    <!-- Sambutan -->
    <div class="relative overflow-hidden rounded-3xl bg-[var(--shell)] border border-stone-800 mb-6">
        <div class="grid lg:grid-cols-12">
            <div class="lg:col-span-7 p-7 sm:p-10 flex flex-col justify-center">
                <span class="text-[11px] uppercase tracking-[0.22em] text-[color:var(--gold-light)] font-semibold">Portal Tamu Svara</span>
                <h2 class="font-editorial text-4xl sm:text-5xl text-amber-50 mt-3 leading-[1.08]">
                    Selamat Datang Kembali,<br>
                    <span class="text-[color:var(--gold-light)]">{{ auth()->user()->name }}</span>
                </h2>
                <p class="text-sm text-stone-300 mt-4 leading-relaxed max-w-lg">
                    Pantau jadwal menginap, buka detail reservasi, atau cetak bukti pemesanan Anda dari satu tempat.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ route('reservations.create') }}" class="px-5 py-2.5 rounded-xl bg-[var(--gold-dark)] text-white text-sm font-semibold hover:brightness-110 transition">
                        Buat Reservasi Baru
                    </a>
                    <a href="{{ route('explore') }}" class="px-5 py-2.5 rounded-xl border border-stone-600 text-stone-200 text-sm font-medium hover:bg-stone-800 transition">
                        Jelajahi Katalog Kamar
                    </a>
                </div>
            </div>
            <div class="lg:col-span-5 relative min-h-[14rem] lg:min-h-full">
                <img src="{{ $heroPhoto }}" alt="Kamar Svara Hotel" onerror="{{ $imgFallback }}"
                     class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t lg:bg-gradient-to-r from-[#181512] via-[#181512]/20 to-transparent"></div>
            </div>
        </div>
    </div>

    <!-- Reservasi aktif / terdekat -->
    @if($activeStay)
        <div class="svara-card overflow-hidden mb-6 grid md:grid-cols-12">
            <div class="md:col-span-4 relative h-48 md:h-auto bg-stone-200">
                <img src="{{ $activeStay->room->roomType->photo_url }}" alt="{{ $activeStay->room->roomType->name }}"
                     onerror="{{ $imgFallback }}" class="absolute inset-0 w-full h-full object-cover">
            </div>
            <div class="md:col-span-8 p-6 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[11px] uppercase tracking-[0.2em] font-semibold text-amber-800">
                        {{ $activeStay->status === 'checked_in' ? 'Sedang Menginap' : 'Menginap Mendatang' }}
                    </p>
                    <x-status-badge :status="$activeStay->status" />
                </div>
                <h3 class="font-editorial text-3xl text-stone-900 mt-2">{{ $activeStay->room->roomType->name }}</h3>
                <p class="text-xs text-stone-500 mt-0.5 tabular-nums">{{ $activeStay->booking_code }} &middot; Kamar {{ $activeStay->room->room_number }}</p>

                <div class="mt-5 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm tabular-nums">
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-stone-400">Check-in</p>
                        <p class="font-semibold text-stone-900 mt-0.5">{{ $activeStay->check_in_date->format('d M Y') }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-stone-400">Check-out</p>
                        <p class="font-semibold text-stone-900 mt-0.5">{{ $activeStay->check_out_date->format('d M Y') }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-stone-400">Durasi</p>
                        <p class="font-semibold text-stone-900 mt-0.5">{{ $activeStay->total_nights }} malam</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-stone-400">Total</p>
                        <p class="font-semibold text-amber-900 mt-0.5">Rp {{ number_format($activeStay->total_price, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap gap-2.5">
                    <a href="{{ route('reservations.show', $activeStay) }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-[var(--shell)] text-xs font-semibold text-amber-50 hover:bg-stone-800 transition">Lihat Detail</a>
                    <a href="{{ route('reservations.invoice', $activeStay) }}" target="_blank" class="inline-flex items-center px-4 py-2 rounded-xl border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-100 transition">Cetak Invoice</a>
                </div>
            </div>
        </div>
    @endif

    <!-- Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <x-stat-card tone="rose"
                     title="Reservasi Aktif"
                     value="{{ $guestActiveCount }} Pesanan"
                     trend="{{ $guestActiveCount > 0 ? 'Aktif' : 'Kosong' }}"
                     trend-direction="{{ $guestActiveCount > 0 ? 'up' : 'neutral' }}"
                     subtitle="Menunggu / In-House">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="sky"
                     title="Jadwal Terdekat"
                     value="{{ $activeStay ? $activeStay->check_in_date->format('d M Y') : 'Belum Ada' }}"
                     trend="{{ $activeStay ? 'Kamar ' . $activeStay->room->room_number : 'Siap Pesan' }}"
                     trend-direction="{{ $activeStay ? 'up' : 'neutral' }}"
                     subtitle="{{ $activeStay ? $activeStay->booking_code : 'Pilih kamar di katalog' }}">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="emerald"
                     title="Riwayat Selesai"
                     value="{{ $guestCompletedCount }} Kunjungan"
                     trend="{{ $guestCompletedCount }}x"
                     trend-direction="up"
                     subtitle="Pengalaman Menginap">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <!-- Riwayat Reservasi -->
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        <div>
            <h3 class="font-editorial text-3xl text-stone-900">Reservasi Terakhir Anda</h3>
            <p class="text-xs text-stone-500 mt-0.5">Buka detail untuk mengelola pesanan atau cetak bukti reservasi (invoice).</p>
        </div>
        <a href="{{ route('reservations.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-stone-200 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-100 hover:border-stone-300 transition whitespace-nowrap">
            <span>Lihat Semua</span>
            <svg class="w-3.5 h-3.5 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    </div>

    @if($myReservations->isEmpty())
        <div class="svara-card px-6 py-12 text-center">
            <p class="text-sm font-medium text-stone-700">Anda belum memiliki riwayat reservasi.</p>
            <p class="text-xs text-stone-500 mt-1 mb-4">Mulai rencanakan pengalaman menginap Anda bersama Svara Hotel.</p>
            <a href="{{ route('explore') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-[var(--shell)] text-amber-50 text-xs font-semibold hover:bg-stone-800 transition">
                Lihat Katalog Kamar
            </a>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($myReservations as $rsv)
                <article class="svara-card overflow-hidden flex flex-col hover:border-stone-300 transition">
                    <div class="relative h-36 bg-stone-200">
                        <img src="{{ $rsv->room->roomType->photo_url }}" alt="{{ $rsv->room->roomType->name }}"
                             onerror="{{ $imgFallback }}" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/45 to-transparent"></div>
                        <div class="absolute top-3 right-3"><x-status-badge :status="$rsv->status" /></div>
                        <p class="absolute bottom-3 left-4 text-xs font-semibold text-white tabular-nums">{{ $rsv->booking_code }}</p>
                    </div>

                    <div class="p-5 flex flex-col flex-1">
                        <h4 class="font-editorial text-2xl text-stone-900 leading-tight">{{ $rsv->room->roomType->name }}</h4>
                        <p class="text-xs text-stone-500 mt-0.5">Kamar {{ $rsv->room->room_number }}</p>

                        <div class="mt-4 flex items-center justify-between gap-3 text-sm tabular-nums">
                            <div>
                                <p class="text-[11px] uppercase tracking-wider text-stone-400">Jadwal</p>
                                <p class="font-medium text-stone-800 mt-0.5">{{ $rsv->check_in_date->format('d M Y') }} – {{ $rsv->check_out_date->format('d M Y') }}</p>
                                <p class="text-xs text-stone-400">{{ $rsv->total_nights }} malam</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] uppercase tracking-wider text-stone-400">Total</p>
                                <p class="font-bold text-stone-900 mt-0.5">Rp {{ number_format($rsv->total_price, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        <div class="mt-auto pt-5 flex items-center gap-2">
                            <a href="{{ route('reservations.invoice', $rsv) }}" target="_blank"
                               class="flex-1 text-center px-3 py-2 rounded-xl border border-stone-200 bg-stone-50/80 text-xs font-semibold text-stone-700 hover:bg-stone-100 transition">
                                Invoice
                            </a>
                            <a href="{{ route('reservations.show', $rsv) }}"
                               class="flex-1 text-center px-3 py-2 rounded-xl bg-[var(--shell)] text-xs font-semibold text-amber-50 hover:bg-stone-800 transition">
                                Detail
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@else
    @php
        $maintenanceRooms = max(0, $totalRooms - $availableRooms - $occupiedRooms);
        $availPct = $totalRooms > 0 ? round(($availableRooms / $totalRooms) * 100) : 0;
        $occPct = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100) : 0;
        $maintPct = $totalRooms > 0 ? max(0, 100 - $availPct - $occPct) : 0;

        // Geometri Lingkaran SVG (radius = 46, keliling = 2 * pi * 46 = 289.03)
        $circumference = 289.03;
        $availArc = $totalRooms > 0 ? ($availableRooms / $totalRooms) * $circumference : 0;
        $occArc   = $totalRooms > 0 ? ($occupiedRooms / $totalRooms) * $circumference : 0;
        $maintArc = $totalRooms > 0 ? ($maintenanceRooms / $totalRooms) * $circumference : 0;

        $roomsSnapshot = \App\Models\Room::with('roomType')
            ->orderBy('room_number')
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'number' => $r->room_number,
                'type' => $r->roomType->name,
                'floor' => $r->floor,
                'status' => $r->status,
                'url' => route('rooms.show', $r),
            ]);

        $showcaseRoomType = \App\Models\RoomType::first();
        $staffFallbackPhoto = asset('images/rooms/svara-room.jpg');
        $staffHeroPhoto = $showcaseRoomType?->photo_url ?: $staffFallbackPhoto;
    @endphp

    <!-- Sambutan Staf (Editorial Split dengan Foto Kamar) -->
    <div class="relative overflow-hidden rounded-3xl bg-[var(--shell)] border border-stone-800/90 shadow-lg shadow-stone-950/10 mb-6">
        <div class="grid lg:grid-cols-12">
            <!-- Sisi Kiri: Ringkasan Operasional & Aksi Cepat -->
            <div class="lg:col-span-7 p-6 sm:p-8 lg:p-9 flex flex-col justify-between relative z-10">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="text-xs text-stone-400 font-medium">
                            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
                        </span>
                    </div>

                    <h2 class="font-editorial text-3xl sm:text-4xl lg:text-[2.6rem] text-amber-50 mt-3.5 leading-[1.1]">
                        Halo, <span class="text-[color:var(--gold-light)]">{{ auth()->user()->name }}</span>
                    </h2>

                    <p class="text-sm text-stone-300 mt-3 leading-relaxed max-w-xl">
                        @if($todayCheckIns > 0)
                            Ada <strong class="text-[color:var(--gold-light)] font-semibold">{{ $todayCheckIns }} tamu</strong> dijadwalkan check-in hari ini.
                        @else
                            Belum ada jadwal kedatangan check-in hari ini.
                        @endif
                        Tingkat okupansi saat ini berada di <strong class="text-white font-semibold">{{ $occupancyRate }}%</strong> dari total {{ $totalRooms }} unit kamar.
                    </p>
                </div>

                <!-- Tombol Aksi dengan Ikon SVG -->
                <div class="mt-6 pt-5 border-t border-white/10 flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('reservations.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[var(--gold)] text-[#141210] text-xs font-bold hover:brightness-105 transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        <span>Kelola Reservasi</span>
                    </a>

                    <a href="{{ route('rooms.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/[0.06] border border-white/15 text-stone-100 text-xs font-semibold hover:bg-white/12 hover:border-amber-300/40 transition">
                        <svg class="w-4 h-4 text-[color:var(--gold-light)]" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                            <path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 16h20"/>
                        </svg>
                        <span>Unit Kamar</span>
                    </a>

                    <a href="{{ route('reports.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/[0.06] border border-white/15 text-stone-100 text-xs font-semibold hover:bg-white/12 hover:border-amber-300/40 transition">
                        <svg class="w-4 h-4 text-[color:var(--gold-light)]" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                            <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
                        </svg>
                        <span>Laporan</span>
                    </a>
                </div>
            </div>

            <!-- Sisi Kanan: Foto Kamar & Info Properti -->
            <div class="lg:col-span-5 relative min-h-[13rem] sm:min-h-[15rem] lg:min-h-full overflow-hidden">
                <img src="{{ $staffHeroPhoto }}"
                     alt="Interior Kamar Svara Hotel & Suites"
                     onerror="this.onerror=null;this.src='{{ $staffFallbackPhoto }}';"
                     class="absolute inset-0 w-full h-full object-cover object-center">

                <!-- Gradasi halus menyatu dengan panel kiri -->
                <div class="absolute inset-0 bg-gradient-to-t lg:bg-gradient-to-r from-[#131211] via-[#131211]/45 to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-black/20"></div>

                <!-- Badge Info Kamar & Status Front Desk di Pojok Kanan Bawah -->
                <div class="relative z-10 h-full p-5 sm:p-6 flex flex-col justify-end items-start lg:items-end">
                    <div class="px-3.5 py-2.5 rounded-2xl bg-stone-950/75 backdrop-blur-md border border-white/15 text-left lg:text-right max-w-xs">
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[color:var(--gold-light)]">
                            Svara Hotel &amp; Suites
                        </p>
                        <p class="text-xs font-semibold text-white mt-0.5 tabular-nums">
                            {{ $availableRooms }} Unit Siap Huni &bull; {{ $occupiedRooms }} Terisi
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kartu KPI Terpisah Admin & Resepsionis -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card tone="rose"
                     title="Tingkat Okupansi"
                     value="{{ $occupancyRate }}%"
                     trend="{{ $occupiedRooms }}/{{ $totalRooms }}"
                     trend-direction="{{ $occupancyRate >= 50 ? 'up' : 'neutral' }}"
                     subtitle="Unit Kamar Terisi">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path d="M18 20V10M12 20V4M6 20v-6"/>
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="emerald"
                     title="Kamar Tersedia"
                     value="{{ $availableRooms }} Unit"
                     trend="{{ $availPct }}%"
                     trend-direction="{{ $availableRooms > 0 ? 'up' : 'down' }}"
                     subtitle="Siap Terima Tamu">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="sky"
                     title="Check-In Hari Ini"
                     value="{{ $todayCheckIns }} Tamu"
                     trend="{{ $todayCheckIns > 0 ? 'Aktif' : '0 Jadwal' }}"
                     trend-direction="{{ $todayCheckIns > 0 ? 'up' : 'neutral' }}"
                     subtitle="Kedatangan Hari Ini">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/>
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="amber"
                     title="Total Pendapatan"
                     value="Rp {{ number_format($totalRevenue, 0, ',', '.') }}"
                     trend="Valid"
                     trend-direction="up"
                     subtitle="Reservasi Selesai">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <!-- Diagram Donat Interaktif (Click-Only) -->
    <div x-data="{
            selected: 'all',
            rooms: @js($roomsSnapshot),
            stats: {
                all: { label: 'Total Unit', count: {{ $totalRooms }}, pct: '100%', color: 'text-stone-900' },
                tersedia: { label: 'Tersedia', count: {{ $availableRooms }}, pct: '{{ $availPct }}%', color: 'text-emerald-700' },
                terisi: { label: 'Terisi', count: {{ $occupiedRooms }}, pct: '{{ $occPct }}%', color: 'text-sky-700' },
                maintenance: { label: 'Maintenance', count: {{ $maintenanceRooms }}, pct: '{{ $maintPct }}%', color: 'text-rose-700' }
            },
            get activeStat() {
                return this.stats[this.selected];
            },
            get filteredRooms() {
                if (this.selected === 'all') return this.rooms;
                return this.rooms.filter(r => r.status === this.selected);
            },
            toggleSelect(key) {
                this.selected = (this.selected === key) ? 'all' : key;
            }
         }"
         class="svara-card p-6 mb-6">

        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-stone-100">
            <div>
                <h3 class="text-base font-semibold text-stone-900">Diagram Komposisi Status Kamar</h3>
                <p class="text-xs text-stone-500 mt-0.5">Klik segmen grafik atau kartu status untuk menyaring daftar nomor kamar</p>
            </div>
            <div class="flex items-center gap-2.5">
                <button x-show="selected !== 'all'"
                        @click="selected = 'all'"
                        style="display: none;"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900 hover:bg-amber-100 transition">
                    <span>Reset Filter</span>
                </button>
                <a href="{{ route('rooms.index') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-stone-200 bg-stone-50/70 text-xs font-semibold text-stone-700 hover:bg-stone-100 hover:border-stone-300 hover:text-stone-900 transition whitespace-nowrap">
                    <span>Kelola Unit Kamar</span>
                    <svg class="w-3.5 h-3.5 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch pt-5">
            <!-- Kiri: Grafik SVG Donut (4 Kolom) -->
            <div class="lg:col-span-4 min-h-[244px] flex flex-col items-center justify-center">
                <div class="relative w-48 h-48 select-none">
                    <svg viewBox="0 0 120 120" class="w-full h-full overflow-visible">
                        <!-- Track Lingkaran Dasar -->
                        <circle cx="60" cy="60" r="46" fill="none" stroke="#F5F5F4" stroke-width="14" />

                        @if($totalRooms > 0)
                            <g transform="rotate(-90 60 60)">
                                @if($availArc > 0)
                                    <circle cx="60" cy="60" r="46" fill="none"
                                            stroke="#15803D"
                                            stroke-dasharray="{{ $availArc }} {{ $circumference }}"
                                            stroke-dashoffset="0"
                                            :stroke-width="selected === 'tersedia' ? 18 : 14"
                                            :opacity="selected !== 'all' && selected !== 'tersedia' ? 0.25 : 1"
                                            @click="toggleSelect('tersedia')"
                                            class="cursor-pointer transition-all duration-300 ease-out" />
                                @endif

                                @if($occArc > 0)
                                    <circle cx="60" cy="60" r="46" fill="none"
                                            stroke="#0369A1"
                                            stroke-dasharray="{{ $occArc }} {{ $circumference }}"
                                            stroke-dashoffset="-{{ $availArc }}"
                                            :stroke-width="selected === 'terisi' ? 18 : 14"
                                            :opacity="selected !== 'all' && selected !== 'terisi' ? 0.25 : 1"
                                            @click="toggleSelect('terisi')"
                                            class="cursor-pointer transition-all duration-300 ease-out" />
                                @endif

                                @if($maintArc > 0)
                                    <circle cx="60" cy="60" r="46" fill="none"
                                            stroke="#BE123C"
                                            stroke-dasharray="{{ $maintArc }} {{ $circumference }}"
                                            stroke-dashoffset="-{{ $availArc + $occArc }}"
                                            :stroke-width="selected === 'maintenance' ? 18 : 14"
                                            :opacity="selected !== 'all' && selected !== 'maintenance' ? 0.25 : 1"
                                            @click="toggleSelect('maintenance')"
                                            class="cursor-pointer transition-all duration-300 ease-out" />
                                @endif
                            </g>
                        @endif
                    </svg>

                    <!-- Informasi Pusat Grafik (Klik untuk reset ke Total) -->
                    <button type="button"
                            @click="selected = 'all'"
                            title="Klik untuk tampilkan semua unit"
                            class="absolute inset-6 rounded-full flex flex-col items-center justify-center text-center focus:outline-none">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-stone-400" x-text="activeStat.label"></span>
                        <span class="text-2xl font-bold tabular-nums mt-0.5 transition-colors duration-200" :class="activeStat.color" x-text="activeStat.count + ' Unit'"></span>
                        <span class="text-xs font-medium text-stone-500 tabular-nums" x-text="activeStat.pct"></span>
                    </button>
                </div>
            </div>

            <!-- Tengah: Legenda Klik Interaktif (4 Kolom) -->
            <div class="lg:col-span-4 min-h-[244px] flex flex-col justify-between gap-2.5">
                <button type="button"
                        @click="toggleSelect('tersedia')"
                        :class="selected === 'tersedia' ? 'border-emerald-400 bg-emerald-50/70 ring-1 ring-emerald-400/30' : 'border-stone-200 bg-stone-50/40 hover:bg-stone-50 hover:border-stone-300'"
                        class="w-full flex-1 flex items-center justify-between px-4 py-3 rounded-xl border text-left transition-all duration-200 cursor-pointer">
                    <div class="flex items-center gap-3">
                        <span class="w-3 h-3 rounded-sm bg-emerald-700 shrink-0"></span>
                        <div>
                            <p class="text-sm font-semibold text-stone-900">Tersedia</p>
                            <p class="text-[11px] text-stone-500">Siap untuk check-in tamu</p>
                        </div>
                    </div>
                    <div class="text-right tabular-nums">
                        <p class="text-sm font-bold text-stone-900">{{ $availableRooms }} Unit</p>
                        <p class="text-[11px] text-emerald-700 font-semibold">{{ $availPct }}%</p>
                    </div>
                </button>

                <button type="button"
                        @click="toggleSelect('terisi')"
                        :class="selected === 'terisi' ? 'border-sky-400 bg-sky-50/70 ring-1 ring-sky-400/30' : 'border-stone-200 bg-stone-50/40 hover:bg-stone-50 hover:border-stone-300'"
                        class="w-full flex-1 flex items-center justify-between px-4 py-3 rounded-xl border text-left transition-all duration-200 cursor-pointer">
                    <div class="flex items-center gap-3">
                        <span class="w-3 h-3 rounded-sm bg-sky-700 shrink-0"></span>
                        <div>
                            <p class="text-sm font-semibold text-stone-900">Terisi</p>
                            <p class="text-[11px] text-stone-500">Sedang dihuni tamu aktif</p>
                        </div>
                    </div>
                    <div class="text-right tabular-nums">
                        <p class="text-sm font-bold text-stone-900">{{ $occupiedRooms }} Unit</p>
                        <p class="text-[11px] text-sky-700 font-semibold">{{ $occPct }}%</p>
                    </div>
                </button>

                <button type="button"
                        @click="toggleSelect('maintenance')"
                        :class="selected === 'maintenance' ? 'border-rose-400 bg-rose-50/70 ring-1 ring-rose-400/30' : 'border-stone-200 bg-stone-50/40 hover:bg-stone-50 hover:border-stone-300'"
                        class="w-full flex-1 flex items-center justify-between px-4 py-3 rounded-xl border text-left transition-all duration-200 cursor-pointer">
                    <div class="flex items-center gap-3">
                        <span class="w-3 h-3 rounded-sm bg-rose-700 shrink-0"></span>
                        <div>
                            <p class="text-sm font-semibold text-stone-900">Maintenance</p>
                            <p class="text-[11px] text-stone-500">Perbaikan / pembersihan</p>
                        </div>
                    </div>
                    <div class="text-right tabular-nums">
                        <p class="text-sm font-bold text-stone-900">{{ $maintenanceRooms }} Unit</p>
                        <p class="text-[11px] text-rose-700 font-semibold">{{ $maintPct }}%</p>
                    </div>
                </button>
            </div>

            <!-- Kanan: Pratinjau Unit Kamar (4 Kolom, Tinggi Terkunci) -->
            <div class="lg:col-span-4 h-[244px] bg-stone-50/80 border border-stone-200/80 rounded-xl p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2.5 shrink-0">
                    <span class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                        Daftar Unit (<span x-text="activeStat.label"></span>)
                    </span>
                    <span class="text-xs font-medium text-stone-600 tabular-nums" x-text="filteredRooms.length + ' unit'"></span>
                </div>

                <div class="grid grid-cols-2 gap-2 content-start flex-1 overflow-y-auto no-scrollbar">
                    <template x-for="room in filteredRooms" :key="room.id">
                        <a :href="room.url"
                           class="p-2.5 rounded-lg bg-white border border-stone-200 hover:border-amber-700 transition-colors duration-150 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-stone-900 tabular-nums" x-text="'Kamar ' + room.number"></p>
                                <p class="text-[10px] text-stone-500 truncate" x-text="room.type"></p>
                            </div>
                            <span class="w-2 h-2 rounded-full shrink-0"
                                  :class="{
                                      'bg-emerald-600': room.status === 'tersedia',
                                      'bg-sky-600': room.status === 'terisi',
                                      'bg-rose-600': room.status === 'maintenance'
                                  }"></span>
                        </a>
                    </template>
                </div>

                <p class="text-[11px] text-stone-400 mt-2.5 pt-2 border-t border-stone-200/70 shrink-0">
                    Klik kartu nomor kamar untuk membuka detail unit.
                </p>
            </div>
        </div>
    </div>

    <!-- Tabel Aktivitas Reservasi Terbaru -->
    <div class="svara-card overflow-hidden">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between gap-4">
            <div>
                <h3 class="font-semibold text-stone-900">Aktivitas Reservasi Terbaru</h3>
                <p class="text-xs text-stone-500 mt-0.5">Daftar transaksi pemesanan masuk dan status tamu menginap</p>
            </div>
            <a href="{{ route('reservations.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-stone-200 bg-stone-50/70 text-xs font-semibold text-stone-700 hover:bg-stone-100 hover:border-stone-300 hover:text-stone-900 transition whitespace-nowrap">
                <span>Kelola Semua</span>
                <svg class="w-3.5 h-3.5 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50/80 border-b border-stone-200 text-[11px] uppercase tracking-wider text-stone-500">
                    <tr>
                        <th class="px-6 py-3.5">Kode</th>
                        <th class="px-6 py-3.5">Nama Tamu</th>
                        <th class="px-6 py-3.5">Kamar</th>
                        <th class="px-6 py-3.5">Jadwal Inap</th>
                        <th class="px-6 py-3.5">Total</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse($recentReservations as $rsv)
                        <tr class="hover:bg-stone-50/60 transition">
                            <td class="px-6 py-4 font-semibold text-stone-900 tabular-nums whitespace-nowrap">{{ $rsv->booking_code }}</td>
                            <td class="px-6 py-4 font-medium text-stone-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-2.5">
                                    <span class="w-7 h-7 rounded-full bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-bold flex items-center justify-center">{{ strtoupper(mb_substr($rsv->user->name, 0, 1)) }}</span>
                                    {{ $rsv->user->name }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-medium text-stone-900 whitespace-nowrap">No. {{ $rsv->room->room_number }}</span>
                                <span class="text-xs text-stone-500 block">{{ $rsv->room->roomType->name }}</span>
                            </td>
                            <td class="px-6 py-4 tabular-nums text-stone-600 whitespace-nowrap">
                                {{ $rsv->check_in_date->format('d/m/Y') }} – {{ $rsv->check_out_date->format('d/m/Y') }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-stone-900 tabular-nums whitespace-nowrap">Rp {{ number_format($rsv->total_price, 0, ',', '.') }}</td>
                            <td class="px-6 py-4"><x-status-badge :status="$rsv->status" /></td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('reservations.show', $rsv) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-100 transition">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-8 text-center text-stone-500">Belum ada data reservasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection