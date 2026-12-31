{{--
    Analitik Eksekutif Super Admin (AdminController@analytics, AnalyticsService::getExecutiveSummary).

    $analytics = [
        'periode'    => ['from' => ?string, 'to' => ?string],
        'ringkasan'  => [total_tiket, menunggu, diproses, selesai, ditolak, rata_rata_respons_menit?,
                         rata_rata_penyelesaian_menit?, rata_rata_rating?, total_dirating],
        'per_divisi' => list<[category_id, kode, nama, total_tiket, menunggu, diproses, selesai, ditolak,
                         rata_rata_respons_menit?, rata_rata_penyelesaian_menit?, rata_rata_rating?, total_dirating]>,
        'kinerja_ai' => [total_klasifikasi, menunggu, sesuai, dikoreksi, tingkat_akurasi_persen?, rata_rata_confidence?],
    ]
    Semantik: "menunggu" = diajukan + diverifikasi, "selesai" = selesai + ditutup.
    Nilai null berarti belum ada data; tidak ada metrik turunan yang dikarang di halaman ini.
--}}
@extends('layouts.app')

@section('title', 'Analitik Eksekutif')

@section('content')
@php
    $periode = $analytics['periode'] ?? ['from' => null, 'to' => null];
    $ringkasan = $analytics['ringkasan'] ?? [];
    $perDivisi = collect($analytics['per_divisi'] ?? []);
    $ai = $analytics['kinerja_ai'] ?? [];

    $formatDate = static fn (?string $date): ?string => $date ? \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('j F Y') : null;
    $from = $formatDate($periode['from'] ?? null);
    $to = $formatDate($periode['to'] ?? null);
    $periodeLabel = match (true) {
        $from && $to => $from . ' sampai ' . $to,
        (bool) $from => 'Sejak ' . $from,
        (bool) $to   => 'Hingga ' . $to,
        default      => 'Seluruh periode',
    };

    $number = static fn ($value): string => number_format((int) $value, 0, ',', '.');
    $decimal = static fn ($value, int $precision = 1): string => number_format((float) $value, $precision, ',', '.');

    $statusSegments = static fn (array $row): array => [
        ['label' => 'Menunggu', 'value' => $row['menunggu'] ?? 0, 'color' => 'bg-slate-400'],
        ['label' => 'Diproses', 'value' => $row['diproses'] ?? 0, 'color' => 'bg-warning'],
        ['label' => 'Selesai', 'value' => $row['selesai'] ?? 0, 'color' => 'bg-success'],
        ['label' => 'Ditolak', 'value' => $row['ditolak'] ?? 0, 'color' => 'bg-danger'],
    ];
    $divisionLabel = static fn (array $row): string => ($row['kode'] ?? '') === 'ANM' ? 'Lainnya (Anomali)' : (string) ($row['nama'] ?? '-');

    $totalTiket = (int) ($ringkasan['total_tiket'] ?? 0);
    $totalAi = (int) ($ai['total_klasifikasi'] ?? 0);
    $reviewedAi = (int) ($ai['sesuai'] ?? 0) + (int) ($ai['dikoreksi'] ?? 0);
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Analitik Eksekutif" :description="'Ringkasan kinerja penanganan pengaduan kampus. Periode: ' . $periodeLabel . '.'" />

    {{-- Filter periode (GET from, to) --}}
    <form method="GET" action="{{ route('admin.analytics') }}" class="rounded-2xl border border-line bg-surface p-4 shadow-card sm:p-5"
          aria-label="Filter periode analitik">
        <div class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <x-form.input name="from" type="date" label="Dari tanggal" :value="$periode['from'] ?? null" />
            <x-form.input name="to" type="date" label="Sampai tanggal" :value="$periode['to'] ?? null" />
            <div class="flex gap-2">
                <x-button type="submit" icon="calendar" class="flex-1 sm:flex-none">Terapkan</x-button>
                @if (($periode['from'] ?? null) || ($periode['to'] ?? null))
                    <x-button variant="ghost" href="{{ route('admin.analytics') }}">Reset</x-button>
                @endif
            </div>
        </div>
        <p class="mt-3 text-xs text-muted">Kosongkan kedua tanggal untuk melihat seluruh periode. Tiket dihitung berdasarkan tanggal dibuat.</p>
    </form>

    {{-- Ringkasan --}}
    <section aria-labelledby="judul-ringkasan" class="space-y-4">
        <h2 id="judul-ringkasan" class="text-base font-bold text-ink">Ringkasan pengaduan</h2>
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-5">
            <x-metric-card label="Total tiket" :value="$number($totalTiket)" icon="inbox" tone="brand" class="col-span-2 lg:col-span-1" />
            <x-metric-card label="Menunggu" :value="$number($ringkasan['menunggu'] ?? 0)" hint="Diajukan & ditinjau" icon="clock" tone="neutral" />
            <x-metric-card label="Diproses" :value="$number($ringkasan['diproses'] ?? 0)" icon="arrow-path" tone="warning" />
            <x-metric-card label="Selesai" :value="$number($ringkasan['selesai'] ?? 0)" hint="Termasuk tiket ditutup" icon="check-circle" tone="success" />
            <x-metric-card label="Ditolak" :value="$number($ringkasan['ditolak'] ?? 0)" icon="x-circle" tone="neutral" />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-2xl border border-line bg-surface p-5 shadow-card lg:col-span-1">
                <p class="text-sm font-semibold text-ink">Distribusi status</p>
                @if ($totalTiket > 0)
                    <x-stacked-bar class="mt-4" label="Distribusi status seluruh tiket" :segments="$statusSegments($ringkasan)" />
                @else
                    <p class="mt-3 text-sm text-muted">Belum ada tiket pada periode ini.</p>
                @endif
            </div>
            <dl class="grid gap-4 sm:grid-cols-3 lg:col-span-2">
                <div class="rounded-2xl border border-line bg-surface p-5 shadow-card">
                    <dt class="text-sm font-medium text-muted">Rata-rata respons pertama</dt>
                    <dd class="mt-2 text-xl font-bold tracking-tight text-ink"><x-duration :minutes="$ringkasan['rata_rata_respons_menit'] ?? null" /></dd>
                    <dd class="mt-1 text-xs text-muted">Dari tiket yang sudah direspons</dd>
                </div>
                <div class="rounded-2xl border border-line bg-surface p-5 shadow-card">
                    <dt class="text-sm font-medium text-muted">Rata-rata penyelesaian</dt>
                    <dd class="mt-2 text-xl font-bold tracking-tight text-ink"><x-duration :minutes="$ringkasan['rata_rata_penyelesaian_menit'] ?? null" /></dd>
                    <dd class="mt-1 text-xs text-muted">Dari tiket yang sudah diselesaikan</dd>
                </div>
                <div class="rounded-2xl border border-line bg-surface p-5 shadow-card">
                    <dt class="text-sm font-medium text-muted">Rata-rata rating</dt>
                    <dd class="mt-2 text-xl font-bold tracking-tight text-ink">
                        @if (($ringkasan['rata_rata_rating'] ?? null) !== null)
                            {{ $decimal($ringkasan['rata_rata_rating'], 2) }}<span class="text-sm font-semibold text-muted"> / 5</span>
                        @else
                            Belum ada data
                        @endif
                    </dd>
                    <dd class="mt-1 text-xs text-muted">Dari {{ $number($ringkasan['total_dirating'] ?? 0) }} tiket yang dirating</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- Kinerja per divisi --}}
    <section aria-labelledby="judul-divisi" class="space-y-4">
        <div>
            <h2 id="judul-divisi" class="text-base font-bold text-ink">Kinerja per divisi</h2>
            <p class="mt-0.5 text-sm text-muted">Seluruh kategori divisi, termasuk yang belum memiliki tiket pada periode ini.</p>
        </div>

        @if ($perDivisi->isEmpty())
            <x-empty-state title="Belum ada data divisi" description="Kategori divisi belum terdaftar." icon="building" />
        @else
            {{-- Tabel (tablet & desktop) --}}
            <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface shadow-card md:block">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <caption class="sr-only">Kinerja penanganan per divisi, periode {{ $periodeLabel }}</caption>
                    <thead class="border-b border-line bg-slate-50 text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Divisi</th>
                            <th scope="col" class="px-4 py-3 text-right">Total</th>
                            <th scope="col" class="w-56 px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Respons</th>
                            <th scope="col" class="px-4 py-3">Penyelesaian</th>
                            <th scope="col" class="px-4 py-3">Rating</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($perDivisi as $row)
                            <tr class="align-top">
                                <th scope="row" class="px-4 py-3.5 font-semibold text-ink">
                                    {{ $divisionLabel($row) }}
                                    <span class="mt-0.5 block text-xs font-medium text-muted">{{ $row['kode'] }}</span>
                                </th>
                                <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-ink">{{ $number($row['total_tiket']) }}</td>
                                <td class="px-4 py-3.5">
                                    @if ((int) $row['total_tiket'] > 0)
                                        <x-stacked-bar :label="'Status tiket ' . $divisionLabel($row)" :segments="$statusSegments($row)" />
                                    @else
                                        <span class="text-xs text-muted">Belum ada tiket</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-ink"><x-duration :minutes="$row['rata_rata_respons_menit']" empty="-" /></td>
                                <td class="px-4 py-3.5 text-ink"><x-duration :minutes="$row['rata_rata_penyelesaian_menit']" empty="-" /></td>
                                <td class="px-4 py-3.5 text-ink">
                                    @if ($row['rata_rata_rating'] !== null)
                                        <span class="font-semibold">{{ $decimal($row['rata_rata_rating'], 2) }}</span>
                                        <span class="block text-xs text-muted">{{ $number($row['total_dirating']) }} rating</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu (mobile) --}}
            <ul class="space-y-3 md:hidden">
                @foreach ($perDivisi as $row)
                    <li class="rounded-2xl border border-line bg-surface p-4 shadow-card">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold break-words text-ink">{{ $divisionLabel($row) }}</p>
                                <p class="text-xs text-muted">{{ $row['kode'] }}</p>
                            </div>
                            <p class="shrink-0 text-right"><span class="block text-xl font-bold tabular-nums text-ink">{{ $number($row['total_tiket']) }}</span><span class="text-xs text-muted">tiket</span></p>
                        </div>
                        @if ((int) $row['total_tiket'] > 0)
                            <x-stacked-bar class="mt-3" :label="'Status tiket ' . $divisionLabel($row)" :segments="$statusSegments($row)" />
                        @endif
                        <dl class="mt-3 grid grid-cols-3 gap-2 border-t border-line pt-3 text-xs">
                            <div><dt class="text-muted">Respons</dt><dd class="mt-0.5 font-semibold text-ink"><x-duration :minutes="$row['rata_rata_respons_menit']" empty="-" /></dd></div>
                            <div><dt class="text-muted">Penyelesaian</dt><dd class="mt-0.5 font-semibold text-ink"><x-duration :minutes="$row['rata_rata_penyelesaian_menit']" empty="-" /></dd></div>
                            <div><dt class="text-muted">Rating</dt><dd class="mt-0.5 font-semibold text-ink">{{ $row['rata_rata_rating'] !== null ? $decimal($row['rata_rata_rating'], 2) : '-' }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Kinerja AI --}}
    <section aria-labelledby="judul-ai" class="rounded-2xl border border-info/20 bg-info-subtle/60 p-5 sm:p-6">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-surface text-info-strong shadow-card"><x-icon name="sparkles" class="h-5 w-5" /></span>
            <div class="min-w-0">
                <h2 id="judul-ai" class="text-base font-bold text-ink">Kinerja klasifikasi IndoBERT</h2>
                <p class="mt-0.5 text-sm text-slate-700">Berdasarkan hasil tinjauan petugas terhadap rekomendasi AI.</p>
            </div>
        </div>

        @if ($totalAi === 0)
            <p class="mt-5 rounded-xl bg-surface px-4 py-3 text-sm text-muted">Belum ada hasil klasifikasi AI pada periode ini.</p>
        @else
            <div class="mt-5 grid gap-4 lg:grid-cols-3">
                <dl class="grid grid-cols-2 gap-3 lg:col-span-2 sm:grid-cols-4">
                    <div class="rounded-xl bg-surface p-4 shadow-card">
                        <dt class="text-xs font-medium text-muted">Total klasifikasi</dt>
                        <dd class="mt-1.5 text-2xl font-bold tabular-nums text-ink">{{ $number($totalAi) }}</dd>
                    </div>
                    <div class="rounded-xl bg-surface p-4 shadow-card">
                        <dt class="text-xs font-medium text-muted">Akurasi tinjauan</dt>
                        <dd class="mt-1.5 text-2xl font-bold tabular-nums text-ink">
                            @if (($ai['tingkat_akurasi_persen'] ?? null) !== null)
                                {{ $decimal($ai['tingkat_akurasi_persen'], 1) }}%
                            @else
                                <span class="text-base">Belum ada</span>
                            @endif
                        </dd>
                    </div>
                    <div class="rounded-xl bg-surface p-4 shadow-card">
                        <dt class="text-xs font-medium text-muted">Rata-rata keyakinan</dt>
                        <dd class="mt-1.5 text-2xl font-bold tabular-nums text-ink">
                            @if (($ai['rata_rata_confidence'] ?? null) !== null)
                                {{ $decimal((float) $ai['rata_rata_confidence'] * 100, 1) }}%
                            @else
                                <span class="text-base">Belum ada</span>
                            @endif
                        </dd>
                    </div>
                    <div class="rounded-xl bg-surface p-4 shadow-card">
                        <dt class="text-xs font-medium text-muted">Menunggu tinjauan</dt>
                        <dd class="mt-1.5 text-2xl font-bold tabular-nums text-ink">{{ $number($ai['menunggu'] ?? 0) }}</dd>
                    </div>
                </dl>
                <div class="rounded-xl bg-surface p-4 shadow-card">
                    <p class="text-sm font-semibold text-ink">Status tinjauan</p>
                    <x-stacked-bar class="mt-3" label="Status tinjauan klasifikasi AI" :segments="[
                        ['label' => 'Sesuai', 'value' => $ai['sesuai'] ?? 0, 'color' => 'bg-success'],
                        ['label' => 'Dikoreksi', 'value' => $ai['dikoreksi'] ?? 0, 'color' => 'bg-warning'],
                        ['label' => 'Menunggu', 'value' => $ai['menunggu'] ?? 0, 'color' => 'bg-slate-300'],
                    ]" />
                </div>
            </div>
            <p class="mt-4 text-xs leading-relaxed text-slate-700">
                Akurasi tinjauan = jumlah "sesuai" dibagi jumlah klasifikasi yang telah ditinjau ({{ $number($reviewedAi) }} dari {{ $number($totalAi) }}).
                Klasifikasi yang masih menunggu tinjauan tidak dihitung. Rata-rata keyakinan adalah skor model, bukan ukuran ketepatan.
            </p>
        @endif
    </section>

    <p class="text-xs leading-relaxed text-muted">
        Status "Menunggu" mencakup tiket diajukan dan ditinjau; "Selesai" mencakup tiket selesai dan ditutup.
        Rata-rata waktu hanya dihitung dari tiket yang sudah memiliki respons pertama atau tanggal penyelesaian.
    </p>
</div>
@endsection
