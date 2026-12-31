{{--
    Navigasi halaman untuk LengthAwarePaginator. Parameter query (pencarian/filter)
    dipertahankan selama paginator dibuat dengan ->withQueryString().

    <x-pagination :paginator="$pengaduan" label="pengaduan" />
--}}
@props([
    'paginator',
    'label' => 'data',
])

@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $window = collect(range(max(1, $current - 1), min($last, $current + 1)))
        ->merge([1, $last])->unique()->sort()->values();
    $linkBase = 'inline-flex h-10 min-w-10 items-center justify-center rounded-lg px-3 text-sm font-semibold transition-colors duration-150';
@endphp

<nav aria-label="Navigasi halaman {{ $label }}"
     {{ $attributes->class(['flex flex-col items-center gap-3 sm:flex-row sm:justify-between']) }}>
    <p class="text-sm text-muted">
        @if ($paginator->total() > 0)
            Menampilkan <span class="font-semibold text-ink tabular-nums">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari <span class="font-semibold text-ink tabular-nums">{{ $paginator->total() }}</span> {{ $label }}
        @else
            Tidak ada {{ $label }}
        @endif
    </p>

    @if ($paginator->hasPages())
        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $linkBase }} cursor-not-allowed text-slate-400" aria-disabled="true">
                        <x-icon name="arrow-left" class="h-4 w-4" /><span class="sr-only">Sebelumnya</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $linkBase }} text-ink hover:bg-surface hover:shadow-card">
                        <x-icon name="arrow-left" class="h-4 w-4" /><span class="sr-only">Sebelumnya</span>
                    </a>
                @endif
            </li>
            @foreach ($window as $i => $page)
                @if ($i > 0 && $page - $window[$i - 1] > 1)
                    <li><span class="px-1 text-sm text-muted" aria-hidden="true">...</span></li>
                @endif
                <li>
                    @if ($page === $current)
                        <span class="{{ $linkBase }} bg-brand text-white" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $paginator->url($page) }}" class="{{ $linkBase }} text-ink hover:bg-surface hover:shadow-card"
                           aria-label="Halaman {{ $page }}">{{ $page }}</a>
                    @endif
                </li>
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $linkBase }} text-ink hover:bg-surface hover:shadow-card">
                        <x-icon name="arrow-right" class="h-4 w-4" /><span class="sr-only">Berikutnya</span>
                    </a>
                @else
                    <span class="{{ $linkBase }} cursor-not-allowed text-slate-400" aria-disabled="true">
                        <x-icon name="arrow-right" class="h-4 w-4" /><span class="sr-only">Berikutnya</span>
                    </span>
                @endif
            </li>
        </ul>
    @endif
</nav>
