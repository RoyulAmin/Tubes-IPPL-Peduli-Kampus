@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    // Seluruh angka berasal dari DashboardController (sudah dibatasi sesuai role).
    $authUser     = Auth::user();
    $isOfficer    = Auth::check() && ($authUser->isStaff() || $authUser->isSuperAdmin());
    $isSuperAdmin = Auth::check() && $authUser->isSuperAdmin();
    $isStaff      = $isOfficer && ! $isSuperAdmin;

    $total    = (int) ($totalPengaduan ?? 0);
    $menunggu = (int) ($menungguDitinjau ?? 0);
    $diproses = (int) ($sedangDiproses ?? 0);
    $rampung  = (int) ($selesai ?? 0);
    // Sisa dari total yang tidak masuk tiga kelompok di atas (status ditolak).
    $lainnya  = max(0, $total - $menunggu - $diproses - $rampung);
    $tickets  = $recentTickets ?? collect();

    $divisionName = ($isStaff && $authUser->category_id) ? $authUser->category?->nama : null;

    $listRoute = $isOfficer ? route('petugas.pengaduan.index') : route('pengaduan.index');
    $filterRoute = fn (string $status): string => $isOfficer
        ? route('petugas.pengaduan.index', ['status' => $status])
        : route('pengaduan.index', ['status' => $status]);

    $copy = match (true) {
        $isSuperAdmin => [
            'title'       => 'Ringkasan Pengaduan Kampus',
            'description' => 'Pemantauan seluruh pengaduan lintas divisi Telkom University Surabaya.',
            'metrics'     => [
                ['Total pengaduan', $total, 'Seluruh divisi', 'inbox', 'brand'],
                ['Menunggu ditinjau', $menunggu, 'Diajukan atau diverifikasi', 'clock', 'warning'],
                ['Sedang diproses', $diproses, 'Dalam penanganan divisi', 'arrow-path', 'info'],
                ['Selesai', $rampung, 'Selesai atau ditutup', 'check-circle', 'success'],
            ],
            'recent'      => 'Pengaduan terbaru di seluruh divisi',
            'empty'       => 'Belum ada pengaduan yang tercatat di sistem.',
        ],
        $isStaff => [
            'title'       => 'Ruang Kerja Petugas',
            'description' => 'Pantau dan tindak lanjuti pengaduan yang masuk ke divisi Anda.',
            'metrics'     => [
                ['Pengaduan divisi', $total, 'Seluruh laporan divisi', 'inbox', 'brand'],
                ['Perlu ditinjau', $menunggu, 'Diajukan atau diverifikasi', 'clock', 'warning'],
                ['Sedang diproses', $diproses, 'Dalam penanganan', 'arrow-path', 'info'],
                ['Selesai', $rampung, 'Selesai atau ditutup', 'check-circle', 'success'],
            ],
            'recent'      => 'Pengaduan terbaru divisi',
            'empty'       => 'Belum ada pengaduan yang masuk ke divisi Anda.',
        ],
        default => [
            'title'       => 'Halo, ' . ($userName ?? 'Mahasiswa'),
            'description' => 'Ada kendala di kampus? Sampaikan sekarang dan pantau tindak lanjutnya di sini.',
            'metrics'     => [
                ['Pengaduan saya', $total, 'Semua laporan Anda', 'inbox', 'brand'],
                ['Menunggu ditinjau', $menunggu, 'Belum diverifikasi petugas', 'clock', 'warning'],
                ['Sedang diproses', $diproses, 'Sedang ditangani', 'arrow-path', 'info'],
                ['Selesai', $rampung, 'Telah ditangani', 'check-circle', 'success'],
            ],
            'recent'      => 'Pengaduan terbaru Anda',
            'empty'       => 'Pengaduan yang Anda kirim akan muncul di sini beserta statusnya.',
        ],
    };

    $composition = [
        ['Menunggu ditinjau', $menunggu, 'bg-warning'],
        ['Sedang diproses', $diproses, 'bg-info'],
        ['Selesai', $rampung, 'bg-success'],
        ['Ditolak', $lainnya, 'bg-slate-400'],
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:space-y-8 lg:px-8 lg:py-8">

    @if ($isOfficer)
        <div class="space-y-3">
            <x-page-header :title="$copy['title']" :description="$copy['description']">
                <x-slot:actions>
                    <x-button :href="route('petugas.pengaduan.index')" icon="inbox" class="w-full sm:w-auto">Kelola Pengaduan</x-button>
                </x-slot:actions>
            </x-page-header>

            @if ($isStaff)
                <p class="inline-flex max-w-full flex-wrap items-center gap-2 rounded-xl border border-line bg-surface px-3 py-2 text-sm shadow-card">
                    <x-icon name="building" class="h-4 w-4 text-brand" />
                    @if ($divisionName)
                        <span class="text-muted">Divisi</span>
                        <span class="font-semibold text-ink">{{ $divisionName }}</span>
                    @else
                        <span class="font-medium text-warning-strong">Divisi Anda belum ditetapkan. Hubungi Super Admin.</span>
                    @endif
                </p>
            @else
                <p class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-3 py-2 text-sm shadow-card">
                    <x-icon name="shield-check" class="h-4 w-4 text-brand" />
                    <span class="text-muted">Cakupan</span>
                    <span class="font-semibold text-ink">Seluruh divisi</span>
                </p>
            @endif
        </div>
    @else
        {{-- Hero mahasiswa: sapaan dan aksi utama. --}}
        <section class="on-brand relative overflow-hidden rounded-3xl bg-brand-hero px-5 py-6 text-white shadow-brand sm:px-8 sm:py-8">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-white/90">Portal Mahasiswa</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight break-words sm:text-3xl">{{ $copy['title'] }}</h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/90 sm:text-base">{{ $copy['description'] }}</p>
                </div>
                <x-button variant="light" size="lg" :href="route('pengaduan.create')" icon="plus" class="w-full shrink-0 sm:w-auto">Buat Pengaduan</x-button>
            </div>
        </section>
    @endif

    {{-- Perlu perhatian (petugas & super admin) --}}
    @if ($isOfficer)
        @if ($menunggu > 0)
            <div class="flex flex-col gap-3 rounded-2xl border border-warning/30 bg-warning-subtle p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-warning-strong shadow-card">
                        <x-icon name="alert-circle" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-ink">{{ $menunggu }} pengaduan menunggu ditinjau</p>
                        <p class="mt-0.5 text-sm text-slate-700">Verifikasi laporan agar dapat segera ditangani.</p>
                    </div>
                </div>
                <x-button variant="secondary" size="sm" :href="$filterRoute('perlu-aksi')" icon="arrow-right" class="w-full sm:w-auto">Tinjau sekarang</x-button>
            </div>
        @else
            <div class="flex items-center gap-3 rounded-2xl border border-success/20 bg-success-subtle px-4 py-3.5 sm:px-5">
                <x-icon name="check-circle" class="h-5 w-5 text-success-strong" />
                <p class="text-sm text-ink">Tidak ada pengaduan yang menunggu ditinjau.</p>
            </div>
        @endif
    @endif

    {{-- Info Kampus: maksimal tiga pengumuman aktif terbaru dari DashboardController ($announcements). --}}
    @php $announcementItems = $announcements ?? collect(); @endphp
    @if ($announcementItems->isNotEmpty())
        <section class="rounded-2xl border border-line bg-surface shadow-card" aria-labelledby="judul-info-kampus">
            <div class="flex items-center gap-3 border-b border-line px-4 py-3.5 sm:px-5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-subtle text-brand">
                    <x-icon name="megaphone" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <h2 id="judul-info-kampus" class="text-base font-bold tracking-tight text-ink">Info Kampus</h2>
                    <p class="text-xs text-muted">Pengumuman resmi terbaru dari kampus.</p>
                </div>
            </div>
            <ul class="divide-y divide-line" data-announcement-list>
                @foreach ($announcementItems as $item)
                    @php $contentId = 'info-kampus-isi-' . $item->id; @endphp
                    <li class="px-4 py-4 sm:px-5" data-announcement-item>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs">
                            <span class="rounded-md bg-brand-subtle px-2 py-0.5 font-semibold text-brand-deep">{{ $item->category?->nama ?? 'Umum' }}</span>
                            @if ($item->created_at)
                                <time datetime="{{ $item->created_at->toDateString() }}" class="text-muted">{{ $item->created_at?->locale('id')->translatedFormat('j M Y') }}</time>
                            @endif
                        </div>
                        <h3 class="mt-2 text-[15px] font-semibold leading-snug break-words text-ink">{{ $item->judul }}</h3>
                        <p id="{{ $contentId }}" data-expand-clamp="line-clamp-3"
                           class="mt-1 line-clamp-3 text-sm leading-relaxed break-words whitespace-pre-line text-slate-700">{{ $item->isi }}</p>
                        <button type="button" hidden data-expand-toggle aria-expanded="false" aria-controls="{{ $contentId }}"
                                data-collapsed-text="Selengkapnya" data-expanded-text="Ringkas"
                                class="mt-1 inline-flex min-h-9 items-center rounded-md text-sm font-semibold text-brand underline-offset-2 transition-colors duration-150 hover:text-brand-deep hover:underline">
                            <span data-expand-label>Selengkapnya</span>
                            <span class="sr-only">: {{ $item->judul }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Metrik --}}
    <section aria-label="Ringkasan pengaduan">
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            @foreach ($copy['metrics'] as [$label, $value, $hint, $icon, $tone])
                <x-metric-card :label="$label" :value="$value" :hint="$hint" :icon="$icon" :tone="$tone" />
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-3 lg:gap-8">

        {{-- Pengaduan terbaru --}}
        <section class="min-w-0 lg:col-span-2" aria-labelledby="judul-terbaru">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="judul-terbaru" class="text-lg font-bold tracking-tight text-ink">{{ $copy['recent'] }}</h2>
                @if ($tickets->isNotEmpty())
                    <a href="{{ $listRoute }}" class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2 py-1 text-sm font-semibold text-brand transition-colors duration-150 hover:bg-brand-subtle">
                        Lihat semua
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </a>
                @endif
            </div>

            @if ($tickets->isEmpty())
                <x-empty-state title="Belum ada pengaduan" :description="$copy['empty']" icon="inbox">
                    @unless ($isOfficer)
                        <x-button :href="route('pengaduan.create')" icon="plus">Buat Pengaduan</x-button>
                    @endunless
                </x-empty-state>
            @else
                <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface shadow-card">
                    @foreach ($tickets as $ticket)
                        @php
                            $category = $ticket->service?->category;
                            $categoryLabel = $isOfficer
                                ? ($category?->nama ?? 'Umum')
                                : ($category?->kode === 'ANM' ? 'Lainnya' : ($category?->nama ?? 'Umum'));
                            $location = $ticket->location?->nama_lengkap ?? $ticket->detail_lokasi;
                            $detailUrl = $isOfficer
                                ? route('petugas.pengaduan.show', $ticket->kode_tiket)
                                : route('pengaduan.show', $ticket->kode_tiket);
                        @endphp
                        <li>
                            <a href="{{ $detailUrl }}" class="group flex flex-col gap-3 px-4 py-4 transition-colors duration-150 hover:bg-canvas sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-5">
                                <div class="min-w-0">
                                    <p class="text-[15px] font-semibold leading-snug break-words text-ink group-hover:text-brand-deep">{{ $ticket->judul }}</p>
                                    <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-semibold tabular-nums text-slate-700">{{ $ticket->kode_tiket }}</span>
                                        <span>{{ $categoryLabel }}</span>
                                        @if ($isOfficer && $location)
                                            <span class="inline-flex min-w-0 items-center gap-1">
                                                <x-icon name="map-pin" class="h-3.5 w-3.5" />
                                                <span class="break-words">{{ $location }}</span>
                                            </span>
                                        @endif
                                        @if ($ticket->created_at)
                                            <time datetime="{{ $ticket->created_at->toDateString() }}">{{ $ticket->created_at->locale('id')->translatedFormat('j M Y') }}</time>
                                        @endif
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    @if ($isOfficer && $ticket->prioritas)
                                        <x-priority-badge :priority="$ticket->prioritas" />
                                    @endif
                                    <x-status-badge :status="$ticket->status" />
                                    <x-icon name="chevron-right" class="hidden h-4 w-4 text-slate-400 transition-transform duration-150 group-hover:translate-x-0.5 sm:block" />
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Panel samping --}}
        <aside class="min-w-0 space-y-6" aria-label="Informasi tambahan">
            @if ($total > 0)
                <section class="rounded-2xl border border-line bg-surface p-5 shadow-card" aria-labelledby="judul-komposisi">
                    <h2 id="judul-komposisi" class="text-base font-bold text-ink">Komposisi status</h2>
                    <p class="mt-0.5 text-xs text-muted">Dari {{ $total }} pengaduan {{ $isSuperAdmin ? 'di seluruh divisi' : ($isStaff ? 'divisi' : 'Anda') }}.</p>
                    <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-slate-100" role="img"
                         aria-label="Menunggu {{ $menunggu }}, diproses {{ $diproses }}, selesai {{ $rampung }}, ditolak {{ $lainnya }}">
                        @foreach ($composition as [$label, $count, $color])
                            @if ($count > 0)
                                <span class="{{ $color }} h-full" style="width: {{ round($count / $total * 100, 2) }}%"></span>
                            @endif
                        @endforeach
                    </div>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($composition as [$label, $count, $color])
                            @if ($count > 0 || $label !== 'Ditolak')
                                <li class="flex items-center justify-between gap-3">
                                    <span class="flex items-center gap-2 text-slate-700"><span class="h-2.5 w-2.5 rounded-full {{ $color }}" aria-hidden="true"></span>{{ $label }}</span>
                                    <span class="font-semibold tabular-nums text-ink">{{ $count }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($isOfficer)
                <section aria-labelledby="judul-antrean">
                    <h2 id="judul-antrean" class="mb-3 text-base font-bold text-ink">Antrean pengaduan</h2>
                    <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface text-sm shadow-card">
                        @foreach ([
                            ['Perlu ditinjau', $menunggu, 'perlu-aksi', 'clock'],
                            ['Sedang diproses', $diproses, 'diproses', 'arrow-path'],
                            ['Selesai', $rampung, 'selesai', 'check-circle'],
                        ] as [$label, $count, $status, $icon])
                            <li>
                                <a href="{{ $filterRoute($status) }}" class="group flex items-center justify-between gap-3 px-4 py-3 transition-colors duration-150 hover:bg-canvas">
                                    <span class="flex items-center gap-2.5 text-ink"><x-icon :name="$icon" class="h-4 w-4 text-slate-400" />{{ $label }}</span>
                                    <span class="flex items-center gap-2">
                                        <span class="font-semibold tabular-nums text-ink">{{ $count }}</span>
                                        <x-icon name="chevron-right" class="h-4 w-4 text-slate-400 transition-transform duration-150 group-hover:translate-x-0.5" />
                                    </span>
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="{{ $listRoute }}" class="flex items-center justify-between gap-3 px-4 py-3 font-semibold text-brand transition-colors duration-150 hover:bg-brand-subtle">
                                Semua pengaduan
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        </li>
                    </ul>
                </section>
            @else
                <section class="rounded-2xl border border-line bg-surface p-5 shadow-card" aria-labelledby="judul-alur">
                    <h2 id="judul-alur" class="text-base font-bold text-ink">Alur status pengaduan</h2>
                    <ol class="mt-4 space-y-0">
                        @foreach ([
                            ['menunggu', 'Laporan diterima dan menunggu verifikasi petugas.'],
                            ['ditinjau', 'Petugas sedang memverifikasi laporan Anda.'],
                            ['diproses', 'Laporan sedang ditangani divisi terkait.'],
                            ['selesai', 'Penanganan selesai. Anda dapat memberi rating.'],
                        ] as $i => [$status, $text])
                            <li class="relative flex gap-3 pb-5 last:pb-0">
                                @unless ($loop->last)
                                    <span class="absolute left-[11px] top-7 h-[calc(100%-1.25rem)] w-px bg-line" aria-hidden="true"></span>
                                @endunless
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-subtle text-xs font-bold text-brand">{{ $i + 1 }}</span>
                                <div class="min-w-0">
                                    <x-status-badge :status="$status" />
                                    <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
