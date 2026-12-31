<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    @php
        // Isi section sudah di-escape oleh Blade saat @section('title', '...') didefinisikan.
        $pageTitle = trim(View::yieldContent('title'));
    @endphp
    <title>{!! $pageTitle !== '' ? $pageTitle . ' - Telkomplain' : 'Telkomplain' !!}</title>
    @include('partials.theme')
</head>
@php
    $authUser = Auth::user();

    // Label tampilan saja; nilai role internal (user, petugas, superadmin) tidak diubah.
    $roleLabel = match ($authUser?->role) {
        'user'       => 'Mahasiswa',
        'petugas'    => 'Petugas',
        'superadmin' => 'Super Admin',
        default      => 'Pengguna',
    };
    $portalLabel = match ($authUser?->role) {
        'user'       => 'Portal Mahasiswa',
        'petugas'    => 'Portal Petugas',
        'superadmin' => 'Portal Super Admin',
        default      => 'Telkomplain',
    };

    $initials = collect(preg_split('/\s+/', trim((string) $authUser?->nama)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    // Jumlah nyata notifikasi belum dibaca milik pengguna aktif.
    $unreadCount = ($authUser && Route::has('notifikasi.index'))
        ? \App\Models\Notification::hitungBelumDibaca((int) $authUser->id)
        : 0;

    // Navigasi berbasis role. Hanya route bernama yang benar-benar terdaftar yang ditampilkan.
    $navItem = static function (string $label, string $short, string $icon, string $routeName, array|string $activePatterns, array $extra = []): ?array {
        if (! Route::has($routeName)) {
            return null;
        }

        return array_merge([
            'label'  => $label,
            'short'  => $short,
            'icon'   => $icon,
            'href'   => route($routeName),
            'active' => request()->routeIs(...(array) $activePatterns),
        ], $extra);
    };

    $isStudent = (bool) $authUser?->isStudent();
    $isStaff = (bool) $authUser?->isStaff();
    $isSuperAdmin = (bool) $authUser?->isSuperAdmin();

    $dashboardItem = $authUser ? $navItem('Dashboard', 'Beranda', 'dashboard', 'dashboard', 'dashboard') : null;
    $feedItem = $navItem('Feed Publik', 'Feed', 'newspaper', 'feed.index', 'feed.*');
    $notifItem = $authUser ? $navItem('Notifikasi', 'Notifikasi', 'bell', 'notifikasi.index', 'notifikasi.*', ['count' => $unreadCount]) : null;
    $profilItem = $authUser ? $navItem('Profil', 'Profil', 'user', 'profil.show', 'profil.*') : null;

    $complaintItem = null;
    $createItem = null;
    if ($isStudent) {
        $complaintItem = $navItem('Pengaduan Saya', 'Pengaduan', 'clipboard', 'pengaduan.index', ['pengaduan.index', 'pengaduan.show']);
        // 'fab' => tampil sebagai tombol aksi utama melingkar di bottom navigation mobile.
        $createItem = $navItem('Buat Pengaduan', 'Buat', 'plus', 'pengaduan.create', 'pengaduan.create', ['fab' => true]);
    } elseif ($isStaff || $isSuperAdmin) {
        $complaintItem = $navItem($isSuperAdmin ? 'Semua Pengaduan' : 'Pengaduan Masuk', 'Pengaduan', 'inbox', 'petugas.pengaduan.index', 'petugas.pengaduan.*');
    }

    $adminItems = $isSuperAdmin ? array_values(array_filter([
        $navItem('Analitik Eksekutif', 'Analitik', 'chart-bar', 'admin.analytics', 'admin.analytics'),
        $navItem('Kelola Pengguna', 'Pengguna', 'users', 'admin.users.index', 'admin.users.*'),
        $navItem('Master Kategori', 'Kategori', 'tag', 'admin.categories.index', 'admin.categories.*'),
        $navItem('Master Layanan', 'Layanan', 'collection', 'admin.services.index', 'admin.services.*'),
        $navItem('Master Lokasi', 'Lokasi', 'map-pin', 'admin.locations.index', 'admin.locations.*'),
        $navItem('Pengumuman', 'Pengumuman', 'megaphone', 'admin.announcements.index', 'admin.announcements.*'),
    ])) : [];

    // Kelompok navigasi sidebar desktop.
    $navGroups = [];
    $navGroups[] = [
        'label' => $isSuperAdmin ? 'Portal Utama' : ($authUser ? $portalLabel : 'Telkomplain'),
        'items' => array_values(array_filter([$dashboardItem, $complaintItem, $createItem, $feedItem])),
    ];
    if ($adminItems !== []) {
        $navGroups[] = ['label' => 'Administrasi', 'items' => $adminItems];
    }
    $accountNav = array_values(array_filter([$notifItem, $profilItem]));
    if ($accountNav !== []) {
        $navGroups[] = ['label' => 'Akun', 'items' => $accountNav];
    }
    $navGroups = array_values(array_filter($navGroups, static fn (array $group): bool => $group['items'] !== []));

    // Bottom navigation mobile: maksimal lima slot. Tujuan lainnya dikelompokkan di menu "Lainnya".
    //   Mahasiswa  : Beranda, Pengaduan, Buat (FAB), Feed, Lainnya (Notifikasi, Profil)
    //   Petugas    : Beranda, Pengaduan, Feed, Notifikasi, Profil
    //   Super Admin: Beranda, Pengaduan, Feed, Notifikasi, Lainnya (Administrasi, Profil)
    $bottomNav = [];
    $moreGroups = [];
    if ($isStudent) {
        $bottomNav = array_values(array_filter([$dashboardItem, $complaintItem, $createItem, $feedItem]));
        $moreGroups = [['label' => 'Akun', 'items' => $accountNav]];
    } elseif ($isSuperAdmin) {
        $bottomNav = array_values(array_filter([$dashboardItem, $complaintItem, $feedItem, $notifItem]));
        $moreGroups = [
            ['label' => 'Administrasi', 'items' => $adminItems],
            ['label' => 'Akun', 'items' => array_values(array_filter([$profilItem]))],
        ];
    } elseif ($authUser) {
        $bottomNav = array_values(array_filter([$dashboardItem, $complaintItem, $feedItem, $notifItem, $profilItem]));
    }
    $moreGroups = array_values(array_filter($moreGroups, static fn (array $group): bool => $group['items'] !== []));
    $moreItems = collect($moreGroups)->flatMap(static fn (array $group): array => $group['items']);
    $moreActive = $moreItems->contains(static fn (array $item): bool => $item['active']);
    $moreCount = (int) $moreItems->sum(static fn (array $item): int => (int) ($item['count'] ?? 0));
    $hasBottomNav = count($bottomNav) > 0;
@endphp
<body class="min-h-dvh">
    <a href="#konten"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink focus:shadow-raised">
        Lewati ke konten utama
    </a>

    <div class="lg:flex lg:h-dvh lg:overflow-hidden">

        {{-- Sidebar desktop (>= 1024px) --}}
        <aside class="hidden lg:flex lg:w-64 lg:shrink-0 lg:flex-col lg:border-r lg:border-line lg:bg-surface" aria-label="Sidebar">
            <div class="flex h-[72px] shrink-0 items-center px-6">
                <x-brand variant="sidebar" />
            </div>

            <div class="flex-1 overflow-y-auto px-6 pb-6 pt-3">
                <nav aria-label="Navigasi utama" class="space-y-7">
                    @foreach ($navGroups as $group)
                        <div>
                            <p id="grup-nav-{{ $loop->index }}" class="pb-2 text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">{{ $group['label'] }}</p>
                            <ul class="-mx-3 space-y-1" aria-labelledby="grup-nav-{{ $loop->index }}">
                                @foreach ($group['items'] as $item)
                                    <li>
                                        <x-nav-item :href="$item['href']" :icon="$item['icon']" :active="$item['active']" :count="$item['count'] ?? 0">{{ $item['label'] }}</x-nav-item>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </nav>
            </div>

            <div class="shrink-0 border-t border-line px-6 py-4">
                @guest
                    <div class="mb-3 grid gap-2">
                        @if (Route::has('login'))
                            <x-button href="{{ route('login') }}" size="sm" icon="login">Masuk</x-button>
                        @endif
                        @if (Route::has('register'))
                            <x-button href="{{ route('register') }}" size="sm" variant="secondary">Daftar akun mahasiswa</x-button>
                        @endif
                    </div>
                @endguest
                <p class="text-xs leading-relaxed text-muted">Suara Mahasiswa, Perubahan Nyata.</p>
            </div>
        </aside>

        {{-- Area kerja --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 shrink-0 border-b border-line bg-surface/95 backdrop-blur-sm lg:bg-surface">
                <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:h-[72px] lg:px-8">

                    {{-- Branding (mobile & tablet) --}}
                    <x-brand variant="header" class="lg:hidden" />

                    {{-- Konteks halaman (desktop) --}}
                    <div class="hidden min-w-0 lg:block">
                        <p class="text-xs font-semibold text-brand">{{ $portalLabel }}</p>
                        <p class="truncate text-lg font-bold tracking-tight text-ink">{{ $pageTitle !== '' ? $pageTitle : 'Telkomplain' }}</p>
                    </div>

                    @auth
                        <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                            <span class="hidden rounded-lg bg-brand-subtle px-2.5 py-1 text-xs font-semibold text-brand-deep min-[360px]:inline lg:hidden">{{ $roleLabel }}</span>

                            @if (Route::has('notifikasi.index'))
                                <a href="{{ route('notifikasi.index') }}"
                                   class="relative flex h-11 w-11 items-center justify-center rounded-xl text-slate-500 transition-colors duration-150 hover:bg-canvas hover:text-ink lg:h-10 lg:w-10"
                                   aria-label="Notifikasi{{ $unreadCount > 0 ? ' (' . $unreadCount . ' belum dibaca)' : '' }}">
                                    <x-icon name="bell" class="h-5 w-5" />
                                    @if ($unreadCount > 0)
                                        <span class="absolute right-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand px-1 text-[10px] font-bold text-white ring-2 ring-surface" aria-hidden="true">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                                    @endif
                                </a>
                            @endif

                            <a href="{{ route('profil.show') }}"
                               class="hidden items-center gap-3 rounded-xl py-1 pl-1 pr-3 transition-colors duration-150 hover:bg-canvas lg:flex">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-hero text-xs font-bold text-white" aria-hidden="true">
                                    {{ $initials !== '' ? $initials : 'U' }}
                                </span>
                                <span class="min-w-0 leading-tight">
                                    <span class="block max-w-44 truncate text-sm font-semibold text-ink">{{ $authUser->nama }}</span>
                                    <span class="block text-xs text-muted">{{ $roleLabel }}</span>
                                </span>
                            </a>

                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" onclick="return confirm('Yakin ingin keluar?')"
                                        aria-label="Keluar dari akun"
                                        class="inline-flex h-11 min-w-11 items-center justify-center gap-2 rounded-xl text-slate-500 transition-colors duration-150 hover:bg-canvas hover:text-brand lg:h-10 lg:border lg:border-line lg:px-3.5 lg:text-ink lg:shadow-card">
                                    <x-icon name="logout" class="h-5 w-5 lg:h-4 lg:w-4" />
                                    <span class="hidden text-sm font-semibold lg:inline">Keluar</span>
                                </button>
                            </form>
                        </div>
                    @endauth

                    @guest
                        <div class="flex shrink-0 items-center gap-2">
                            @if (Route::has('login'))
                                <x-button href="{{ route('login') }}" size="sm" variant="secondary" icon="login">Masuk</x-button>
                            @endif
                            @if (Route::has('register'))
                                <x-button href="{{ route('register') }}" size="sm" class="hidden min-[400px]:inline-flex lg:hidden">Daftar</x-button>
                            @endif
                        </div>
                    @endguest
                </div>
            </header>

            <main id="konten" tabindex="-1"
                  @class([
                      'flex-1 focus:outline-none lg:overflow-y-auto lg:pb-10',
                      'pb-[calc(6.5rem+env(safe-area-inset-bottom))]' => $hasBottomNav,
                      'pb-8' => ! $hasBottomNav,
                  ])>
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Bottom navigation (mobile & tablet, < 1024px) --}}
    @if ($hasBottomNav)
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_16px_-8px_rgb(15_23_42/0.12)] backdrop-blur-sm lg:hidden"
             aria-label="Navigasi utama">
            <ul class="relative mx-auto flex max-w-xl">
                @foreach ($bottomNav as $item)
                    <li class="flex min-w-0 flex-1">
                        <x-nav-item :layout="! empty($item['fab']) ? 'fab' : 'bottom'" :href="$item['href']" :icon="$item['icon']" :active="$item['active']" :count="$item['count'] ?? 0"
                                    :aria-label="! empty($item['fab']) ? $item['label'] : null">
                            {{ $item['short'] }}
                        </x-nav-item>
                    </li>
                @endforeach

                @if (count($moreGroups) > 0)
                    <li class="flex min-w-0 flex-1">
                        <button type="button" id="tombol-lainnya" data-menu-toggle aria-expanded="false" aria-controls="menu-lainnya"
                                aria-label="Lainnya{{ $moreCount > 0 ? ' (' . $moreCount . ' notifikasi belum dibaca)' : '' }}"
                                @class([
                                    'relative flex min-h-16 flex-1 flex-col items-center justify-center gap-1 px-1 pb-1.5 pt-2 text-[11px] leading-tight',
                                    'transition-colors duration-150 active:bg-canvas aria-expanded:text-ink',
                                    'font-semibold text-brand' => $moreActive,
                                    'font-medium text-muted hover:text-ink' => ! $moreActive,
                                ])>
                            <span @class([
                                'absolute inset-x-5 top-0 h-[3px] rounded-b-full transition-colors duration-150',
                                'bg-brand' => $moreActive,
                                'bg-transparent' => ! $moreActive,
                            ]) aria-hidden="true"></span>
                            <span @class(['relative flex h-8 w-12 items-center justify-center rounded-full transition-colors duration-150', 'bg-brand-subtle' => $moreActive])>
                                <x-icon name="dots" class="h-5 w-5" />
                                @if ($moreCount > 0)
                                    <span class="absolute -top-0.5 right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand px-1 text-[10px] font-bold text-white ring-2 ring-surface" aria-hidden="true">{{ $moreCount > 99 ? '99+' : $moreCount }}</span>
                                @endif
                            </span>
                            <span class="max-w-full truncate" aria-hidden="true">Lainnya</span>
                        </button>
                    </li>
                @endif
            </ul>

            @if (count($moreGroups) > 0)
                <div id="menu-lainnya" hidden
                     class="absolute bottom-full right-2 mb-2 max-h-[min(70dvh,32rem)] w-[min(18rem,calc(100vw-1rem))] overflow-y-auto rounded-2xl border border-line bg-surface p-2 shadow-floating sm:right-[max(0.5rem,calc((100vw-36rem)/2))]">
                    @foreach ($moreGroups as $group)
                        <div @class(['border-t border-line pt-2 mt-2' => ! $loop->first])>
                            <p id="grup-lainnya-{{ $loop->index }}" class="px-3 pb-1 pt-1 text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">{{ $group['label'] }}</p>
                            <ul aria-labelledby="grup-lainnya-{{ $loop->index }}" class="space-y-0.5 px-1">
                                @foreach ($group['items'] as $item)
                                    <li>
                                        <x-nav-item :href="$item['href']" :icon="$item['icon']" :active="$item['active']" :count="$item['count'] ?? 0">{{ $item['label'] }}</x-nav-item>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </nav>
    @endif

    <script>
        // Penghitung karakter untuk komponen x-form.textarea (atribut data-counter-for).
        document.querySelectorAll('[data-counter-for]').forEach(function (counter) {
            var field = document.getElementById(counter.dataset.counterFor);
            if (!field) return;
            var max = field.getAttribute('maxlength');
            var update = function () { counter.textContent = field.value.length + '/' + max; };
            field.addEventListener('input', update);
            update();
        });
    </script>
    @stack('scripts')
</body>
</html>
