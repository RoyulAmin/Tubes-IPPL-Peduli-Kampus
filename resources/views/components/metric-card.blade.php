{{--
    Kartu metrik ringkas untuk dashboard.

    <x-metric-card label="Total Pengaduan" :value="$totalPengaduan" hint="Seluruh laporan" icon="inbox" tone="brand" />

    tone: brand | warning | info | success | neutral
--}}
@props([
    'label',
    'value' => 0,
    'hint'  => null,
    'icon'  => null,
    'tone'  => 'brand',
])

@php
    [$iconWrap, $accent] = match ($tone) {
        'warning' => ['bg-warning-subtle text-warning-strong', 'bg-warning'],
        'info'    => ['bg-info-subtle text-info-strong', 'bg-info'],
        'success' => ['bg-success-subtle text-success-strong', 'bg-success'],
        'neutral' => ['bg-slate-100 text-slate-600', 'bg-slate-400'],
        default   => ['bg-brand-subtle text-brand', 'bg-brand'],
    };
@endphp

<div {{ $attributes->class(['relative overflow-hidden rounded-2xl border border-line bg-surface p-4 shadow-card sm:p-5']) }}>
    <span class="absolute inset-x-0 top-0 h-0.5 {{ $accent }} opacity-80" aria-hidden="true"></span>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium leading-snug text-muted">{{ $label }}</p>
        @if ($icon)
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $iconWrap }}">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>
    <p class="mt-3 text-3xl font-bold leading-none tracking-tight tabular-nums text-ink">{{ $value }}</p>
    @if ($hint)
        <p class="mt-2 text-xs leading-snug text-muted">{{ $hint }}</p>
    @endif
</div>
