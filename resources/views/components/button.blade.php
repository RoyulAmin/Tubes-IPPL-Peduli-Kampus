{{--
    Tombol standar. Dengan atribut href akan dirender sebagai tautan <a>.

    <x-button>Simpan</x-button>
    <x-button variant="secondary" href="{{ route('pengaduan.index') }}" icon="arrow-left">Kembali</x-button>
    <x-button variant="danger" type="submit">Tolak</x-button>

    variant: primary | secondary | ghost | danger | light (untuk latar merah)
    size:    sm | md | lg
--}}
@props([
    'variant' => 'primary',
    'size'    => 'md',
    'href'    => null,
    'type'    => 'button',
    'icon'    => null,
])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-xl font-semibold whitespace-nowrap',
        'transition duration-150 ease-out active:translate-y-px',
        'disabled:cursor-not-allowed disabled:opacity-60 disabled:active:translate-y-0',
        match ($size) {
            'sm'    => 'h-9 px-3 text-sm',
            'lg'    => 'h-12 px-5 text-base',
            default => 'h-11 px-4 text-sm',
        },
        match ($variant) {
            'secondary' => 'border border-line bg-surface text-ink shadow-card hover:border-slate-300 hover:bg-canvas',
            'ghost'     => 'text-muted hover:bg-canvas hover:text-ink',
            'danger'    => 'bg-danger text-white hover:bg-danger-strong',
            'light'     => 'bg-white text-brand-deep shadow-card hover:bg-brand-subtle',
            default     => 'bg-brand text-white shadow-brand hover:bg-brand-hover',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="h-4 w-4" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="h-4 w-4" />@endif
        {{ $slot }}
    </button>
@endif
