{{--
    Badge status pengaduan. Menerima nilai status mentah dari basis data
    (diajukan, diverifikasi, diproses, selesai, ditutup, ditolak) maupun nilai
    yang sudah dipetakan controller untuk tampilan (menunggu, ditinjau).

    <x-status-badge :status="$ticket->status" />
--}}
@props(['status'])

@php
    $map = [
        'diajukan'     => ['Menunggu', 'bg-slate-100 text-slate-700', 'bg-slate-500'],
        'menunggu'     => ['Menunggu', 'bg-slate-100 text-slate-700', 'bg-slate-500'],
        'diverifikasi' => ['Ditinjau', 'bg-info-subtle text-info-strong', 'bg-info'],
        'ditinjau'     => ['Ditinjau', 'bg-info-subtle text-info-strong', 'bg-info'],
        'diproses'     => ['Diproses', 'bg-warning-subtle text-warning-strong', 'bg-warning'],
        'selesai'      => ['Selesai', 'bg-success-subtle text-success-strong', 'bg-success'],
        'ditutup'      => ['Ditutup', 'bg-success-subtle text-success-strong', 'bg-success'],
        'ditolak'      => ['Ditolak', 'bg-danger-subtle text-danger-strong', 'bg-danger'],
    ];
    [$label, $wrap, $dot] = $map[strtolower((string) $status)] ?? $map['menunggu'];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold', $wrap]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}" aria-hidden="true"></span>
    {{ $label }}
</span>
