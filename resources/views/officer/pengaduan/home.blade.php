{{--
    Antrean pengaduan untuk petugas (per divisi) dan Super Admin (seluruh divisi).
    Data dari OfficerComplaintController@index:
        $pengaduan : LengthAwarePaginator item ['kode', 'judul', 'kategori', 'tanggal', 'status', 'prioritas']
        $jumlah    : ['semua', 'perlu-aksi', 'diproses', 'selesai'] (jumlah nyata)
        $kategori  : [kode => nama] kategori yang dapat difilter
    Query string: ?q=&status=&kategori=&page=
--}}
@extends('layouts.app')

@section('title', Auth::user()?->isSuperAdmin() ? 'Semua Pengaduan' : 'Pengaduan Masuk')

@section('content')
@php
    $isSuperAdmin = Auth::user()?->isSuperAdmin() ?? false;
    $status   = (string) request('status', 'semua');
    $cari     = (string) request('q', '');
    $terpilih = (string) request('kategori', '');
    $jumlah   = $jumlah ?? [];
    $kategori = $kategori ?? [];
    $hasFilter = $cari !== '' || $terpilih !== '' || $status !== 'semua';

    $tabs = [
        'semua'      => ['Semua', $jumlah['semua'] ?? null],
        'perlu-aksi' => ['Perlu ditinjau', $jumlah['perlu-aksi'] ?? null],
        'diproses'   => ['Diproses', $jumlah['diproses'] ?? null],
        'selesai'    => ['Selesai', $jumlah['selesai'] ?? null],
        'ditolak'    => ['Ditolak', null],
    ];

    $tabUrl = fn (string $key): string => request()->fullUrlWithQuery([
        'status' => $key === 'semua' ? null : $key,
        'page'   => null,
    ]);
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header
        :title="$isSuperAdmin ? 'Semua Pengaduan' : 'Pengaduan Masuk'"
        :description="$isSuperAdmin
            ? 'Pantau dan kelola pengaduan dari seluruh divisi kampus.'
            : 'Antrean pengaduan divisi Anda. Tinjau laporan baru dan perbarui status penanganannya.'">
        <x-slot:actions>
            <div class="flex items-center gap-3 rounded-xl border border-warning/30 bg-warning-subtle px-3.5 py-2">
                <x-icon name="clock" class="h-4 w-4 text-warning-strong" />
                <p class="text-sm text-ink"><span class="font-bold tabular-nums">{{ $jumlah['perlu-aksi'] ?? 0 }}</span> perlu ditinjau</p>
            </div>
        </x-slot:actions>
    </x-page-header>

    {{-- Pencarian & filter --}}
    <div class="space-y-4 rounded-2xl border border-line bg-surface p-4 shadow-card sm:p-5">
        <form method="GET" action="{{ url()->current() }}" class="grid gap-3 md:grid-cols-12" role="search">
            @if ($status !== 'semua')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <div @class(['relative', 'md:col-span-7' => $isSuperAdmin, 'md:col-span-10' => ! $isSuperAdmin])>
                <label for="q" class="sr-only">Cari judul atau kode tiket</label>
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-muted" />
                <input type="search" id="q" name="q" value="{{ $cari }}" placeholder="Cari judul atau kode tiket"
                       class="block h-11 w-full rounded-lg border border-line bg-surface pl-10 pr-3 text-sm text-ink placeholder:text-slate-400 transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
            </div>

            @if ($isSuperAdmin)
                <div class="relative md:col-span-3">
                    <label for="kategori" class="sr-only">Filter kategori</label>
                    <select id="kategori" name="kategori"
                            class="block h-11 w-full appearance-none rounded-lg border border-line bg-surface pl-3.5 pr-10 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                        <option value="">Semua kategori</option>
                        @foreach ($kategori as $key => $label)
                            <option value="{{ $key }}" @selected($terpilih === (string) $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                </div>
            @endif

            <div class="md:col-span-2">
                <x-button type="submit" class="w-full" icon="search">Cari</x-button>
            </div>
        </form>

        <div class="flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
            <nav aria-label="Filter status" class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                <ul class="flex w-max gap-2">
                    @foreach ($tabs as $key => [$label, $count])
                        @php $aktif = $status === $key; @endphp
                        <li>
                            <a href="{{ $tabUrl($key) }}" @if ($aktif) aria-current="true" @endif
                               @class([
                                   'inline-flex h-9 items-center gap-2 whitespace-nowrap rounded-lg border px-3 text-sm transition-colors duration-150',
                                   'border-brand bg-brand font-semibold text-white shadow-brand' => $aktif,
                                   'border-line bg-surface font-medium text-slate-600 hover:border-slate-300 hover:text-ink' => ! $aktif,
                               ])>
                                {{ $label }}
                                @if ($count !== null)
                                    <span @class([
                                        'rounded-md px-1.5 text-xs font-bold tabular-nums',
                                        'bg-white/20 text-white' => $aktif,
                                        'bg-slate-100 text-slate-600' => ! $aktif,
                                    ])>{{ $count }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            @if ($hasFilter)
                <a href="{{ url()->current() }}" class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-lg px-2 py-1 text-sm font-semibold text-brand transition-colors duration-150 hover:bg-brand-subtle sm:self-auto">
                    <x-icon name="x-mark" class="h-4 w-4" /> Hapus filter
                </a>
            @endif
        </div>
    </div>

    @if ($pengaduan->isEmpty())
        @if ($hasFilter)
            <x-empty-state title="Tidak ada pengaduan yang cocok" description="Ubah kata kunci, status, atau kategori untuk melihat pengaduan lain." icon="search">
                <x-button variant="secondary" :href="url()->current()" icon="x-mark">Hapus filter</x-button>
            </x-empty-state>
        @else
            <x-empty-state title="Belum ada pengaduan"
                           :description="$isSuperAdmin ? 'Belum ada pengaduan yang tercatat di sistem.' : 'Belum ada pengaduan yang masuk ke divisi Anda.'"
                           icon="inbox" />
        @endif
    @else
        {{-- Tabel (desktop) --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface shadow-card lg:block">
            <table class="w-full min-w-[56rem] table-fixed text-left text-sm">
                <caption class="sr-only">Daftar pengaduan</caption>
                <thead class="border-b border-line bg-slate-50/80 text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="w-44 px-5 py-3">Kode</th>
                        <th scope="col" class="px-5 py-3">Pengaduan</th>
                        <th scope="col" class="w-32 px-5 py-3">Tanggal</th>
                        <th scope="col" class="w-28 px-5 py-3">Prioritas</th>
                        <th scope="col" class="w-32 px-5 py-3">Status</th>
                        <th scope="col" class="w-36 px-5 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($pengaduan as $item)
                        @php $item = (object) $item; @endphp
                        <tr class="transition-colors duration-150 hover:bg-canvas">
                            <td class="px-5 py-4 align-top">
                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $item->kode }}</span>
                            </td>
                            <td class="px-5 py-4 align-top">
                                <p class="font-semibold leading-snug break-words text-ink">{{ $item->judul }}</p>
                                <p class="mt-1 text-xs text-muted">{{ $item->kategori }}</p>
                            </td>
                            <td class="px-5 py-4 align-top text-slate-600">{{ $item->tanggal }}</td>
                            <td class="px-5 py-4 align-top">
                                @if ($item->prioritas)
                                    <x-priority-badge :priority="$item->prioritas" />
                                @else
                                    <span class="text-xs text-muted">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-top"><x-status-badge :status="$item->status" /></td>
                            <td class="px-5 py-4 text-right align-top">
                                <a href="{{ route('petugas.pengaduan.show', $item->kode) }}"
                                   class="inline-flex min-h-9 items-center gap-1 whitespace-nowrap rounded-lg px-2.5 py-1 text-sm font-semibold text-brand transition-colors duration-150 hover:bg-brand-subtle"
                                   aria-label="Tangani pengaduan {{ $item->kode }}">
                                    Tangani <x-icon name="chevron-right" class="h-4 w-4" />
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kartu (mobile & tablet) --}}
        <ul class="grid gap-3 sm:grid-cols-2 lg:hidden">
            @foreach ($pengaduan as $item)
                @php $item = (object) $item; @endphp
                <li>
                    <a href="{{ route('petugas.pengaduan.show', $item->kode) }}"
                       class="flex h-full flex-col rounded-2xl border border-line bg-surface p-4 shadow-card transition duration-150 active:scale-[0.99] active:bg-canvas">
                        <div class="flex items-start justify-between gap-3">
                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $item->kode }}</span>
                            <x-status-badge :status="$item->status" />
                        </div>
                        <p class="mt-3 text-[15px] font-semibold leading-snug break-words text-ink">{{ $item->judul }}</p>
                        <p class="mt-1 text-xs text-muted">{{ $item->kategori }} &middot; {{ $item->tanggal }}</p>
                        <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                            @if ($item->prioritas)
                                <x-priority-badge :priority="$item->prioritas" />
                            @else
                                <span></span>
                            @endif
                            <span class="inline-flex items-center gap-0.5 text-sm font-semibold text-brand">Tangani <x-icon name="chevron-right" class="h-4 w-4" /></span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$pengaduan" label="pengaduan" />
    @endif
</div>
@endsection
