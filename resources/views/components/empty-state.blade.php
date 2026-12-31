{{--
    Tampilan kosong untuk daftar tanpa data. Slot opsional untuk tombol aksi.

    <x-empty-state title="Belum ada pengaduan" description="Pengaduan yang Anda buat akan muncul di sini." icon="inbox" />
--}}
@props([
    'title',
    'description' => null,
    'icon'        => 'inbox',
])

<div {{ $attributes->class(['flex flex-col items-center rounded-xl border border-dashed border-line bg-surface px-6 py-10 text-center']) }}>
    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-canvas text-muted">
        <x-icon :name="$icon" />
    </span>
    <p class="mt-3 text-sm font-semibold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $description }}</p>
    @endif
    @if (trim((string) $slot) !== '')
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
