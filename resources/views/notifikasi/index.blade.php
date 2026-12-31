@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
@php
    $typeMeta = [
        'status'     => ['arrow-path', 'Status pengaduan'],
        'tanggapan'  => ['chat', 'Tanggapan'],
        'penugasan'  => ['inbox', 'Penugasan'],
        'pengumuman' => ['bell', 'Pengumuman'],
        'sistem'     => ['alert-circle', 'Sistem'],
    ];
@endphp

<div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Notifikasi"
                   :description="$unreadCount > 0 ? $unreadCount . ' notifikasi belum dibaca.' : 'Semua notifikasi sudah dibaca.'">
        @if ($unreadCount > 0)
            <x-slot:actions>
                <form action="{{ route('notifikasi.read-all') }}" method="POST">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm" icon="check" class="w-full sm:w-auto">Tandai semua dibaca</x-button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    @if ($notifications->isEmpty())
        <x-empty-state title="Belum ada notifikasi"
                       description="Pemberitahuan tentang perubahan status dan tanggapan pengaduan akan muncul di sini." icon="bell" />
    @else
        <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface shadow-card">
            @foreach ($notifications as $notification)
                @php
                    [$icon, $typeLabel] = $typeMeta[$notification->tipe] ?? ['bell', 'Notifikasi'];
                    $unread = ! $notification->is_read;
                    $kode = $notification->ticket?->kode_tiket;
                @endphp
                <li @class(['relative flex gap-3 px-4 py-4 sm:gap-4 sm:px-5', 'bg-brand-subtle/40' => $unread])>
                    @if ($unread)
                        <span class="absolute inset-y-0 left-0 w-1 bg-brand" aria-hidden="true"></span>
                    @endif
                    <span @class([
                        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                        'bg-brand text-white shadow-brand' => $unread,
                        'bg-slate-100 text-slate-500' => ! $unread,
                    ])>
                        <x-icon :name="$icon" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <p @class(['text-sm break-words text-ink', 'font-bold' => $unread, 'font-semibold' => ! $unread])>{{ $notification->judul }}</p>
                            @if ($unread)
                                <span class="rounded-md bg-brand px-1.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white">Baru</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm leading-relaxed break-words text-slate-700">{{ $notification->pesan }}</p>
                        <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                            <span>{{ $typeLabel }}</span>
                            @if ($kode)
                                <span class="font-semibold tabular-nums text-slate-600">{{ $kode }}</span>
                            @endif
                            @if ($notification->created_at)
                                <time datetime="{{ $notification->created_at->toIso8601String() }}"
                                      title="{{ $notification->created_at->locale('id')->translatedFormat('j F Y, H.i') }}">
                                    {{ $notification->created_at->locale('id')->diffForHumans() }}
                                </time>
                            @endif
                        </p>

                        @if ($kode || $unread)
                            <div class="mt-3 flex flex-wrap gap-2">
                                @if ($kode)
                                    <form action="{{ route('notifikasi.read', $notification) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="buka" value="1">
                                        <x-button type="submit" size="sm" variant="secondary" icon="arrow-right">Lihat pengaduan</x-button>
                                    </form>
                                @endif
                                @if ($unread)
                                    <form action="{{ route('notifikasi.read', $notification) }}" method="POST">
                                        @csrf
                                        @if ($notifications->currentPage() > 1)
                                            <input type="hidden" name="page" value="{{ $notifications->currentPage() }}">
                                        @endif
                                        <x-button type="submit" size="sm" variant="ghost" icon="check">Tandai dibaca</x-button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$notifications" label="notifikasi" />
    @endif
</div>
@endsection
