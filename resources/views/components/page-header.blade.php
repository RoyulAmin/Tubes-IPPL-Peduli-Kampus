{{--
    Judul halaman dengan deskripsi dan slot aksi opsional.

    <x-page-header title="Pengaduan Saya" description="Pantau tindak lanjut laporan Anda.">
        <x-slot:actions>
            <x-button href="{{ route('pengaduan.create') }}" icon="plus">Buat Pengaduan</x-button>
        </x-slot:actions>
    </x-page-header>
--}}
@props([
    'title',
    'description' => null,
])

<div {{ $attributes->class(['flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        <h1 class="text-2xl font-bold tracking-tight break-words text-ink">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 max-w-2xl text-sm text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
