@extends('layouts.app')
@section('title', 'Laporan Operasional')
@section('header', 'Laporan Pendapatan & Okupansi')

@section('content')
@php
    $period = $start->format('d M Y') . ' – ' . $end->format('d M Y');
    $exportUrl = route('reports.export', request()->except(['page', 'print']));
    $printUrl = route('reports.index', array_merge(request()->except(['page', 'print']), ['print' => 1]));
    $displayedNights = $transactions->sum('total_nights');
    $displayedTotal = $transactions->sum('total_price');
@endphp

<style>
    @page {
        size: auto;
        margin: 12mm 12mm 14mm 12mm;
    }

    @media print {
        html, body {
            height: auto !important;
            overflow: visible !important;
            background: #ffffff !important;
            color: #1c1917 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        aside[data-app-sidebar],
        header.app-topbar,
        header.sticky,
        .no-print {
            display: none !important;
        }

        .workspace-shell {
            position: static !important;
            inset: auto !important;
            height: auto !important;
            overflow: visible !important;
            background: #ffffff !important;
            border-radius: 0 !important;
        }

        main {
            padding: 0 !important;
            margin: 0 !important;
            max-width: none !important;
            width: 100% !important;
        }

        .print-only-header {
            display: block !important;
            margin-bottom: 14px !important;
            padding-bottom: 10px !important;
            border-bottom: 1.5px solid #292524 !important;
            break-after: avoid;
            page-break-after: avoid;
        }

        .report-kpi-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 10px !important;
            margin-bottom: 14px !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .report-kpi-grid .svara-stat {
            background: #fafaf9 !important;
            border: 1px solid #d6d3d1 !important;
            border-radius: 8px !important;
            box-shadow: none !important;
            padding: 10px 12px !important;
        }

        .report-kpi-grid .svara-stat-chip,
        .report-kpi-grid .svara-stat-mark {
            display: none !important;
        }

        .report-table-card,
        .report-table-scroll {
            overflow: visible !important;
            background: #ffffff !important;
            border: 1px solid #d6d3d1 !important;
            border-radius: 8px !important;
            box-shadow: none !important;
        }

        .report-table-card::before {
            display: none !important;
        }

        .report-table-header {
            padding: 10px 12px !important;
            background: #fafaf9 !important;
            border-bottom: 1px solid #d6d3d1 !important;
            break-after: avoid;
            page-break-after: avoid;
        }

        .report-table {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 10px !important;
            line-height: 1.35 !important;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table tfoot {
            display: table-row-group;
        }

        .report-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .report-table th {
            padding: 7px 6px !important;
            font-size: 8.5px !important;
            background: #f5f5f4 !important;
            color: #44403c !important;
            border-bottom: 1px solid #d6d3d1 !important;
            white-space: nowrap !important;
        }

        .report-table td {
            padding: 6px 6px !important;
            border-bottom: 1px solid #e7e5e4 !important;
            vertical-align: top !important;
        }

        .report-col-wrap {
            white-space: normal !important;
            word-break: break-word !important;
        }

        .report-print-footer {
            display: flex !important;
            justify-content: space-between !important;
            margin-top: 14px !important;
            padding-top: 8px !important;
            border-top: 1px solid #e7e5e4 !important;
            font-size: 9.5px !important;
            color: #57534e !important;
            break-inside: avoid;
        }
    }
</style>

<!-- Kop laporan (hanya tampil saat dicetak) -->
<div class="hidden print:block print-only-header mb-6 pb-4 border-b border-stone-300">
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo.jpg') }}"
                 alt="Logo Svara Hotel & Suites"
                 class="w-11 h-11 rounded-lg object-cover border border-stone-300 shrink-0">
            <div>
                <p class="font-editorial text-2xl font-bold text-stone-900 leading-tight">Svara Hotel &amp; Suites</p>
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-700 mt-0.5">Laporan Pendapatan &amp; Okupansi Hotel</p>
            </div>
        </div>
        <div class="text-right text-[11px] text-stone-600 tabular-nums">
            <p class="font-semibold text-stone-800">Periode Check-In: {{ $period }}</p>
            @if($status)
                <p>Filter Status: {{ $statusLabels[$status] }}</p>
            @endif
            <p class="text-stone-500 mt-0.5">Dicetak {{ now()->format('d M Y, H:i') }} WIB &middot; {{ auth()->user()->name }}</p>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="no-print print:hidden svara-card p-5 mb-6">
    <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] gap-4 items-end">
        <div>
            <label for="start_date" class="block text-xs font-semibold text-stone-700 mb-1">Tanggal mulai</label>
            <input id="start_date" type="date" name="start_date" value="{{ $start->toDateString() }}"
                   class="w-full rounded-lg border-stone-300 text-sm tabular-nums focus:border-amber-800 focus:ring-amber-800">
        </div>
        <div>
            <label for="end_date" class="block text-xs font-semibold text-stone-700 mb-1">Tanggal akhir</label>
            <input id="end_date" type="date" name="end_date" value="{{ $end->toDateString() }}"
                   class="w-full rounded-lg border-stone-300 text-sm tabular-nums focus:border-amber-800 focus:ring-amber-800">
        </div>
        <div>
            <label for="status" class="block text-xs font-semibold text-stone-700 mb-1">Status reservasi (tabel)</label>
            <select id="status" name="status"
                    class="w-full rounded-lg border-stone-300 text-sm focus:border-amber-800 focus:ring-amber-800">
                <option value="">Semua status</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-[#181512] text-amber-50 text-sm font-semibold hover:bg-stone-900 transition">Terapkan</button>
            <a href="{{ route('reports.index') }}" class="px-3 py-2 text-xs font-medium text-stone-500 hover:text-stone-900">Reset</a>
        </div>
    </form>
    <p class="text-[11px] text-stone-500 mt-3">
        Rentang tanggal memakai <span class="font-semibold">tanggal check-in</span>. Kartu ringkasan hanya menghitung reservasi
        berstatus Checked-In &amp; Checked-Out; tabel rincian mengikuti filter status.
    </p>
</div>

<!-- KPI -->
<div class="report-kpi-grid grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <x-stat-card tone="amber"
                 title="Total Pendapatan Terkonfirmasi"
                 value="Rp {{ number_format($kpi['revenue'], 0, ',', '.') }}"
                 trend="{{ $kpi['revenue'] > 0 ? 'Valid' : 'Rp 0' }}"
                 trend-direction="{{ $kpi['revenue'] > 0 ? 'up' : 'neutral' }}"
                 subtitle="{{ $period }}">
        <x-slot:icon>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
        </x-slot:icon>
    </x-stat-card>

    <x-stat-card tone="sky"
                 title="Total Malam Terjual"
                 value="{{ number_format($kpi['nights'], 0, ',', '.') }} Malam"
                 trend="{{ $kpi['nights'] > 0 ? 'Terjual' : 'Kosong' }}"
                 trend-direction="{{ $kpi['nights'] > 0 ? 'up' : 'neutral' }}"
                 subtitle="Akumulasi Kamar Terjual">
        <x-slot:icon>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
            </svg>
        </x-slot:icon>
    </x-stat-card>

    <x-stat-card tone="emerald"
                 title="Jumlah Transaksi"
                 value="{{ number_format($kpi['transactions'], 0, ',', '.') }} Reservasi"
                 trend="{{ $kpi['transactions'] > 0 ? 'Selesai' : '0 Data' }}"
                 trend-direction="{{ $kpi['transactions'] > 0 ? 'up' : 'neutral' }}"
                 subtitle="Checked-In & Checked-Out">
        <x-slot:icon>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="15" y2="17"/>
            </svg>
        </x-slot:icon>
    </x-stat-card>
</div>

<!-- Tabel Rincian -->
<div class="report-table-card svara-card overflow-hidden">
    <div class="report-table-header p-5 border-b border-stone-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-base font-semibold text-stone-900">Rincian Transaksi</h2>
            <p class="text-xs text-stone-500 mt-0.5 tabular-nums">
                {{ number_format($printMode ? $transactions->count() : $transactions->total(), 0, ',', '.') }} reservasi
                @if($status) berstatus {{ $statusLabels[$status] }} @endif
                pada {{ $period }}
            </p>
        </div>

        <div class="no-print print:hidden flex items-center gap-2 shrink-0">
            <a href="{{ $exportUrl }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-stone-300 bg-white text-xs font-semibold text-stone-800 hover:bg-stone-100 transition">
                <svg class="w-3.5 h-3.5 text-stone-500" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Export Excel
            </a>
            <a href="{{ $printUrl }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-[#181512] text-amber-50 text-xs font-semibold hover:bg-stone-900 transition">
                <svg class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>
                </svg>
                Cetak Laporan
            </a>
        </div>
    </div>

    @if($transactions->isEmpty())
        <div class="p-12 text-center">
            <p class="text-sm font-semibold text-stone-800">Tidak ada transaksi pada rentang ini.</p>
            <p class="text-xs text-stone-500 mt-1">Ubah rentang tanggal atau filter status.</p>
        </div>
    @else
        <div class="report-table-scroll overflow-x-auto">
            <table class="report-table w-full text-sm">
                <thead>
                    <tr class="bg-stone-50/70 border-b border-stone-200 text-left text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                        <th class="px-5 py-3">Kode Booking</th>
                        <th class="px-5 py-3">Tamu</th>
                        <th class="px-5 py-3">Kamar</th>
                        <th class="px-5 py-3">Check-In</th>
                        <th class="px-5 py-3">Check-Out</th>
                        <th class="px-5 py-3 text-right">Malam</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($transactions as $r)
                        <tr class="hover:bg-stone-50/50 transition">
                            <td class="px-5 py-3 font-mono text-xs font-semibold text-stone-900 tabular-nums whitespace-nowrap">{{ $r->booking_code }}</td>
                            <td class="report-col-wrap px-5 py-3 text-stone-700">{{ $r->user?->name ?? '—' }}</td>
                            <td class="report-col-wrap px-5 py-3 text-stone-700">
                                <span class="tabular-nums font-semibold text-stone-900">{{ $r->room?->room_number ?? '—' }}</span>
                                <span class="text-xs text-stone-500">· {{ $r->room?->roomType?->name }}</span>
                            </td>
                            <td class="px-5 py-3 text-stone-600 tabular-nums whitespace-nowrap">{{ $r->check_in_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-stone-600 tabular-nums whitespace-nowrap">{{ $r->check_out_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-right text-stone-700 tabular-nums whitespace-nowrap">{{ $r->total_nights }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-stone-900 tabular-nums whitespace-nowrap">Rp {{ number_format($r->total_price, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 whitespace-nowrap"><x-status-badge :status="$r->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-stone-50/90 border-t border-stone-200 text-xs font-semibold text-stone-900 tabular-nums">
                        <td colspan="5" class="px-5 py-3 text-right uppercase tracking-wider text-[11px] text-stone-500">
                            Total ({{ $transactions->count() }} baris ditampilkan)
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">{{ number_format($displayedNights, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">Rp {{ number_format($displayedTotal, 0, ',', '.') }}</td>
                        <td class="px-5 py-3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @unless($printMode)
            @if($transactions->hasPages())
                <div class="no-print print:hidden px-5 py-4 border-t border-stone-200">{{ $transactions->links() }}</div>
            @endif
        @endunless
    @endif
</div>

<!-- Footer dokumen cetak -->
<div class="hidden report-print-footer">
    <span>Dokumen internal Svara Hotel &amp; Suites — dihasilkan otomatis oleh sistem.</span>
    <span>Periode: {{ $period }}</span>
</div>

@if($printMode)
    @push('scripts')
        <script>
            window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
        </script>
    @endpush
@endif
@endsection