{{--
    Item navigasi untuk sidebar desktop dan bottom navigation mobile.

    <x-nav-item href="{{ route('dashboard') }}" icon="dashboard" :active="true">Dashboard</x-nav-item>
    <x-nav-item href="{{ route('notifikasi.index') }}" icon="bell" :count="3">Notifikasi</x-nav-item>
    <x-nav-item layout="bottom" href="..." icon="clipboard">Pengaduan</x-nav-item>
    <x-nav-item layout="fab" href="..." aria-label="Buat Pengaduan">Buat</x-nav-item>

    count: jumlah nyata (mis. notifikasi belum dibaca). Tidak ditampilkan bila 0.
    Item tanpa href dirender sebagai teks non-interaktif (fitur belum tersedia).
--}}
@props([
    'href'   => null,
    'icon'   => null,
    'active' => false,
    'count'  => 0,
    'layout' => 'sidebar',
])

@php
    $isBottom = $layout === 'bottom';
    $count = (int) $count;
    $countLabel = $count > 99 ? '99+' : (string) $count;

    $classes = $isBottom
        ? [
            'relative flex min-h-16 flex-1 flex-col items-center justify-center gap-1 px-1 pb-1.5 pt-2 text-[11px] leading-tight',
            'transition-colors duration-150 active:bg-canvas',
            'font-semibold text-brand' => $active,
            'font-medium text-muted hover:text-ink' => ! $active,
        ]
        : [
            'group relative flex h-11 items-center gap-3 rounded-xl px-3 text-sm transition-colors duration-150',
            'bg-brand-subtle font-semibold text-brand-deep' => $active,
            'font-medium text-slate-600 hover:bg-slate-100/80 hover:text-ink' => ! $active,
        ];
@endphp

@if ($layout === 'fab' && $href)
    {{-- Tombol aksi utama melingkar (bottom navigation mobile). Area sentuh selebar kolom, lingkaran 56px naik di atas bar. --}}
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif
       {{ $attributes->class(['group relative flex min-h-16 flex-1 flex-col items-center justify-end gap-1 px-1 pb-1.5 text-[11px] leading-tight focus-visible:outline-none']) }}>
        <span @class([
            'absolute -top-5 left-1/2 flex h-14 w-14 -translate-x-1/2 items-center justify-center rounded-full bg-brand-hero text-white',
            'shadow-[0_8px_20px_-6px_rgb(159_0_43/0.55),0_2px_6px_-2px_rgb(159_0_43/0.35)] ring-4 transition duration-200 ease-out',
            'group-hover:-translate-y-0.5 group-active:scale-95',
            'group-focus-visible:outline-2 group-focus-visible:outline-offset-4 group-focus-visible:outline-brand group-focus-visible:outline-solid',
            'ring-brand-subtle' => $active,
            'ring-surface' => ! $active,
        ])>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25"
                 stroke-linecap="round" aria-hidden="true" focusable="false" class="h-7 w-7">
                <path d="M12 5v14M5 12h14" />
            </svg>
            @if ($active)
                <span class="absolute -bottom-1 h-1.5 w-1.5 rounded-full bg-white ring-2 ring-brand" aria-hidden="true"></span>
            @endif
        </span>
        <span @class([
            'max-w-full truncate',
            'font-semibold text-brand' => $active,
            'font-medium text-muted group-hover:text-ink' => ! $active,
        ])>{{ $slot }}</span>
    </a>
@elseif (! $href)
    <span aria-disabled="true" title="Fitur ini belum tersedia"
          {{ $attributes->class(['flex h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-slate-400']) }}>
        @if ($icon)<x-icon :name="$icon" class="h-5 w-5" />@endif
        <span class="truncate">{{ $slot }}</span>
    </span>
@else
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class($classes) }}>
        @if ($isBottom)
            <span @class([
                'absolute inset-x-5 top-0 h-[3px] rounded-b-full transition-colors duration-150',
                'bg-brand' => $active,
                'bg-transparent' => ! $active,
            ]) aria-hidden="true"></span>
            <span @class([
                'relative flex h-8 w-12 items-center justify-center rounded-full transition-colors duration-150',
                'bg-brand-subtle' => $active,
            ])>
                @if ($icon)<x-icon :name="$icon" class="h-5 w-5" />@endif
                @if ($count > 0)
                    <span class="absolute -top-0.5 right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand px-1 text-[10px] font-bold text-white ring-2 ring-surface">{{ $countLabel }}</span>
                @endif
            </span>
            <span class="max-w-full truncate">{{ $slot }}</span>
        @else
            @if ($active)
                <span class="absolute inset-y-2 -left-3 w-1 rounded-r-full bg-brand" aria-hidden="true"></span>
            @endif
            @if ($icon)
                <x-icon :name="$icon" :class="'h-5 w-5 transition-colors duration-150 ' . ($active ? 'text-brand' : 'text-slate-400 group-hover:text-slate-600')" />
            @endif
            <span class="truncate">{{ $slot }}</span>
            @if ($count > 0)
                <span class="ml-auto rounded-full bg-brand px-2 py-0.5 text-[11px] font-bold tabular-nums text-white">{{ $countLabel }}</span>
            @endif
        @endif
        @if ($count > 0)
            <span class="sr-only">({{ $count }} belum dibaca)</span>
        @endif
    </a>
@endif
