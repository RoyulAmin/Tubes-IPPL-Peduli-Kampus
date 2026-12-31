{{--
    Pesan umpan balik (sukses, galat, peringatan, informasi).

    <x-alert type="success">Pengaduan berhasil dikirim.</x-alert>
    <x-alert type="error" title="Periksa kembali isian Anda">...</x-alert>

    type: success | error | warning | info
--}}
@props([
    'type'  => 'info',
    'title' => null,
])

@php
    [$wrap, $iconColor, $icon] = match ($type) {
        'success' => ['border-success/25 bg-success-subtle', 'text-success-strong', 'check-circle'],
        'error'   => ['border-danger/25 bg-danger-subtle', 'text-danger-strong', 'alert-circle'],
        'warning' => ['border-warning/30 bg-warning-subtle', 'text-warning-strong', 'alert-circle'],
        default   => ['border-info/20 bg-info-subtle', 'text-info-strong', 'light-bulb'],
    };
@endphp

<div role="{{ $type === 'error' ? 'alert' : 'status' }}"
     {{ $attributes->class(['flex items-start gap-3 rounded-xl border px-4 py-3.5', $wrap]) }}>
    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 {{ $iconColor }}" />
    <div class="min-w-0 flex-1 text-sm leading-relaxed text-ink">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div @class(['mt-1' => $title])>{{ $slot }}</div>
    </div>
</div>
