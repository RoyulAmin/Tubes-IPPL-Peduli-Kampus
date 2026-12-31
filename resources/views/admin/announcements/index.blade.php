{{--
    Papan Pengumuman Kampus (AnnouncementController@index, @store, @update, @toggleStatus, @destroy).

    Data: $announcements (paginator Announcement dengan relasi category:id,kode,nama dan creator:id,nama, withQueryString),
          $categories (kategori aktif).
    Filter GET: q (judul/isi), category_id, is_active (1/0).
    Tambah (POST admin.announcements.store):
        judul (wajib, 3-150), category_id (opsional, kategori aktif; kosong = Umum), isi (wajib, 5-5000),
        kirim_notifikasi (opsional, checkbox bernilai 1; penyebaran notifikasi sepenuhnya di AnnouncementService).
    Ubah (PUT admin.announcements.update {announcement}): judul, category_id, isi. Tanpa kirim_notifikasi.
    Status (PATCH admin.announcements.toggle-status {announcement}): is_active 1/0.
    Hapus (DELETE admin.announcements.destroy {announcement}): permanen, dengan dialog konfirmasi.
    Field _dialog dan _target hanya dipakai tampilan untuk membuka kembali dialog yang gagal divalidasi.
--}}
@extends('layouts.app')

@section('title', 'Pengumuman Kampus')

@section('content')
@php
    $failedDialog = $errors->any() ? old('_dialog') : null;
    $createFailed = $failedDialog === 'create-announcement';
    $editFailed = $failedDialog === 'edit-announcement' && is_numeric(old('_target'));
    $editAction = $editFailed ? route('admin.announcements.update', (int) old('_target')) : '';

    // Kategori yang dirujuk pengumuman di halaman ini tetapi sudah nonaktif (tidak ada di $categories).
    // Tetap ditampilkan sebagai opsi agar kategori lama tidak tertimpa diam-diam menjadi "Umum" saat diubah;
    // validasi server menolak kategori nonaktif sehingga admin harus memilih kategori aktif atau Umum secara sadar.
    $activeCategoryIds = $categories->pluck('id')->all();
    $inactiveCategories = $announcements->getCollection()
        ->pluck('category')
        ->filter(static fn ($category): bool => $category !== null && ! in_array($category->id, $activeCategoryIds, true))
        ->unique('id')
        ->values();
    $isInactiveCategory = static fn ($category): bool => $category !== null && ! in_array($category->id, $activeCategoryIds, true);

    $filterQuery = trim((string) request()->query('q', ''));
    $filterCategory = (string) request()->query('category_id', '');
    $filterStatus = (string) request()->query('is_active', '');
    $hasFilters = $filterQuery !== '' || $filterCategory !== '' || $filterStatus !== '';

    $editValuesFor = static fn ($announcement): array => [
        '_target'     => $announcement->id,
        'judul'       => $announcement->judul,
        'category_id' => $announcement->category_id === null ? '' : (string) $announcement->category_id,
        'isi'         => $announcement->isi,
    ];
    $categoryName = static fn ($announcement): string => $announcement->category?->nama ?? 'Umum';
    $creatorName = static fn ($announcement): string => $announcement->creator?->nama ?? 'Pengguna tidak tersedia';
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Pengumuman Kampus" description="Pengumuman aktif tampil di Info Kampus pada Dashboard seluruh pengguna. Pengumuman nonaktif disembunyikan tanpa dihapus.">
        <x-slot:actions>
            <x-button icon="plus" data-dialog-open="dialog-tambah-pengumuman" aria-haspopup="dialog">Buat Pengumuman</x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if ($errors->any() && ! $createFailed && ! $editFailed)
        <x-alert type="error">{{ $errors->first() }}</x-alert>
    @endif

    <form method="GET" action="{{ route('admin.announcements.index') }}" role="search" aria-label="Cari dan saring pengumuman"
          class="rounded-2xl border border-line bg-surface p-4 shadow-card sm:p-5">
        <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_12rem_10rem_auto] md:items-end">
            <div>
                <label for="filter-q" class="block text-sm font-semibold text-ink">Cari</label>
                <div class="relative mt-1.5">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <input type="search" id="filter-q" name="q" value="{{ $filterQuery }}" maxlength="150"
                           placeholder="Judul atau isi pengumuman" autocomplete="off"
                           class="block h-11 w-full appearance-none rounded-lg border border-line bg-surface pl-10 pr-3 text-sm text-ink placeholder:text-slate-400 transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                </div>
            </div>
            <div>
                <label for="filter-kategori" class="block text-sm font-semibold text-ink">Kategori</label>
                <div class="relative mt-1.5">
                    <select id="filter-kategori" name="category_id"
                            class="block h-11 w-full appearance-none rounded-lg border border-line bg-surface pl-3.5 pr-10 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filterCategory === (string) $category->id)>{{ $category->nama }}</option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                </div>
            </div>
            <div>
                <label for="filter-status" class="block text-sm font-semibold text-ink">Status</label>
                <div class="relative mt-1.5">
                    <select id="filter-status" name="is_active"
                            class="block h-11 w-full appearance-none rounded-lg border border-line bg-surface pl-3.5 pr-10 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                        <option value="">Semua status</option>
                        <option value="1" @selected($filterStatus === '1')>Aktif</option>
                        <option value="0" @selected($filterStatus === '0')>Nonaktif</option>
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                </div>
            </div>
            <div class="flex gap-2">
                <x-button type="submit" icon="search" class="flex-1 md:flex-none">Terapkan</x-button>
                @if ($hasFilters)
                    <x-button variant="ghost" href="{{ route('admin.announcements.index') }}">Reset</x-button>
                @endif
            </div>
        </div>
    </form>

    @if ($announcements->isEmpty())
        @if ($hasFilters)
            <x-empty-state title="Tidak ada pengumuman yang cocok" icon="search"
                           description="Coba ubah kata kunci pencarian atau hapus sebagian filter.">
                <x-button variant="secondary" href="{{ route('admin.announcements.index') }}">Hapus semua filter</x-button>
            </x-empty-state>
        @else
            <x-empty-state title="Belum ada pengumuman" icon="megaphone"
                           description="Buat pengumuman pertama untuk ditampilkan di Info Kampus pada Dashboard pengguna.">
                <x-button icon="plus" data-dialog-open="dialog-tambah-pengumuman" aria-haspopup="dialog">Buat Pengumuman</x-button>
            </x-empty-state>
        @endif
    @else
        {{-- Tabel (desktop) --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface shadow-card lg:block">
            <table class="w-full min-w-[900px] text-left text-sm">
                <caption class="sr-only">Daftar pengumuman kampus</caption>
                <thead class="border-b border-line bg-slate-50 text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Pengumuman</th>
                        <th scope="col" class="w-40 px-4 py-3">Kategori</th>
                        <th scope="col" class="w-40 px-4 py-3">Dibuat oleh</th>
                        <th scope="col" class="w-32 px-4 py-3">Diterbitkan</th>
                        <th scope="col" class="w-28 px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($announcements as $announcement)
                        <tr class="align-top" data-announcement-row="{{ $announcement->id }}">
                            <th scope="row" class="max-w-md px-4 py-3.5 font-normal">
                                <span class="block font-semibold leading-snug break-words text-ink">{{ $announcement->judul }}</span>
                                <span class="mt-1 line-clamp-2 text-xs leading-relaxed break-words text-muted">{{ \Illuminate\Support\Str::limit($announcement->isi, 220) }}</span>
                            </th>
                            <td class="px-4 py-3.5">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $categoryName($announcement) }}</span>
                                @if ($isInactiveCategory($announcement->category))
                                    <span class="mt-1 block text-xs text-warning-strong">Kategori nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 break-words text-slate-700">{{ $creatorName($announcement) }}</td>
                            <td class="px-4 py-3.5 text-slate-600">
                                @if ($announcement->created_at)
                                    <time datetime="{{ $announcement->created_at->toDateString() }}">{{ $announcement->created_at->locale('id')->translatedFormat('j M Y') }}</time>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3.5"><x-active-badge :active="$announcement->is_active" /></td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                    <button type="button" data-dialog-open="dialog-ubah-pengumuman" aria-haspopup="dialog"
                                            data-dialog-action="{{ route('admin.announcements.update', $announcement) }}"
                                            data-dialog-values="{{ json_encode($editValuesFor($announcement)) }}"
                                            aria-label="Ubah pengumuman {{ $announcement->judul }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink transition-colors duration-150 hover:bg-canvas">
                                        <x-icon name="pencil" class="h-4 w-4" /> Ubah
                                    </button>
                                    <x-admin.toggle-status :action="route('admin.announcements.toggle-status', $announcement)" :active="$announcement->is_active" :label="$announcement->judul"
                                                           deactivate-note="Pengumuman tidak lagi tampil di Info Kampus, namun tetap tersimpan."
                                                           activate-note="Pengumuman akan kembali tampil di Info Kampus." />
                                    <button type="button" data-dialog-open="dialog-hapus-pengumuman" aria-haspopup="dialog"
                                            data-dialog-action="{{ route('admin.announcements.destroy', $announcement) }}"
                                            data-dialog-texts="{{ json_encode(['judul' => $announcement->judul]) }}"
                                            aria-label="Hapus pengumuman {{ $announcement->judul }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-danger-strong transition-colors duration-150 hover:bg-danger-subtle">
                                        <x-icon name="trash" class="h-4 w-4" /> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kartu (mobile & tablet) --}}
        <ul class="space-y-3 lg:hidden" aria-label="Daftar pengumuman kampus">
            @foreach ($announcements as $announcement)
                <li class="rounded-2xl border border-line bg-surface p-4 shadow-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">{{ $categoryName($announcement) }}</span>
                            @if ($isInactiveCategory($announcement->category))
                                <span class="text-warning-strong">Kategori nonaktif</span>
                            @endif
                        </div>
                        <x-active-badge :active="$announcement->is_active" class="shrink-0" />
                    </div>
                    <p class="mt-2 font-semibold leading-snug break-words text-ink">{{ $announcement->judul }}</p>
                    <p class="mt-1 line-clamp-3 text-sm leading-relaxed break-words text-slate-700">{{ \Illuminate\Support\Str::limit($announcement->isi, 220) }}</p>
                    <p class="mt-3 text-xs break-words text-muted">
                        {{ $creatorName($announcement) }}
                        @if ($announcement->created_at)
                            &middot; <time datetime="{{ $announcement->created_at->toDateString() }}">{{ $announcement->created_at->locale('id')->translatedFormat('j M Y') }}</time>
                        @endif
                    </p>
                    <div class="mt-3 flex flex-wrap justify-end gap-1 border-t border-line pt-3">
                        <button type="button" data-dialog-open="dialog-ubah-pengumuman" aria-haspopup="dialog"
                                data-dialog-action="{{ route('admin.announcements.update', $announcement) }}"
                                data-dialog-values="{{ json_encode($editValuesFor($announcement)) }}"
                                aria-label="Ubah pengumuman {{ $announcement->judul }}"
                                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink transition-colors duration-150 hover:bg-canvas">
                            <x-icon name="pencil" class="h-4 w-4" /> Ubah
                        </button>
                        <x-admin.toggle-status :action="route('admin.announcements.toggle-status', $announcement)" :active="$announcement->is_active" :label="$announcement->judul"
                                               deactivate-note="Pengumuman tidak lagi tampil di Info Kampus, namun tetap tersimpan."
                                               activate-note="Pengumuman akan kembali tampil di Info Kampus." />
                        <button type="button" data-dialog-open="dialog-hapus-pengumuman" aria-haspopup="dialog"
                                data-dialog-action="{{ route('admin.announcements.destroy', $announcement) }}"
                                data-dialog-texts="{{ json_encode(['judul' => $announcement->judul]) }}"
                                aria-label="Hapus pengumuman {{ $announcement->judul }}"
                                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-danger-strong transition-colors duration-150 hover:bg-danger-subtle">
                            <x-icon name="trash" class="h-4 w-4" /> Hapus
                        </button>
                    </div>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$announcements" label="pengumuman" />
    @endif
</div>

@foreach ([
    ['create', 'dialog-tambah-pengumuman', 'Buat pengumuman', route('admin.announcements.store'), $createFailed, 'create-announcement', 'pengumuman'],
    ['edit', 'dialog-ubah-pengumuman', 'Ubah pengumuman', $editAction, $editFailed, 'edit-announcement', 'ubah-pengumuman'],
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
                <x-alert type="error" data-dialog-errors>Pengumuman belum tersimpan. Periksa isian yang ditandai.</x-alert>
            @endif

            <x-form.input name="judul" :id="$prefix . '-judul'" label="Judul" required minlength="3" maxlength="150" autocomplete="off" />

            <x-form.select name="category_id" :id="$prefix . '-kategori'" label="Kategori"
                           :hint="$mode === 'edit' && $inactiveCategories->isNotEmpty()
                               ? 'Opsional. Kosongkan untuk Umum. Kategori bertanda (nonaktif) tidak dapat disimpan; pilih kategori aktif atau Umum.'
                               : 'Opsional. Kosongkan untuk pengumuman Umum.'">
                <option value="">Umum</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($failed && (string) old('category_id') === (string) $category->id)>{{ $category->nama }}</option>
                @endforeach
                @if ($mode === 'edit')
                    @foreach ($inactiveCategories as $category)
                        <option value="{{ $category->id }}" @selected($failed && (string) old('category_id') === (string) $category->id)>{{ $category->nama }} (nonaktif)</option>
                    @endforeach
                @endif
            </x-form.select>

            <x-form.textarea name="isi" :id="$prefix . '-isi'" label="Isi pengumuman" required rows="7" minlength="5" :maxlength="5000" counter
                             hint="Teks biasa. Baris baru dipertahankan saat ditampilkan." />

            @if ($mode === 'create')
                <div>
                    <label for="pengumuman-kirim-notifikasi"
                           class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-3.5 transition-colors duration-150 has-checked:border-warning/40 has-checked:bg-warning-subtle">
                        <input type="checkbox" id="pengumuman-kirim-notifikasi" name="kirim_notifikasi" value="1" data-default="0"
                               class="mt-0.5 h-4 w-4 shrink-0 accent-brand"
                               aria-describedby="pengumuman-kirim-notifikasi-info"
                               @checked($failed && old('kirim_notifikasi'))>
                        <span>
                            <span class="block text-sm font-semibold text-ink">Kirim juga sebagai notifikasi lonceng ke seluruh pengguna aktif</span>
                            <span id="pengumuman-kirim-notifikasi-info" class="mt-1 block text-xs leading-relaxed text-muted">
                                Bila dicentang, seluruh pengguna aktif (mahasiswa, petugas, dan admin lain) akan menerima notifikasi. Notifikasi yang terkirim tidak dapat ditarik kembali. Biarkan tidak dicentang untuk hanya menampilkannya di Info Kampus.
                            </span>
                        </span>
                    </label>
                    <x-form.error name="kirim_notifikasi" />
                </div>
            @endif

            <div class="flex flex-col-reverse gap-2 border-t border-line pt-5 sm:flex-row sm:justify-end">
                <x-button variant="secondary" data-dialog-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan...">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Terbitkan Pengumuman' }}</x-button>
            </div>
        </form>
    </x-dialog>
@endforeach

<x-dialog id="dialog-hapus-pengumuman" title="Hapus pengumuman" description="Tindakan ini permanen dan tidak dapat dibatalkan.">
    <form action="" method="POST" class="space-y-5" data-submit-once>
        @csrf
        @method('DELETE')
        <p class="text-sm leading-relaxed text-slate-700">
            Pengumuman <span class="font-semibold break-words text-ink">"<span data-dialog-text="judul">ini</span>"</span>
            akan dihapus dari Info Kampus dan daftar pengumuman. Gunakan Nonaktifkan bila hanya ingin menyembunyikannya sementara.
        </p>
        <div class="flex flex-col-reverse gap-2 border-t border-line pt-5 sm:flex-row sm:justify-end">
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button type="submit" variant="danger" icon="trash" data-loading-text="Menghapus...">Hapus Pengumuman</x-button>
        </div>
    </form>
</x-dialog>
@endsection
