@extends('layouts.app')

@section('title', 'Profil')

@section('content')
@php
    $roleLabel = match ($profile->role) {
        'user'       => 'Mahasiswa',
        'petugas'    => 'Petugas',
        'superadmin' => 'Super Admin',
        default      => 'Pengguna',
    };
    $idLabel = $profile->role === 'user' ? 'NIM' : 'NIP';
    $initials = collect(preg_split('/\s+/', trim((string) $profile->nama)) ?: [])
        ->filter()->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    // Data institusional (hanya baca). Nama dan nomor HP dapat diubah lewat formulir di bawah.
    $fields = [
        ['mail', 'Email kampus', $profile->email],
        ['identification', $idLabel, $profile->nim_nip],
        ['shield-check', 'Peran', $roleLabel],
    ];
    if ($profile->role === 'petugas') {
        $fields[] = ['building', 'Divisi', $profile->category?->nama ?? 'Belum ditetapkan'];
    }
    $fields[] = ['calendar', 'Terdaftar sejak', $profile->created_at?->locale('id')->translatedFormat('j F Y')];

    $profileErrors = $errors->hasAny(['nama', 'no_hp']);
    $passwordErrors = $errors->hasAny(['current_password', 'password', 'password_confirmation']);
@endphp

<div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <section class="on-brand relative overflow-hidden rounded-3xl bg-brand-hero p-5 text-white shadow-brand sm:p-7">
        <div class="pointer-events-none absolute -right-20 -top-20 h-56 w-56 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center">
            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white text-xl font-bold text-brand-deep shadow-card" aria-hidden="true">
                {{ $initials !== '' ? $initials : 'U' }}
            </span>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight break-words">{{ $profile->nama }}</h1>
                <p class="mt-1 break-all text-sm text-white/90">{{ $profile->email }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold ring-1 ring-white/25">{{ $roleLabel }}</span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold ring-1 ring-white/25">
                        <x-icon name="check-circle" class="h-3.5 w-3.5" /> {{ $profile->is_active ? 'Akun aktif' : 'Akun nonaktif' }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error">{{ session('error') }}</x-alert>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-5">

        {{-- Informasi pribadi (PUT profil.update: nama, no_hp) --}}
        <section class="rounded-2xl border border-line bg-surface shadow-card lg:col-span-3" aria-labelledby="judul-data-pribadi">
            <div class="border-b border-line px-5 py-4 sm:px-6">
                <h2 id="judul-data-pribadi" class="text-base font-bold text-ink">Informasi pribadi</h2>
                <p class="mt-0.5 text-sm text-muted">Nama dan nomor HP dapat Anda perbarui sendiri.</p>
            </div>

            <form action="{{ route('profil.update') }}" method="POST" class="space-y-5 px-5 py-5 sm:px-6" data-submit-once id="form-profil">
                @csrf
                @method('PUT')

                @if ($profileErrors)
                    <x-alert type="error">Profil belum tersimpan. Periksa isian yang ditandai.</x-alert>
                @endif

                <x-form.input name="nama" label="Nama lengkap" :value="$profile->nama" required minlength="3" maxlength="100" autocomplete="name" />
                <x-form.input name="no_hp" type="tel" label="Nomor HP" :value="$profile->no_hp" maxlength="20"
                              autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx"
                              hint="Opsional. 8-20 karakter berupa angka, spasi, tanda plus, atau tanda hubung. Kosongkan untuk menghapus." />

                <div class="flex justify-end border-t border-line pt-5">
                    <x-button type="submit" icon="check" data-loading-text="Menyimpan...">Simpan Profil</x-button>
                </div>
            </form>
        </section>

        {{-- Data institusional (hanya baca) --}}
        <section class="rounded-2xl border border-line bg-surface shadow-card lg:col-span-2 lg:row-span-2" aria-labelledby="judul-data-akun">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-4 sm:px-6">
                <h2 id="judul-data-akun" class="text-base font-bold text-ink">Data institusi</h2>
                <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">
                    <x-icon name="lock" class="h-3.5 w-3.5" /> Hanya baca
                </span>
            </div>
            <dl class="divide-y divide-line">
                @foreach ($fields as [$icon, $label, $value])
                    <div class="px-5 py-3.5 sm:px-6">
                        <dt class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-muted">
                            <x-icon :name="$icon" class="h-4 w-4 text-slate-400" /> {{ $label }}
                        </dt>
                        <dd class="mt-1 text-sm font-semibold break-words text-ink">
                            {{ filled($value) ? $value : 'Belum diisi' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
            <p class="border-t border-line px-5 py-3.5 text-xs leading-relaxed text-muted sm:px-6">
                Perubahan email, {{ $idLabel }}, peran, atau divisi dilakukan oleh administrator kampus.
            </p>
        </section>

        {{-- Ubah password (PUT profil.password.update) --}}
        <section class="rounded-2xl border border-line bg-surface shadow-card lg:col-span-3" aria-labelledby="judul-password">
            <div class="border-b border-line px-5 py-4 sm:px-6">
                <h2 id="judul-password" class="text-base font-bold text-ink">Ubah password</h2>
                <p class="mt-0.5 text-sm text-muted">Masukkan password saat ini untuk konfirmasi. Password baru minimal 8 karakter dan harus berbeda.</p>
            </div>

            <form action="{{ route('profil.password.update') }}" method="POST" class="space-y-5 px-5 py-5 sm:px-6" data-submit-once id="form-password">
                @csrf
                @method('PUT')

                {{-- Bantu pengelola password mengaitkan kredensial dengan akun ini. --}}
                <input type="text" name="username" value="{{ $profile->email }}" autocomplete="username" class="hidden" tabindex="-1" aria-hidden="true" readonly disabled>

                @if ($passwordErrors)
                    <x-alert type="error">Password belum diperbarui. Periksa isian yang ditandai.</x-alert>
                @endif

                <x-form.password name="current_password" label="Password saat ini" required autocomplete="current-password" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.password name="password" label="Password baru" required minlength="8" autocomplete="new-password" />
                    <x-form.password name="password_confirmation" label="Konfirmasi password baru" required minlength="8" autocomplete="new-password" />
                </div>

                <div class="flex justify-end border-t border-line pt-5">
                    <x-button type="submit" icon="lock" data-loading-text="Memperbarui...">Perbarui Password</x-button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
