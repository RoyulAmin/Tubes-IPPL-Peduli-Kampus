{{--
    Badge prioritas pengaduan (rendah, sedang, tinggi).

    <x-priority-badge :priority="$ticket->prioritas" />
--}}
@props(['priority'])

@php
    $map = [
        'rendah' => ['Rendah', 'border-line bg-surface text-slate-600'],
        'sedang' => ['Sedang', 'border-warning/30 bg-warning-subtle text-warning-strong'],
        'tinggi' => ['Tinggi', 'border-danger/30 bg-danger-subtle text-danger-strong'],
    ];
    [$label, $classes] = $map[strtolower((string) $priority)] ?? $map['sedang'];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold', $classes]) }}>
    <span class="sr-only">Prioritas </span>{{ $label }}
</span>
