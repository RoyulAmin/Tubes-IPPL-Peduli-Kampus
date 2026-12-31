{{--
    Bar bertumpuk sederhana (CSS) untuk distribusi jumlah nyata dari backend.
    Lebar segmen = nilai / total; total = jumlah seluruh segmen (bukan pembagi lain).
    Bila total 0, bar kosong ditampilkan tanpa segmen.

    <x-stacked-bar label="Distribusi status" :segments="[
        ['label' => 'Selesai', 'value' => 12, 'color' => 'bg-success'],
        ['label' => 'Diproses', 'value' => 4, 'color' => 'bg-warning'],
    ]" />

    legend: tampilkan legenda dengan jumlah per segmen.
--}}
@props([
    'segments' => [],
    'label'    => 'Distribusi',
    'legend'   => true,
])

@php
    $segments = collect($segments)->map(static fn (array $s): array => [
        'label' => (string) $s['label'],
        'value' => max(0, (int) $s['value']),
        'color' => (string) $s['color'],
    ]);
    $total = (int) $segments->sum('value');
    $summary = $label . ': ' . ($total > 0
        ? $segments->map(static fn (array $s): string => $s['label'] . ' ' . $s['value'])->implode(', ') . ' dari total ' . $total
        : 'belum ada data');
@endphp

<div {{ $attributes }}>
    <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $summary }}">
        @if ($total > 0)
            @foreach ($segments as $segment)
                @if ($segment['value'] > 0)
                    <span class="h-full {{ $segment['color'] }}" style="width: {{ round($segment['value'] / $total * 100, 2) }}%"></span>
                @endif
            @endforeach
        @endif
    </div>
    @if ($legend)
        <ul class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-muted" aria-hidden="true">
            @foreach ($segments as $segment)
                <li class="flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full {{ $segment['color'] }}"></span>
                    {{ $segment['label'] }} <span class="font-semibold tabular-nums text-ink">{{ $segment['value'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
