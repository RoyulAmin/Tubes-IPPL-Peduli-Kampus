{{--
    Feed Transparansi Publik (FeedController@index). Dapat dibuka tamu maupun pengguna login.

    Data: $tickets (paginator ComplaintTicket berstatus diproses/selesai/ditutup, withQueryString),
          $categories (kategori aktif), $filters (status, category_id, kategori, q).
    Filter query: status, kategori (kode), category_id, q (judul atau kode tiket).

    PRIVASI: identitas pelapor tiket anonim selalu ditampilkan sebagai "Anonim".
    Email, NIM, dan ID pengguna tidak pernah dirender.
--}}
@extends('layouts.app')

@section('title', 'Feed Publik')

@section('content')
@php
    $statusOptions = ['diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditutup' => 'Ditutup'];
    $categoryLabel = static fn ($category): string => $category?->kode === 'ANM' ? 'Lainnya' : ($category?->nama ?? 'Umum');

    $activeStatus = (string) ($filters['status'] ?? '');
    $activeKode = (string) ($filters['kategori'] ?? '');
    $activeCategoryId = is_numeric($filters['category_id'] ?? null) ? (int) $filters['category_id'] : null;
    $activeQuery = (string) ($filters['q'] ?? '');

    $kodeCategory = $activeKode !== '' ? $categories->firstWhere('kode', $activeKode) : null;
    $idCategory = $activeCategoryId !== null ? $categories->firstWhere('id', $activeCategoryId) : null;

    // Tautan untuk menghapus satu filter sambil mempertahankan filter lainnya.
    $currentQuery = array_filter([
        'status'      => $activeStatus,
        'kategori'    => $activeKode,
        'category_id' => $activeCategoryId,
        'q'           => $activeQuery,
    ], static fn ($value): bool => $value !== '' && $value !== null);
    $without = static fn (string $key): string => route('feed.index', \Illuminate\Support\Arr::except($currentQuery, [$key]));

    $chips = [];
    if ($activeQuery !== '') {
        $chips[] = ['Pencarian: "' . $activeQuery . '"', $without('q')];
    }
    if ($activeStatus !== '') {
        $chips[] = ['Status: ' . ($statusOptions[$activeStatus] ?? $activeStatus), $without('status')];
    }
    if ($activeKode !== '') {
        $chips[] = ['Kategori: ' . ($kodeCategory ? $categoryLabel($kodeCategory) : $activeKode), $without('kategori')];
    }
    if ($activeCategoryId !== null) {
        $chips[] = ['Kategori: ' . ($idCategory ? $categoryLabel($idCategory) : '#' . $activeCategoryId), $without('category_id')];
    }
    $hasFilters = $chips !== [];
@endphp

<div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

    <x-page-header title="Feed Transparansi Publik"
                   description="Pengaduan kampus yang sedang diproses atau telah diselesaikan. Identitas pelapor yang memilih anonim selalu dirahasiakan." />

    {{-- Pencarian & filter (GET) --}}
    <form method="GET" action="{{ route('feed.index') }}" role="search" aria-label="Cari dan saring feed publik"
          class="rounded-2xl border border-line bg-surface p-4 shadow-card sm:p-5">
        <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_11rem_13rem_auto] md:items-end">
            <div>
                <label for="q" class="block text-sm font-semibold text-ink">Cari</label>
                <div class="relative mt-1.5">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <input type="search" id="q" name="q" value="{{ $activeQuery }}" maxlength="150"
                           placeholder="Judul atau kode tiket" autocomplete="off"
                           class="block h-11 w-full appearance-none rounded-lg border border-line bg-surface pl-10 pr-3 text-sm text-ink placeholder:text-slate-400 transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                </div>
            </div>
            <x-form.select name="status" label="Status">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $value => $text)
                    <option value="{{ $value }}" @selected($activeStatus === $value)>{{ $text }}</option>
                @endforeach
            </x-form.select>
            <x-form.select name="kategori" label="Kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->kode }}" @selected($activeKode === $category->kode)>{{ $categoryLabel($category) }}</option>
                @endforeach
            </x-form.select>
            @if ($activeCategoryId !== null)
                <input type="hidden" name="category_id" value="{{ $activeCategoryId }}">
            @endif
            <x-button type="submit" icon="search" class="w-full md:w-auto">Terapkan</x-button>
        </div>

        @if ($hasFilters)
            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-4">
                <span class="text-xs font-semibold text-muted">Filter aktif:</span>
                @foreach ($chips as [$text, $href])
                    <a href="{{ $href }}"
                       class="inline-flex min-h-8 items-center gap-1.5 rounded-lg bg-brand-subtle px-2.5 py-1 text-xs font-semibold text-brand-deep transition-colors duration-150 hover:bg-rose-100">
                        <span class="break-all">{{ $text }}</span>
                        <x-icon name="x-mark" class="h-3.5 w-3.5" />
                        <span class="sr-only">Hapus filter ini</span>
                    </a>
                @endforeach
                <a href="{{ route('feed.index') }}" class="ml-auto inline-flex min-h-8 items-center rounded-lg px-2.5 text-xs font-semibold text-muted hover:bg-canvas hover:text-ink">
                    Hapus semua filter
                </a>
            </div>
        @endif
    </form>

    @if ($tickets->isEmpty())
        @if ($hasFilters)
            <x-empty-state title="Tidak ada pengaduan yang cocok" icon="search"
                           description="Coba ubah kata kunci pencarian atau hapus sebagian filter.">
                <x-button variant="secondary" href="{{ route('feed.index') }}">Hapus semua filter</x-button>
            </x-empty-state>
        @else
            <x-empty-state title="Belum ada pengaduan publik" icon="newspaper"
                           description="Pengaduan akan tampil di sini setelah mulai diproses oleh petugas kampus." />
        @endif
    @else
        <ul class="grid gap-4 md:grid-cols-2" aria-label="Daftar pengaduan publik">
            @foreach ($tickets as $ticket)
                @php
                    $category = $ticket->service?->category;
                    $pelapor = $ticket->is_anonymous ? 'Anonim' : ($ticket->user?->nama ?? 'Mahasiswa');
                @endphp
                <li class="group relative flex flex-col rounded-2xl border border-line bg-surface p-5 shadow-card transition duration-150 hover:border-slate-300 hover:shadow-raised focus-within:ring-2 focus-within:ring-brand focus-within:ring-offset-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $ticket->kode_tiket }}</span>
                        <x-status-badge :status="$ticket->status" />
                        @if ($ticket->prioritas)
                            <x-priority-badge :priority="$ticket->prioritas" />
                        @endif
                    </div>
                    <h2 class="mt-3 text-base font-bold leading-snug tracking-tight break-words text-ink">
                        <a href="{{ route('feed.show', $ticket->kode_tiket) }}" class="after:absolute after:inset-0 after:rounded-2xl focus-visible:outline-none">
                            {{ $ticket->judul }}
                        </a>
                    </h2>
                    <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-slate-600">{{ $ticket->deskripsi }}</p>

                    <dl class="mt-4 grid gap-x-4 gap-y-2 border-t border-line pt-4 text-xs text-muted sm:grid-cols-2">
                        <div class="flex min-w-0 items-center gap-1.5">
                            <dt><x-icon name="tag" class="h-3.5 w-3.5" /><span class="sr-only">Kategori</span></dt>
                            <dd class="truncate font-medium text-slate-700">{{ $categoryLabel($category) }}@if ($ticket->service) &middot; {{ $ticket->service->nama }}@endif</dd>
                        </div>
                        <div class="flex min-w-0 items-center gap-1.5">
                            <dt><x-icon name="calendar" class="h-3.5 w-3.5" /><span class="sr-only">Dikirim</span></dt>
                            <dd class="font-medium text-slate-700">{{ $ticket->created_at?->locale('id')->translatedFormat('j M Y') ?? '-' }}</dd>
                        </div>
                        <div class="flex min-w-0 items-center gap-1.5">
                            <dt><x-icon name="map-pin" class="h-3.5 w-3.5" /><span class="sr-only">Lokasi</span></dt>
                            <dd class="truncate font-medium text-slate-700">{{ $ticket->location?->nama_lengkap ?: ($ticket->detail_lokasi ?: 'Lokasi tidak dicantumkan') }}</dd>
                        </div>
                        <div class="flex min-w-0 items-center gap-1.5">
                            <dt><x-icon name="{{ $ticket->is_anonymous ? 'lock' : 'user' }}" class="h-3.5 w-3.5" /><span class="sr-only">Pelapor</span></dt>
                            <dd class="truncate font-medium text-slate-700">{{ $pelapor }}</dd>
                        </div>
                    </dl>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$tickets" label="pengaduan publik" />
    @endif

    @guest
        <section class="flex flex-col gap-4 rounded-2xl border border-line bg-surface p-5 shadow-card sm:flex-row sm:items-center sm:justify-between sm:p-6" aria-labelledby="judul-ajakan">
            <div>
                <h2 id="judul-ajakan" class="text-base font-bold text-ink">Punya kendala di kampus?</h2>
                <p class="mt-0.5 text-sm text-muted">Masuk atau daftar dengan email mahasiswa untuk menyampaikan pengaduan.</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <x-button variant="secondary" href="{{ route('login') }}" icon="login">Masuk</x-button>
                @if (Route::has('register'))
                    <x-button href="{{ route('register') }}" icon="user-add">Daftar</x-button>
                @endif
            </div>
        </section>
    @endguest
</div>
@endsection
