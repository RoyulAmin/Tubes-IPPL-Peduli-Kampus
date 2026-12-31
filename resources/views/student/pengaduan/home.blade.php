{{--
    Daftar pengaduan milik mahasiswa.
    Data dari StudentComplaintController@index:
        $filter    : semua | ditinjau | diproses | selesai
        $jumlah    : ['semua', 'ditinjau', 'diproses', 'selesai'] (jumlah nyata)
        $pengaduan : array item ['kode', 'judul', 'kategori', 'tanggal', 'status']
--}}
@extends('layouts.app')

@section('title', 'Pengaduan Saya')

@section('content')
@php
    $filter = $filter ?? 'semua';
    $jumlah = $jumlah ?? [];
    $items = collect($pengaduan ?? [])->map(fn ($item) => (object) $item);

    // Label disesuaikan dengan cakupan filter di controller:
    // "ditinjau" mencakup status diajukan dan diverifikasi.
    $tabs = [
        'semua'    => 'Semua',
        'ditinjau' => 'Menunggu tinjauan',
        'diproses' => 'Diproses',
        'selesai'  => 'Selesai',
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Pengaduan Saya" description="Riwayat laporan yang Anda kirim beserta status penanganannya.">
        <x-slot:actions>
            <x-button :href="route('pengaduan.create')" icon="plus" class="w-full sm:w-auto">Buat Pengaduan</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter status --}}
    <nav aria-label="Filter status pengaduan" class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <ul class="flex w-max gap-2 sm:w-auto sm:flex-wrap">
            @foreach ($tabs as $key => $label)
                @php $aktif = $filter === $key; @endphp
                <li>
                    <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'semua' ? null : $key]) }}"
                       @if ($aktif) aria-current="true" @endif
                       @class([
                           'inline-flex h-10 items-center gap-2 whitespace-nowrap rounded-xl border px-3.5 text-sm transition-colors duration-150',
                           'border-brand bg-brand text-white shadow-brand font-semibold' => $aktif,
                           'border-line bg-surface font-medium text-slate-600 hover:border-slate-300 hover:text-ink' => ! $aktif,
                       ])>
                        {{ $label }}
                        <span @class([
                            'rounded-md px-1.5 text-xs font-bold tabular-nums',
                            'bg-white/20 text-white' => $aktif,
                            'bg-slate-100 text-slate-600' => ! $aktif,
                        ])>{{ $jumlah[$key] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    @if ($items->isEmpty())
        @if ($filter !== 'semua')
            <x-empty-state title="Tidak ada pengaduan pada status ini"
                           description="Coba lihat status lain atau tampilkan semua pengaduan Anda." icon="search">
                <x-button variant="secondary" :href="route('pengaduan.index')">Tampilkan semua</x-button>
            </x-empty-state>
        @else
            <x-empty-state title="Belum ada pengaduan"
                           description="Laporkan kendala fasilitas atau layanan kampus. Pengaduan Anda akan tercatat di sini." icon="clipboard">
                <x-button :href="route('pengaduan.create')" icon="plus">Buat Pengaduan</x-button>
            </x-empty-state>
        @endif
    @else
        {{-- Tabel (tablet & desktop) --}}
        <div class="hidden overflow-hidden rounded-2xl border border-line bg-surface shadow-card md:block">
            <table class="w-full table-fixed text-left text-sm">
                <caption class="sr-only">Daftar pengaduan Anda</caption>
                <thead class="border-b border-line bg-slate-50/80 text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="w-44 px-5 py-3">Kode</th>
                        <th scope="col" class="px-5 py-3">Pengaduan</th>
                        <th scope="col" class="w-32 px-5 py-3">Tanggal</th>
                        <th scope="col" class="w-32 px-5 py-3">Status</th>
                        <th scope="col" class="w-24 px-5 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($items as $item)
                        <tr class="group transition-colors duration-150 hover:bg-canvas">
                            <td class="px-5 py-4 align-top">
                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $item->kode }}</span>
                            </td>
                            <td class="px-5 py-4 align-top">
                                <p class="font-semibold leading-snug break-words text-ink">{{ $item->judul }}</p>
                                <p class="mt-1 text-xs text-muted">{{ $item->kategori }}</p>
                            </td>
                            <td class="px-5 py-4 align-top text-slate-600">{{ $item->tanggal }}</td>
                            <td class="px-5 py-4 align-top"><x-status-badge :status="$item->status" /></td>
                            <td class="px-5 py-4 text-right align-top">
                                <a href="{{ route('pengaduan.show', $item->kode) }}"
                                   class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm font-semibold text-brand transition-colors duration-150 hover:bg-brand-subtle"
                                   aria-label="Lihat detail pengaduan {{ $item->kode }}">
                                    Detail <x-icon name="chevron-right" class="h-4 w-4" />
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kartu (mobile) --}}
        <ul class="space-y-3 md:hidden">
            @foreach ($items as $item)
                <li>
                    <a href="{{ route('pengaduan.show', $item->kode) }}"
                       class="block rounded-2xl border border-line bg-surface p-4 shadow-card transition duration-150 active:scale-[0.99] active:bg-canvas">
                        <div class="flex items-start justify-between gap-3">
                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $item->kode }}</span>
                            <x-status-badge :status="$item->status" />
                        </div>
                        <p class="mt-3 text-[15px] font-semibold leading-snug break-words text-ink">{{ $item->judul }}</p>
                        <div class="mt-3 flex items-center justify-between gap-3 text-xs text-muted">
                            <span class="min-w-0 break-words">{{ $item->kategori }} <span aria-hidden="true">&middot;</span> {{ $item->tanggal }}</span>
                            <span class="inline-flex shrink-0 items-center gap-0.5 font-semibold text-brand">Detail <x-icon name="chevron-right" class="h-4 w-4" /></span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>

        <p class="text-sm text-muted">
            Menampilkan <span class="font-semibold text-ink tabular-nums">{{ $items->count() }}</span>
            dari <span class="font-semibold text-ink tabular-nums">{{ $jumlah['semua'] ?? $items->count() }}</span> pengaduan.
        </p>
    @endif
</div>
@endsection
