{{--
    Master Layanan (AdminController@services, @storeService, @updateService, @toggleServiceStatus).

    Data: $services (paginator Service dengan relasi category dan tickets_count, withQueryString),
          $categories (seluruh kategori, termasuk nonaktif).
    Filter GET: category_id.
    Tambah (POST admin.services.store) & ubah (PUT admin.services.update {service}):
        category_id (wajib), nama (wajib, 3-120), deskripsi (opsional, maks 2000), persyaratan (opsional, maks 2000).
    Status (PATCH admin.services.toggle-status {service}): is_active 1/0. Tidak ada hapus permanen.
--}}
@extends('layouts.app')

@section('title', 'Master Layanan')

@section('content')
@php
    $failedDialog = $errors->any() ? old('_dialog') : null;
    $createFailed = $failedDialog === 'create-service';
    $editFailed = $failedDialog === 'edit-service' && is_numeric(old('_target'));
    $editAction = $editFailed ? route('admin.services.update', (int) old('_target')) : '';
    $categoryLabel = static fn ($category): string => $category?->kode === 'ANM' ? 'Lainnya (Anomali)' : ($category?->nama ?? '-');

    $filterCategory = (string) request()->query('category_id', '');
    $activeFilter = $filterCategory !== '' ? $categories->firstWhere('id', (int) $filterCategory) : null;
    $editValuesFor = static fn ($service): array => [
        '_target'     => $service->id,
        'category_id' => $service->category_id,
        'nama'        => $service->nama,
        'deskripsi'   => $service->deskripsi,
        'persyaratan' => $service->persyaratan,
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Master Layanan" description="Jenis layanan di setiap kategori divisi. Layanan nonaktif tidak tersedia untuk pengaduan baru maupun tujuan pengalihan.">
        <x-slot:actions>
            <x-button icon="plus" data-dialog-open="dialog-tambah-layanan" aria-haspopup="dialog">Tambah Layanan</x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if ($errors->any() && ! $createFailed && ! $editFailed)
        <x-alert type="error">{{ $errors->first() }}</x-alert>
    @endif

    <form method="GET" action="{{ route('admin.services.index') }}" aria-label="Saring layanan per kategori"
          class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-end sm:p-5">
        <div class="min-w-0 flex-1 sm:max-w-sm">
            <label for="filter-kategori" class="block text-sm font-semibold text-ink">Kategori</label>
            <div class="relative mt-1.5">
                <select id="filter-kategori" name="category_id"
                        class="block h-11 w-full appearance-none rounded-lg border border-line bg-surface pl-3.5 pr-10 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filterCategory === (string) $category->id)>
                            {{ $categoryLabel($category) }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
            </div>
        </div>
        <div class="flex gap-2">
            <x-button type="submit" icon="search" class="flex-1 sm:flex-none">Terapkan</x-button>
            @if ($filterCategory !== '')
                <x-button variant="ghost" href="{{ route('admin.services.index') }}">Reset</x-button>
            @endif
        </div>
    </form>

    @if ($services->isEmpty())
        <x-empty-state :title="$filterCategory !== '' ? 'Belum ada layanan pada kategori ini' : 'Belum ada layanan'" icon="collection"
                       :description="$activeFilter ? 'Kategori: ' . $categoryLabel($activeFilter) . '.' : 'Tambahkan layanan agar dapat dipilih saat membuat pengaduan.'">
            <x-button icon="plus" data-dialog-open="dialog-tambah-layanan">Tambah Layanan</x-button>
        </x-empty-state>
    @else
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface shadow-card md:block">
            <table class="w-full min-w-[760px] text-left text-sm">
                <caption class="sr-only">Daftar layanan</caption>
                <thead class="border-b border-line bg-slate-50 text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Layanan</th>
                        <th scope="col" class="px-4 py-3">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-right">Tiket</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($services as $service)
                        <tr class="align-top">
                            <th scope="row" class="max-w-md px-4 py-3.5 font-normal">
                                <span class="block font-semibold text-ink">{{ $service->nama }}</span>
                                @if ($service->deskripsi)
                                    <span class="mt-0.5 line-clamp-2 block text-xs leading-relaxed text-muted">{{ $service->deskripsi }}</span>
                                @endif
                            </th>
                            <td class="px-4 py-3.5 text-slate-700">
                                {{ $categoryLabel($service->category) }}
                                @if ($service->category && ! $service->category->is_active)
                                    <span class="block text-xs text-muted">Kategori nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-700">{{ $service->tickets_count }}</td>
                            <td class="px-4 py-3.5"><x-active-badge :active="$service->is_active" /></td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" data-dialog-open="dialog-ubah-layanan" aria-haspopup="dialog"
                                            data-dialog-action="{{ route('admin.services.update', $service) }}"
                                            data-dialog-values="{{ json_encode($editValuesFor($service)) }}"
                                            aria-label="Ubah layanan {{ $service->nama }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink transition-colors duration-150 hover:bg-canvas">
                                        <x-icon name="pencil" class="h-4 w-4" /> Ubah
                                    </button>
                                    <x-admin.toggle-status :action="route('admin.services.toggle-status', $service)" :active="$service->is_active" :label="$service->nama"
                                                           deactivate-note="Layanan tidak lagi tersedia untuk pengaduan baru dan pengalihan. Data tiket yang ada tetap tersimpan." />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="space-y-3 md:hidden" aria-label="Daftar layanan">
            @foreach ($services as $service)
                <li class="rounded-2xl border border-line bg-surface p-4 shadow-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold break-words text-ink">{{ $service->nama }}</p>
                            <p class="mt-0.5 text-xs text-muted">{{ $categoryLabel($service->category) }} &middot; {{ $service->tickets_count }} tiket</p>
                        </div>
                        <x-active-badge :active="$service->is_active" class="shrink-0" />
                    </div>
                    @if ($service->deskripsi)
                        <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-muted">{{ $service->deskripsi }}</p>
                    @endif
                    <div class="mt-3 flex justify-end gap-1 border-t border-line pt-3">
                        <button type="button" data-dialog-open="dialog-ubah-layanan" aria-haspopup="dialog"
                                data-dialog-action="{{ route('admin.services.update', $service) }}"
                                data-dialog-values="{{ json_encode($editValuesFor($service)) }}"
                                aria-label="Ubah layanan {{ $service->nama }}"
                                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink transition-colors duration-150 hover:bg-canvas">
                            <x-icon name="pencil" class="h-4 w-4" /> Ubah
                        </button>
                        <x-admin.toggle-status :action="route('admin.services.toggle-status', $service)" :active="$service->is_active" :label="$service->nama"
                                               deactivate-note="Layanan tidak lagi tersedia untuk pengaduan baru dan pengalihan. Data tiket yang ada tetap tersimpan." />
                    </div>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$services" label="layanan" />
    @endif
</div>

@foreach ([
    ['create', 'dialog-tambah-layanan', 'Tambah layanan', route('admin.services.store'), $createFailed, 'create-service', 'layanan'],
    ['edit', 'dialog-ubah-layanan', 'Ubah layanan', $editAction, $editFailed, 'edit-service', 'ubah-layanan'],
] as [$mode, $dialogId, $dialogTitle, $action, $failed, $dialogKey, $prefix])
    <x-dialog :id="$dialogId" :title="$dialogTitle" :autoopen="$failed" reset size="lg">
        <form action="{{ $action }}" method="POST" class="space-y-5" data-submit-once>
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
                <input type="hidden" name="_target" value="{{ $failed ? old('_target') : '' }}">
            @endif
            <input type="hidden" name="_dialog" value="{{ $dialogKey }}">

            @if ($failed)
                <x-alert type="error" data-dialog-errors>Layanan belum tersimpan. Periksa isian yang ditandai.</x-alert>
            @endif

            <x-form.select name="category_id" :id="$prefix . '-kategori'" label="Kategori divisi" required>
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($failed && (string) old('category_id') === (string) $category->id)>
                        {{ $categoryLabel($category) }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                    </option>
                @endforeach
            </x-form.select>
            <x-form.input name="nama" :id="$prefix . '-nama'" label="Nama layanan" required minlength="3" maxlength="120" autocomplete="off" />
            <x-form.textarea name="deskripsi" :id="$prefix . '-deskripsi'" label="Deskripsi" rows="3" :maxlength="2000" counter hint="Opsional." />
            <x-form.textarea name="persyaratan" :id="$prefix . '-persyaratan'" label="Persyaratan" rows="3" :maxlength="2000" counter
                             hint="Opsional. Informasi yang perlu disiapkan pelapor." />

            <div class="flex flex-col-reverse gap-2 border-t border-line pt-5 sm:flex-row sm:justify-end">
                <x-button variant="secondary" data-dialog-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan...">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Tambah Layanan' }}</x-button>
            </div>
        </form>
    </x-dialog>
@endforeach
@endsection
