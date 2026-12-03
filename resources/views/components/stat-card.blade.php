@props([
    'title',
    'value',
    'subtitle' => null,
    'trend' => null,
    'trendDirection' => 'up',
    'tone' => 'amber',
])

@php
    $toneClass = match ($tone) {
        'rose' => 'svara-stat-rose',
        'emerald' => 'svara-stat-emerald',
        'sky' => 'svara-stat-sky',
        'stone' => 'svara-stat-stone',
        default => 'svara-stat-amber',
    };

    $trendTone = match ($trendDirection) {
        'down' => 'text-rose-700',
        'neutral' => 'text-stone-500',
        default => 'text-emerald-700',
    };
@endphp

<div {{ $attributes->merge([
    'class' => "svara-stat {$toneClass} p-5 flex flex-col justify-between"
]) }}>
    <div class="relative flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[13px] font-semibold text-stone-700 truncate">{{ $title }}</p>
            <p class="mt-2.5 text-xl sm:text-2xl font-bold tracking-tight text-stone-900 tabular-nums leading-tight whitespace-nowrap">
                {{ $value }}
            </p>
        </div>

        @isset($icon)
            <div class="svara-stat-chip">
                {{ $icon }}
            </div>
        @endisset
    </div>

    @if($trend || $subtitle)
        <div class="relative mt-4 flex items-center gap-1.5 text-xs min-w-0">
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
                <span class="text-[11px] font-medium uppercase tracking-wider text-stone-500 truncate">
                    {{ $subtitle }}
                </span>
            @endif
        </div>
    @endif

    @isset($icon)
        <div class="svara-stat-mark" aria-hidden="true">
            {{ $icon }}
        </div>
    @endisset
</div>
