@props([
    'title',
    'value',
    'subtitle' => null,
    'trend' => null,
    'trendDirection' => 'up',
    'tone' => 'amber',
])

@php
    $badgeTone = match ($tone) {
        'rose' => 'bg-rose-50 text-rose-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'stone' => 'bg-stone-100 text-stone-600',
        default => 'bg-amber-50 text-amber-600',
    };

    $trendTone = match ($trendDirection) {
        'down' => 'text-rose-600',
        'neutral' => 'text-stone-500',
        default => 'text-emerald-600',
    };
@endphp

<div {{ $attributes->merge([
    'class' => 'bg-white border border-stone-200 rounded-2xl p-5 flex flex-col justify-between transition-colors hover:border-stone-300'
]) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[13px] font-medium text-stone-600 truncate">{{ $title }}</p>
            <p class="mt-2.5 text-xl sm:text-2xl font-bold tracking-tight text-stone-900 tabular-nums leading-tight whitespace-nowrap">
                {{ $value }}
            </p>
        </div>

        @isset($icon)
            <div class="w-9 h-9 rounded-full {{ $badgeTone }} flex items-center justify-center shrink-0">
                {{ $icon }}
            </div>
        @endisset
    </div>

    @if($trend || $subtitle)
        <div class="mt-4 flex items-center gap-1.5 text-xs min-w-0">
            @if($trend)
                <span class="inline-flex items-center gap-1 font-semibold {{ $trendTone }} tabular-nums shrink-0">
                    @if($trendDirection === 'up')
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <polyline points="23 6 13.5 15.5 8.5 10.5 1 18" />
                            <polyline points="17 6 23 6 23 12" />
                        </svg>
                    @elseif($trendDirection === 'down')
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <polyline points="23 18 13.5 8.5 8.5 13.5 1 6" />
                            <polyline points="17 18 23 18 23 12" />
                        </svg>
                    @else
                        <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span>
                    @endif
                    <span>{{ $trend }}</span>
                </span>
            @endif

            @if($subtitle)
                <span class="text-[11px] font-medium uppercase tracking-wider text-stone-400 truncate">
                    {{ $subtitle }}
                </span>
            @endif
        </div>
    @endif
</div>