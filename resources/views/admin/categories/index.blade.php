{{--
    Master Kategori / Divisi (AdminController@categories, @storeCategory, @updateCategory, @toggleCategoryStatus).

    Data: $categories (paginator Category dengan services_count dan users_count).
    Tambah (POST admin.categories.store) & ubah (PUT admin.categories.update {category}):
        kode (wajib, maks 10, huruf kapital/angka/garis bawah, unik), nama (wajib, 2-100), deskripsi (opsional, maks 255).
    Status (PATCH admin.categories.toggle-status {category}): is_active 1/0. Tidak ada hapus permanen.
    Field _dialog dan _target hanya dipakai tampilan untuk membuka kembali dialog yang gagal divalidasi.
--}}
@extends('layouts.app')

@section('title', 'Master Kategori')

@section('content')
@php
    $failedDialog = $errors->any() ? old('_dialog') : null;
    $createFailed = $failedDialog === 'create-category';
    $editFailed = $failedDialog === 'edit-category' && is_numeric(old('_target'));
    $editAction = $editFailed ? route('admin.categories.update', (int) old('_target')) : '';
    $categoryLabel = static fn ($category): string => $category->kode === 'ANM' ? 'Lainnya (Anomali)' : $category->nama;
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Master Kategori" description="Kategori sekaligus divisi penanganan pengaduan. Kategori nonaktif tidak tersedia untuk pengaduan baru.">
        <x-slot:actions>
            <x-button icon="plus" data-dialog-open="dialog-tambah-kategori" aria-haspopup="dialog">Tambah Kategori</x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if ($errors->any() && ! $createFailed && ! $editFailed)
        <x-alert type="error">{{ $errors->first() }}</x-alert>
    @endif

    @if ($categories->isEmpty())
        <x-empty-state title="Belum ada kategori" description="Tambahkan kategori pertama untuk mulai menerima pengaduan." icon="tag">
            <x-button icon="plus" data-dialog-open="dialog-tambah-kategori">Tambah Kategori</x-button>
        </x-empty-state>
    @else
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface shadow-card md:block">
            <table class="w-full min-w-[760px] text-left text-sm">
                <caption class="sr-only">Daftar kategori</caption>
                <thead class="border-b border-line bg-slate-50 text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kode</th>
                        <th scope="col" class="px-4 py-3">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-right">Layanan</th>
                        <th scope="col" class="px-4 py-3 text-right">Petugas</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($categories as $category)
                        @php
                            $editValues = ['_target' => $category->id, 'kode' => $category->kode, 'nama' => $category->nama, 'deskripsi' => $category->deskripsi];
                        @endphp
                        <tr class="align-top">
                            <td class="px-4 py-3.5"><span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $category->kode }}</span></td>
                            <th scope="row" class="max-w-md px-4 py-3.5 font-normal">
                                <span class="block font-semibold text-ink">{{ $categoryLabel($category) }}</span>
                                @if ($category->deskripsi)
                                    <span class="mt-0.5 block text-xs leading-relaxed text-muted">{{ $category->deskripsi }}</span>
                                @endif
                            </th>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-700">{{ $category->services_count }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-700">{{ $category->users_count }}</td>
                            <td class="px-4 py-3.5"><x-active-badge :active="$category->is_active" /></td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" data-dialog-open="dialog-ubah-kategori" aria-haspopup="dialog"
                                            data-dialog-action="{{ route('admin.categories.update', $category) }}"
                                            data-dialog-values="{{ json_encode($editValues) }}"
                                            aria-label="Ubah kategori {{ $category->nama }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink transition-colors duration-150 hover:bg-canvas">
                                        <x-icon name="pencil" class="h-4 w-4" /> Ubah
                                    </button>
                                    <x-admin.toggle-status :action="route('admin.categories.toggle-status', $category)" :active="$category->is_active" :label="$category->nama"
                                                           deactivate-note="Kategori tidak lagi tersedia sebagai pilihan pengaduan baru. Data tiket yang ada tetap tersimpan." />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="space-y-3 md:hidden" aria-label="Daftar kategori">
            @foreach ($categories as $category)
                @php
                    $editValues = ['_target' => $category->id, 'kode' => $category->kode, 'nama' => $category->nama, 'deskripsi' => $category->deskripsi];
                @endphp
                <li class="rounded-2xl border border-line bg-surface p-4 shadow-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $category->kode }}</span>
                            <p class="mt-2 font-semibold break-words text-ink">{{ $categoryLabel($category) }}</p>
                            @if ($category->deskripsi)
                                <p class="mt-0.5 text-xs leading-relaxed text-muted">{{ $category->deskripsi }}</p>
                            @endif
                        </div>
                        <x-active-badge :active="$category->is_active" class="shrink-0" />
                    </div>
                    <p class="mt-3 text-xs text-muted">{{ $category->services_count }} layanan &middot; {{ $category->users_count }} petugas</p>
                    <div class="mt-3 flex justify-end gap-1 border-t border-line pt-3">
                        <button type="button" data-dialog-open="dialog-ubah-kategori" aria-haspopup="dialog"
                                data-dialog-action="{{ route('admin.categories.update', $category) }}"
                                data-dialog-values="{{ json_encode($editValues) }}"
                                aria-label="Ubah kategori {{ $category->nama }}"
                                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink transition-colors duration-150 hover:bg-canvas">
                            <x-icon name="pencil" class="h-4 w-4" /> Ubah
                        </button>
                        <x-admin.toggle-status :action="route('admin.categories.toggle-status', $category)" :active="$category->is_active" :label="$category->nama"
                                               deactivate-note="Kategori tidak lagi tersedia sebagai pilihan pengaduan baru. Data tiket yang ada tetap tersimpan." />
                    </div>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$categories" label="kategori" />
    @endif
</div>

@foreach ([
    ['create', 'dialog-tambah-kategori', 'Tambah kategori', route('admin.categories.store'), $createFailed, 'create-category', 'kategori'],
    ['edit', 'dialog-ubah-kategori', 'Ubah kategori', $editAction, $editFailed, 'edit-category', 'ubah-kategori'],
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
                <x-alert type="error" data-dialog-errors>Kategori belum tersimpan. Periksa isian yang ditandai.</x-alert>
            @endif

            <x-form.input name="kode" :id="$prefix . '-kode'" label="Kode" required maxlength="10" autocomplete="off"
                          autocapitalize="characters" spellcheck="false" class="uppercase" pattern="[A-Za-z0-9_]+"
                          hint="Maksimal 10 karakter: huruf kapital, angka, atau garis bawah. Contoh: SARPRAS" />
            <x-form.input name="nama" :id="$prefix . '-nama'" label="Nama kategori" required minlength="2" maxlength="100" autocomplete="off" />
            <x-form.textarea name="deskripsi" :id="$prefix . '-deskripsi'" label="Deskripsi" rows="3" :maxlength="255" counter hint="Opsional." />

            <div class="flex flex-col-reverse gap-2 border-t border-line pt-5 sm:flex-row sm:justify-end">
                <x-button variant="secondary" data-dialog-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan...">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Tambah Kategori' }}</x-button>
            </div>
        </form>
    </x-dialog>
@endforeach
@endsection
