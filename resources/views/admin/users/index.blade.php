{{--
    Kelola Pengguna (AdminController@users, @storeUser, @toggleUserStatus).

    Data: $users (paginator User dengan relasi category, withQueryString), $categories (kategori aktif).
    Filter GET: q (nama/email/NIM-NIP), role (user|petugas|superadmin), is_active (1|0).
    Buat akun (POST admin.users.store, StoreAdminUserRequest):
        nama (wajib, 3-100), email (wajib, unik, maks 100), nim_nip (opsional, maks 30, unik),
        no_hp (opsional), role (wajib), category_id (wajib bila role petugas), password (wajib, min 8).
    Status (PATCH admin.users.toggle-status): is_active 1/0. UserPolicy melarang menonaktifkan akun sendiri.
    Tidak ada aksi ubah, hapus, reset password, atau impersonasi (tidak didukung backend).
--}}
@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
@php
    $roles = ['user' => 'Mahasiswa', 'petugas' => 'Petugas', 'superadmin' => 'Super Admin'];
    $roleBadge = [
        'user'       => 'bg-slate-100 text-slate-700',
        'petugas'    => 'bg-info-subtle text-info-strong',
        'superadmin' => 'bg-brand-subtle text-brand-deep',
    ];
    $categoryLabel = static fn ($category): string => $category?->kode === 'ANM' ? 'Lainnya (Anomali)' : ($category?->nama ?? '-');

    $filterQ = trim((string) request()->query('q', ''));
    $filterRole = (string) request()->query('role', '');
    $filterActive = (string) request()->query('is_active', '');
    $hasFilters = $filterQ !== '' || array_key_exists($filterRole, $roles) || in_array($filterActive, ['0', '1'], true);

    $createFailed = old('_dialog') === 'create-user' && $errors->any();
    $authId = (int) auth()->id();
    $filterSelectClass = 'block h-11 w-full appearance-none rounded-lg border border-line bg-surface pl-3.5 pr-10 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Kelola Pengguna" description="Buat akun petugas, super admin, atau mahasiswa, serta atur status aktif akun.">
        <x-slot:actions>
            <x-button icon="user-add" data-dialog-open="dialog-tambah-pengguna" aria-haspopup="dialog">Tambah Pengguna</x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if ($errors->any() && ! $createFailed)
        <x-alert type="error">{{ $errors->first() }}</x-alert>
    @endif

    <form method="GET" action="{{ route('admin.users.index') }}" role="search" aria-label="Cari dan saring pengguna"
          class="rounded-2xl border border-line bg-surface p-4 shadow-card sm:p-5">
        <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_11rem_10rem_auto] md:items-end">
            <div>
                <label for="cari-pengguna" class="block text-sm font-semibold text-ink">Cari</label>
                <div class="relative mt-1.5">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <input type="search" id="cari-pengguna" name="q" value="{{ $filterQ }}" maxlength="100" autocomplete="off"
                           placeholder="Nama, email, atau NIM/NIP"
                           class="block h-11 w-full rounded-lg border border-line bg-surface pl-9 pr-3 text-sm text-ink placeholder:text-slate-400 transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                </div>
            </div>
            {{-- Select filter ditulis langsung agar galat validasi formulir tambah pengguna (field role) tidak ikut tampil di sini. --}}
            <div>
                <label for="filter-role" class="block text-sm font-semibold text-ink">Peran</label>
                <div class="relative mt-1.5">
                    <select id="filter-role" name="role" class="{{ $filterSelectClass }}">
                        <option value="">Semua peran</option>
                        @foreach ($roles as $value => $text)
                            <option value="{{ $value }}" @selected($filterRole === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                </div>
            </div>
            <div>
                <label for="filter-status" class="block text-sm font-semibold text-ink">Status</label>
                <div class="relative mt-1.5">
                    <select id="filter-status" name="is_active" class="{{ $filterSelectClass }}">
                        <option value="">Semua status</option>
                        <option value="1" @selected($filterActive === '1')>Aktif</option>
                        <option value="0" @selected($filterActive === '0')>Nonaktif</option>
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                </div>
            </div>
            <div class="flex gap-2">
                <x-button type="submit" icon="search" class="flex-1 md:flex-none">Terapkan</x-button>
                @if ($hasFilters)
                    <x-button variant="ghost" href="{{ route('admin.users.index') }}">Reset</x-button>
                @endif
            </div>
        </div>
    </form>

    @if ($users->isEmpty())
        <x-empty-state :title="$hasFilters ? 'Tidak ada pengguna yang cocok' : 'Belum ada pengguna'" icon="users"
                       :description="$hasFilters ? 'Ubah kata kunci atau filter pencarian.' : 'Akun yang dibuat akan tampil di sini.'" />
    @else
        {{-- Tabel (tablet & desktop) --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface shadow-card md:block">
            <table class="w-full min-w-[820px] text-left text-sm">
                <caption class="sr-only">Daftar pengguna</caption>
                <thead class="border-b border-line bg-slate-50 text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Pengguna</th>
                        <th scope="col" class="px-4 py-3">NIM / NIP</th>
                        <th scope="col" class="px-4 py-3">Peran</th>
                        <th scope="col" class="px-4 py-3">Divisi</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $user)
                        <tr>
                            <th scope="row" class="max-w-xs px-4 py-3.5 font-normal">
                                <span class="block truncate font-semibold text-ink">{{ $user->nama }}</span>
                                <span class="block truncate text-xs text-muted">{{ $user->email }}</span>
                            </th>
                            <td class="px-4 py-3.5 tabular-nums text-slate-700">{{ $user->nim_nip ?: '-' }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-md px-2 py-1 text-xs font-semibold {{ $roleBadge[$user->role] ?? $roleBadge['user'] }}">{{ $roles[$user->role] ?? $user->role }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $user->role === 'petugas' ? $categoryLabel($user->category) : '-' }}</td>
                            <td class="px-4 py-3.5"><x-active-badge :active="$user->is_active" /></td>
                            <td class="px-4 py-3.5 text-right">
                                @if ((int) $user->id === $authId)
                                    <span class="text-xs font-semibold text-muted">Akun Anda</span>
                                @else
                                    <x-admin.toggle-status :action="route('admin.users.toggle-status', $user)" :active="$user->is_active" :label="$user->nama"
                                                           deactivate-note="Pengguna tidak akan dapat masuk sampai akunnya diaktifkan kembali."
                                                           activate-note="Pengguna dapat masuk kembali ke Telkomplain." />
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kartu (mobile) --}}
        <ul class="space-y-3 md:hidden" aria-label="Daftar pengguna">
            @foreach ($users as $user)
                <li class="rounded-2xl border border-line bg-surface p-4 shadow-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $user->nama }}</p>
                            <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                        </div>
                        <x-active-badge :active="$user->is_active" class="shrink-0" />
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                        <span class="inline-flex rounded-md px-2 py-1 font-semibold {{ $roleBadge[$user->role] ?? $roleBadge['user'] }}">{{ $roles[$user->role] ?? $user->role }}</span>
                        @if ($user->nim_nip)
                            <span class="text-muted">{{ $user->nim_nip }}</span>
                        @endif
                        @if ($user->role === 'petugas')
                            <span class="text-muted">&middot; {{ $categoryLabel($user->category) }}</span>
                        @endif
                    </div>
                    <div class="mt-3 flex justify-end border-t border-line pt-3">
                        @if ((int) $user->id === $authId)
                            <span class="py-2 text-xs font-semibold text-muted">Akun Anda</span>
                        @else
                            <x-admin.toggle-status :action="route('admin.users.toggle-status', $user)" :active="$user->is_active" :label="$user->nama"
                                                   deactivate-note="Pengguna tidak akan dapat masuk sampai akunnya diaktifkan kembali."
                                                   activate-note="Pengguna dapat masuk kembali ke Telkomplain." />
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$users" label="pengguna" />
    @endif
</div>

<x-dialog id="dialog-tambah-pengguna" title="Tambah pengguna" description="Akun baru langsung berstatus aktif." :autoopen="$createFailed" reset size="lg">
    <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5" data-submit-once id="form-tambah-pengguna">
        @csrf
        <input type="hidden" name="_dialog" value="create-user">

        @if ($createFailed)
            <x-alert type="error" data-dialog-errors>Akun belum dibuat. Periksa isian yang ditandai.</x-alert>
        @endif

        <x-form.input name="nama" id="pengguna-nama" label="Nama lengkap" required minlength="3" maxlength="100" autocomplete="off" />
        <x-form.input name="email" id="pengguna-email" type="email" label="Email" required maxlength="100" autocomplete="off"
                      inputmode="email" autocapitalize="none" spellcheck="false" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="nim_nip" id="pengguna-nim" label="NIM / NIP" maxlength="30" autocomplete="off" hint="Opsional. Huruf, angka, atau tanda hubung." />
            <x-form.input name="no_hp" id="pengguna-hp" type="tel" label="Nomor HP" maxlength="20" autocomplete="off" inputmode="tel" hint="Opsional." />
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.select name="role" id="pengguna-role" label="Peran" required>
                <option value="">Pilih peran</option>
                @foreach ($roles as $value => $text)
                    <option value="{{ $value }}" @selected(old('role') === $value)>{{ $text }}</option>
                @endforeach
            </x-form.select>
            <div data-show-when="role=petugas" @if (old('role') !== 'petugas') hidden @endif>
                <x-form.select name="category_id" id="pengguna-divisi" label="Divisi" required :disabled="old('role') !== 'petugas'"
                               hint="Wajib untuk akun petugas.">
                    <option value="">Pilih divisi</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $categoryLabel($category) }}</option>
                    @endforeach
                </x-form.select>
            </div>
        </div>
        <x-form.password name="password" id="pengguna-password" label="Password awal" required minlength="8" autocomplete="new-password"
                         hint="Minimal 8 karakter. Sampaikan kepada pengguna melalui kanal yang aman." />

        <div class="flex flex-col-reverse gap-2 border-t border-line pt-5 sm:flex-row sm:justify-end">
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button type="submit" icon="user-add" data-loading-text="Menyimpan...">Buat Akun</x-button>
        </div>
    </form>
</x-dialog>
@endsection
