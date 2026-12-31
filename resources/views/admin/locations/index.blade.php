{{--
    Master Lokasi Kampus (AdminController@locations, @storeLocation, @updateLocation, @toggleLocationStatus).

    Data: $locations (paginator Location dengan tickets_count, urut gedung).
    Tambah (POST admin.locations.store) & ubah (PUT admin.locations.update {location}):
        gedung (wajib, 2-100), lantai (opsional, maks 10), ruangan (opsional, maks 100), keterangan (opsional, maks 255).
    Status (PATCH admin.locations.toggle-status {location}): is_active 1/0. Tidak ada hapus permanen di portal ini.
--}}
@extends('layouts.app')

@section('title', 'Master Lokasi')

@section('content')
@php
    $failedDialog = $errors->any() ? old('_dialog') : null;
    $createFailed = $failedDialog === 'create-location';
    $editFailed = $failedDialog === 'edit-location' && is_numeric(old('_target'));
    $editAction = $editFailed ? route('admin.locations.update', (int) old('_target')) : '';
    $editValuesFor = static fn ($location): array => [
        '_target'    => $location->id,
        'gedung'     => $location->gedung,
        'lantai'     => $location->lantai,
        'ruangan'    => $location->ruangan,
        'keterangan' => $location->keterangan,
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Master Lokasi" description="Daftar gedung, lantai, dan ruangan yang dapat dipilih pelapor. Lokasi nonaktif tidak tersedia untuk pengaduan baru.">
        <x-slot:actions>
            <x-button icon="plus" data-dialog-open="dialog-tambah-lokasi" aria-haspopup="dialog">Tambah Lokasi</x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if ($errors->any() && ! $createFailed && ! $editFailed)
        <x-alert type="error">{{ $errors->first() }}</x-alert>
    @endif

    @if ($locations->isEmpty())
        <x-empty-state title="Belum ada lokasi" description="Tambahkan lokasi kampus agar pelapor dapat memilihnya." icon="map-pin">
            <x-button icon="plus" data-dialog-open="dialog-tambah-lokasi">Tambah Lokasi</x-button>
        </x-empty-state>
    @else
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface shadow-card md:block">
            <table class="w-full min-w-[760px] text-left text-sm">
                <caption class="sr-only">Daftar lokasi kampus</caption>
                <thead class="border-b border-line bg-slate-50 text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Gedung</th>
                        <th scope="col" class="px-4 py-3">Lantai</th>
                        <th scope="col" class="px-4 py-3">Ruangan</th>
                        <th scope="col" class="px-4 py-3">Keterangan</th>
                        <th scope="col" class="px-4 py-3 text-right">Tiket</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($locations as $location)
                        <tr class="align-top">
                            <th scope="row" class="px-4 py-3.5 font-semibold text-ink">{{ $location->gedung }}</th>
                            <td class="px-4 py-3.5 text-slate-700">{{ $location->lantai ?: '-' }}</td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $location->ruangan ?: '-' }}</td>
                            <td class="max-w-xs px-4 py-3.5 text-xs leading-relaxed text-muted">{{ $location->keterangan ?: '-' }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-700">{{ $location->tickets_count }}</td>
                            <td class="px-4 py-3.5"><x-active-badge :active="$location->is_active" /></td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" data-dialog-open="dialog-ubah-lokasi" aria-haspopup="dialog"
                                            data-dialog-action="{{ route('admin.locations.update', $location) }}"
                                            data-dialog-values="{{ json_encode($editValuesFor($location)) }}"
                                            aria-label="Ubah lokasi {{ $location->nama_lengkap }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink transition-colors duration-150 hover:bg-canvas">
                                        <x-icon name="pencil" class="h-4 w-4" /> Ubah
                                    </button>
                                    <x-admin.toggle-status :action="route('admin.locations.toggle-status', $location)" :active="$location->is_active" :label="$location->nama_lengkap"
                                                           deactivate-note="Lokasi tidak lagi tersedia untuk pengaduan baru. Data tiket yang ada tetap tersimpan." />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="space-y-3 md:hidden" aria-label="Daftar lokasi kampus">
            @foreach ($locations as $location)
                <li class="rounded-2xl border border-line bg-surface p-4 shadow-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold break-words text-ink">{{ $location->gedung }}</p>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ $location->lantai ? 'Lantai ' . $location->lantai : 'Lantai -' }} &middot; {{ $location->ruangan ?: 'Ruangan -' }} &middot; {{ $location->tickets_count }} tiket
                            </p>
                        </div>
                        <x-active-badge :active="$location->is_active" class="shrink-0" />
                    </div>
                    @if ($location->keterangan)
                        <p class="mt-2 text-xs leading-relaxed text-muted">{{ $location->keterangan }}</p>
                    @endif
                    <div class="mt-3 flex justify-end gap-1 border-t border-line pt-3">
                        <button type="button" data-dialog-open="dialog-ubah-lokasi" aria-haspopup="dialog"
                                data-dialog-action="{{ route('admin.locations.update', $location) }}"
                                data-dialog-values="{{ json_encode($editValuesFor($location)) }}"
                                aria-label="Ubah lokasi {{ $location->nama_lengkap }}"
                                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink transition-colors duration-150 hover:bg-canvas">
                            <x-icon name="pencil" class="h-4 w-4" /> Ubah
                        </button>
                        <x-admin.toggle-status :action="route('admin.locations.toggle-status', $location)" :active="$location->is_active" :label="$location->nama_lengkap"
                                               deactivate-note="Lokasi tidak lagi tersedia untuk pengaduan baru. Data tiket yang ada tetap tersimpan." />
                    </div>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$locations" label="lokasi" />
    @endif
</div>

@foreach ([
    ['create', 'dialog-tambah-lokasi', 'Tambah lokasi', route('admin.locations.store'), $createFailed, 'create-location', 'lokasi'],
    ['edit', 'dialog-ubah-lokasi', 'Ubah lokasi', $editAction, $editFailed, 'edit-location', 'ubah-lokasi'],
] as [$mode, $dialogId, $dialogTitle, $action, $failed, $dialogKey, $prefix])
    <x-dialog :id="$dialogId" :title="$dialogTitle" :autoopen="$failed" reset>
        <form action="{{ $action }}" method="POST" class="space-y-5" data-submit-once>
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
                <input type="hidden" name="_target" value="{{ $failed ? old('_target') : '' }}">
            @endif
            <input type="hidden" name="_dialog" value="{{ $dialogKey }}">

            @if ($failed)
                <x-alert type="error" data-dialog-errors>Lokasi belum tersimpan. Periksa isian yang ditandai.</x-alert>
            @endif

            <x-form.input name="gedung" :id="$prefix . '-gedung'" label="Gedung" required minlength="2" maxlength="100" autocomplete="off" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="lantai" :id="$prefix . '-lantai'" label="Lantai" maxlength="10" autocomplete="off" hint="Opsional. Contoh: 3" />
                <x-form.input name="ruangan" :id="$prefix . '-ruangan'" label="Ruangan" maxlength="100" autocomplete="off" hint="Opsional." />
            </div>
            <x-form.textarea name="keterangan" :id="$prefix . '-keterangan'" label="Keterangan" rows="3" :maxlength="255" counter hint="Opsional." />

            <div class="flex flex-col-reverse gap-2 border-t border-line pt-5 sm:flex-row sm:justify-end">
                <x-button variant="secondary" data-dialog-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan...">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Tambah Lokasi' }}</x-button>
            </div>
        </form>
    </x-dialog>
@endforeach
@endsection
