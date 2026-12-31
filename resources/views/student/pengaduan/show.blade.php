@extends('layouts.app')

@section('title', 'Detail Pengaduan')

@section('content')
@php
    // Data dari StudentComplaintController@show (riwayat hanya berisi log publik).
    $p = (object) $pengaduan;
    $lampiran = collect($p->lampiran ?? [])->map(fn ($l) => (object) $l);
    $riwayat = collect($p->riwayat ?? [])->map(fn ($r) => (object) $r);
@endphp

<div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <div>
        <a href="{{ route('pengaduan.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 -ml-2 text-sm font-semibold text-muted transition-colors duration-150 hover:bg-surface hover:text-ink">
            <x-icon name="arrow-left" class="h-4 w-4" /> Pengaduan Saya
        </a>
    </div>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error">{{ $errors->first() }}</x-alert>
    @endif

    {{-- Identitas tiket --}}
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6">
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $p->kode }}</span>
            <x-status-badge :status="$p->status" />
            @if (! empty($p->anonim))
                <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">
                    <x-icon name="lock" class="h-3.5 w-3.5" /> Identitas dirahasiakan
                </span>
            @endif
        </div>
        <h1 class="mt-3 text-2xl font-bold leading-tight tracking-tight break-words text-ink sm:text-[1.75rem]">{{ $p->judul }}</h1>

        <dl class="mt-5 grid gap-4 border-t border-line pt-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted"><x-icon name="clipboard" class="h-3.5 w-3.5" /> Kategori</dt>
                <dd class="mt-1 font-medium text-ink">{{ $p->kategori }}</dd>
            </div>
            <div>
                <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted"><x-icon name="document" class="h-3.5 w-3.5" /> Jenis layanan</dt>
                <dd class="mt-1 font-medium break-words text-ink">{{ $p->subkategori }}</dd>
            </div>
            <div>
                <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted"><x-icon name="calendar" class="h-3.5 w-3.5" /> Dikirim</dt>
                <dd class="mt-1 font-medium text-ink">{{ $p->waktu }}</dd>
            </div>
            <div>
                <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted"><x-icon name="user" class="h-3.5 w-3.5" /> Petugas</dt>
                <dd class="mt-1 font-medium text-ink">{{ $p->petugas ?? 'Belum ditugaskan' }}</dd>
            </div>
        </dl>
    </section>

    <div class="grid items-start gap-6 lg:grid-cols-3 lg:gap-8">
        <div class="min-w-0 space-y-6 lg:col-span-2">

            <section class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6" aria-labelledby="judul-uraian">
                <h2 id="judul-uraian" class="text-base font-bold text-ink">Uraian pengaduan</h2>
                <dl class="mt-4 space-y-4">
                    <div>
                        <dt class="flex items-center gap-1.5 text-sm font-semibold text-muted"><x-icon name="map-pin" class="h-4 w-4" /> Lokasi kejadian</dt>
                        <dd class="mt-1 text-[15px] leading-relaxed break-words text-ink">{{ $p->lokasi }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-muted">Deskripsi</dt>
                        <dd class="mt-1 whitespace-pre-line text-[15px] leading-relaxed break-words text-ink">{{ $p->deskripsi }}</dd>
                    </div>
                </dl>
                @if (! empty($p->anonim))
                    <p class="mt-5 flex items-start gap-2 rounded-xl bg-slate-50 px-3.5 py-3 text-xs leading-relaxed text-slate-700">
                        <x-icon name="lock" class="mt-px h-4 w-4 text-muted" />
                        Nama Anda tidak ditampilkan pada tampilan umum. Petugas divisi yang menangani dan Super Admin tetap dapat melihat identitas Anda.
                    </p>
                @endif
            </section>

            <section aria-labelledby="judul-riwayat">
                <h2 id="judul-riwayat" class="mb-3 text-base font-bold text-ink">Riwayat penanganan</h2>
                @if ($riwayat->isEmpty())
                    <x-empty-state title="Belum ada riwayat" description="Pembaruan dari petugas akan tampil di sini." icon="clock" />
                @else
                    <ol class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6">
                        @foreach ($riwayat as $r)
                            <li class="relative flex gap-4 pb-6 last:pb-0">
                                @unless ($loop->last)
                                    <span class="absolute left-[11px] top-7 h-[calc(100%-1.5rem)] w-px bg-line" aria-hidden="true"></span>
                                @endunless
                                <span @class([
                                    'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full ring-4 ring-surface',
                                    'bg-brand text-white' => $loop->last,
                                    'bg-brand-subtle text-brand' => ! $loop->last,
                                ])>
                                    <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink">{{ $r->judul }}</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $r->jam }}</p>
                                    @if (($r->keterangan ?? '-') !== '-')
                                        <p class="mt-2 text-sm leading-relaxed break-words text-slate-700">{{ $r->keterangan }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            {{-- Komentar tindak lanjut (POST pengaduan.comment; status mentah diajukan/diverifikasi/diproses) --}}
            @if (in_array($p->raw_status ?? null, ['diajukan', 'diverifikasi', 'diproses'], true) && Route::has('pengaduan.comment'))
                <section class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6" aria-labelledby="judul-komentar">
                    <h2 id="judul-komentar" class="text-base font-bold text-ink">Tambahkan informasi tindak lanjut</h2>
                    <p class="mt-0.5 text-sm text-muted">Sampaikan perkembangan atau informasi tambahan kepada petugas. Komentar akan tercatat di riwayat penanganan.</p>
                    <form action="{{ route('pengaduan.comment', $p->kode) }}" method="POST" class="mt-4 space-y-4"
                          id="form-komentar" data-submit-once>
                        @csrf
                        <x-form.textarea name="pesan" label="Komentar" required rows="4" :maxlength="1000" minlength="3" counter
                                         placeholder="Contoh: Kerusakan masih terjadi hari ini pukul 08.00 di ruangan yang sama."
                                         hint="Minimal 3 karakter, maksimal 1000 karakter." />
                        <div class="flex justify-end">
                            <x-button type="submit" icon="send" data-loading-text="Mengirim...">Kirim Komentar</x-button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        <aside class="min-w-0 space-y-6">
            <section aria-labelledby="judul-lampiran">
                <h2 id="judul-lampiran" class="mb-3 text-base font-bold text-ink">Lampiran</h2>
                @if ($lampiran->isEmpty())
                    <x-empty-state title="Tidak ada lampiran" description="Pengaduan ini dikirim tanpa berkas pendukung." icon="paperclip" />
                @else
                    <ul class="space-y-2.5">
                        @foreach ($lampiran as $l)
                            <li class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-3.5 shadow-card">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-[11px] font-bold text-slate-600">{{ $l->tipe }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink" title="{{ $l->nama }}">{{ $l->nama }}</p>
                                    <p class="text-xs text-muted">{{ $l->ukuran }} &middot; {{ ($l->jenis ?? '') === 'penanganan' ? 'Bukti penanganan' : 'Bukti pelapor' }}</p>
                                </div>
                                <a href="{{ $l->url }}" target="_blank" rel="noopener"
                                   class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-muted transition-colors duration-150 hover:bg-canvas hover:text-brand"
                                   aria-label="Buka lampiran {{ $l->nama }} di tab baru">
                                    <x-icon name="external-link" class="h-4 w-4" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($canRate ?? false)
                <section class="rounded-2xl border border-brand/20 bg-surface p-5 shadow-card" aria-labelledby="judul-rating">
                    <h2 id="judul-rating" class="text-base font-bold text-ink">Beri rating penanganan</h2>
                    <p class="mt-1 text-sm text-muted">Penilaian Anda membantu kampus meningkatkan layanan.</p>
                    <form action="{{ route('pengaduan.rate', $p->kode) }}" method="POST" class="mt-4 space-y-4" id="form-rating">
                        @csrf
                        <fieldset>
                            <legend class="text-sm font-semibold text-ink">Tingkat kepuasan<span class="text-danger-strong" aria-hidden="true"> *</span></legend>
                            <div class="mt-2 flex flex-row-reverse justify-end gap-1">
                                @foreach ([5 => 'Sangat puas', 4 => 'Puas', 3 => 'Cukup', 2 => 'Kurang puas', 1 => 'Tidak puas'] as $value => $text)
                                    <input type="radio" id="rating-{{ $value }}" name="rating" value="{{ $value }}" class="peer sr-only" required
                                           @checked((int) old('rating') === $value)>
                                    <label for="rating-{{ $value }}" title="{{ $value }} - {{ $text }}"
                                           class="cursor-pointer rounded-lg p-1 text-slate-300 transition-colors duration-150 hover:text-warning peer-hover:text-warning peer-checked:text-warning peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40 [&:hover~label]:text-warning">
                                        <x-icon name="star" class="h-8 w-8 fill-current" />
                                        <span class="sr-only">{{ $value }} dari 5, {{ $text }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <x-form.error name="rating" />
                        </fieldset>
                        <x-form.textarea name="ulasan" label="Ulasan" rows="3" :maxlength="1000" counter
                                         placeholder="Tulis masukan Anda terhadap penanganan (opsional)." />
                        <x-button type="submit" class="w-full" icon="star">Kirim Rating</x-button>
                    </form>
                </section>
            @elseif (! empty($p->rating))
                <section class="rounded-2xl border border-success/20 bg-success-subtle p-5" aria-label="Rating Anda">
                    <p class="text-sm font-semibold text-ink">Rating Anda</p>
                    <p class="mt-2 flex items-center gap-0.5 text-warning" aria-label="{{ $p->rating }} dari 5">
                        @for ($i = 1; $i <= 5; $i++)
                            <x-icon name="star" :class="'h-5 w-5 ' . ($i <= $p->rating ? 'fill-current' : 'text-slate-300')" />
                        @endfor
                        <span class="ml-2 text-sm font-semibold text-ink">{{ $p->rating }}/5</span>
                    </p>
                    @if (! empty($p->ulasan))
                        <p class="mt-2 text-sm leading-relaxed break-words text-slate-700">{{ $p->ulasan }}</p>
                    @endif
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
