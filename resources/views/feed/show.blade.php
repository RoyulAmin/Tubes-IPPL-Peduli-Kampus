{{--
    Detail tiket Feed Transparansi Publik (FeedController@show).

    Data: $ticket (ComplaintTicket publik) dengan relasi user:id,nama, service.category,
          location, dan logs yang sudah dibatasi ke log publik (is_internal = false).

    PRIVASI (wajib):
      - Tiket anonim: pelapor selalu "Anonim"; relasi user tidak dirender sama sekali.
      - Tidak merender email, NIM, ID pengguna, catatan internal, lampiran, atau nama petugas.
      - Tidak ada data model yang diserialisasi ke JavaScript, atribut data-*, atau metadata halaman.
      - Log disaring ulang (is_internal = false) sebagai lapisan pertahanan tambahan.
--}}
@extends('layouts.app')

@section('title', 'Detail Feed Publik')

@section('content')
@php
    $category = $ticket->service?->category;
    $kategori = $category?->kode === 'ANM' ? 'Lainnya' : ($category?->nama ?? 'Umum');
    $pelapor = $ticket->is_anonymous ? 'Anonim' : ($ticket->user?->nama ?? 'Mahasiswa');

    $lokasi = $ticket->location?->nama_lengkap;
    if (is_string($ticket->detail_lokasi) && $ticket->detail_lokasi !== '') {
        $lokasi = $lokasi ? $lokasi . ' (' . $ticket->detail_lokasi . ')' : $ticket->detail_lokasi;
    }

    $logTitles = [
        'dibuat'            => 'Laporan diterima',
        'klasifikasi_ai'    => 'Analisis AI IndoBERT',
        'diverifikasi'      => 'Laporan ditinjau',
        'ditugaskan'        => 'Petugas ditugaskan',
        'dialihkan'         => 'Dialihkan ke divisi lain',
        'status_diubah'     => 'Status diperbarui',
        'tanggapan_petugas' => 'Tanggapan petugas',
        'komentar_pemohon'  => 'Komentar pelapor',
        'diselesaikan'      => 'Penanganan selesai',
        'dibuka_kembali'    => 'Tiket dibuka kembali',
        'ditutup'           => 'Tiket ditutup',
        'ditolak'           => 'Laporan ditolak',
    ];
    // Diurutkan kronologis di sini karena relasi logs() bawaan memakai latest().
    $riwayat = $ticket->logs->where('is_internal', false)->sortBy('created_at')->values();
    $responsMenit = $ticket->hitungWaktuRespons();
    $selesaiMenit = $ticket->hitungWaktuPenyelesaian();
@endphp

<div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <div>
        <a href="{{ route('feed.index') }}"
           class="-ml-2 inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm font-semibold text-muted transition-colors duration-150 hover:bg-surface hover:text-ink">
            <x-icon name="arrow-left" class="h-4 w-4" /> Feed Publik
        </a>
    </div>

    <section class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6" aria-labelledby="judul-tiket">
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $ticket->kode_tiket }}</span>
            <x-status-badge :status="$ticket->status" />
            @if ($ticket->prioritas)
                <x-priority-badge :priority="$ticket->prioritas" />
            @endif
        </div>
        <h1 id="judul-tiket" class="mt-3 text-2xl font-bold leading-tight tracking-tight break-words text-ink sm:text-[1.75rem]">{{ $ticket->judul }}</h1>

        <dl class="mt-5 grid gap-4 border-t border-line pt-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted"><x-icon name="tag" class="h-3.5 w-3.5" /> Kategori</dt>
                <dd class="mt-1 font-medium text-ink">{{ $kategori }}</dd>
            </div>
            <div>
                <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted"><x-icon name="document" class="h-3.5 w-3.5" /> Jenis layanan</dt>
                <dd class="mt-1 font-medium break-words text-ink">{{ $ticket->service?->nama ?? '-' }}</dd>
            </div>
            <div>
                <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted"><x-icon name="calendar" class="h-3.5 w-3.5" /> Dikirim</dt>
                <dd class="mt-1 font-medium text-ink">{{ $ticket->created_at?->locale('id')->translatedFormat('j F Y, H.i') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted"><x-icon name="{{ $ticket->is_anonymous ? 'lock' : 'user' }}" class="h-3.5 w-3.5" /> Pelapor</dt>
                <dd class="mt-1 font-medium text-ink">{{ $pelapor }}</dd>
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
                        <dd class="mt-1 text-[15px] leading-relaxed break-words text-ink">{{ $lokasi ?: 'Lokasi tidak dicantumkan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-muted">Deskripsi</dt>
                        <dd class="mt-1 whitespace-pre-line text-[15px] leading-relaxed break-words text-ink">{{ $ticket->deskripsi }}</dd>
                    </div>
                </dl>
            </section>

            <section aria-labelledby="judul-riwayat">
                <h2 id="judul-riwayat" class="mb-3 text-base font-bold text-ink">Riwayat penanganan publik</h2>
                @if ($riwayat->isEmpty())
                    <x-empty-state title="Belum ada riwayat publik" description="Pembaruan penanganan yang bersifat publik akan tampil di sini." icon="clock" />
                @else
                    <ol class="rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6">
                        @foreach ($riwayat as $log)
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
                                    <p class="text-sm font-semibold text-ink">{{ $logTitles[$log->action] ?? 'Pembaruan tiket' }}</p>
                                    <p class="mt-0.5 text-xs text-muted">
                                        <time datetime="{{ $log->created_at?->toIso8601String() }}">{{ $log->created_at?->locale('id')->translatedFormat('j M Y, H.i') ?? '-' }}</time>
                                    </p>
                                    @if (filled($log->pesan))
                                        <p class="mt-2 text-sm leading-relaxed break-words text-slate-700">{{ $log->pesan }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <aside class="min-w-0 space-y-6">
            <section class="rounded-2xl border border-line bg-surface p-5 shadow-card" aria-labelledby="judul-kinerja">
                <h2 id="judul-kinerja" class="text-base font-bold text-ink">Waktu penanganan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-muted">Respons pertama</dt>
                        <dd class="text-right font-semibold text-ink"><x-duration :minutes="$responsMenit" empty="Belum tercatat" /></dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-muted">Penyelesaian</dt>
                        <dd class="text-right font-semibold text-ink"><x-duration :minutes="$selesaiMenit" empty="Belum selesai" /></dd>
                    </div>
                    @if ($ticket->rating !== null)
                        <div class="flex items-start justify-between gap-3 border-t border-line pt-3">
                            <dt class="text-muted">Rating pelapor</dt>
                            <dd class="flex items-center gap-0.5 text-warning" aria-label="{{ (int) $ticket->rating }} dari 5">
                                @for ($i = 1; $i <= 5; $i++)
                                    <x-icon name="star" :class="'h-4 w-4 ' . ($i <= (int) $ticket->rating ? 'fill-current' : 'text-slate-300')" />
                                @endfor
                                <span class="ml-1.5 font-semibold text-ink">{{ (int) $ticket->rating }}/5</span>
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($ticket->is_anonymous)
                <p class="flex items-start gap-2 rounded-xl bg-slate-100 px-3.5 py-3 text-xs leading-relaxed text-slate-700">
                    <x-icon name="lock" class="mt-px h-4 w-4 text-muted" />
                    Pelapor memilih merahasiakan identitas. Nama pelapor tidak ditampilkan pada feed publik.
                </p>
            @endif

            <p class="text-xs leading-relaxed text-muted">
                Halaman ini hanya menampilkan informasi publik. Catatan internal petugas dan lampiran tidak ditampilkan.
            </p>
        </aside>
    </div>
</div>
@endsection
