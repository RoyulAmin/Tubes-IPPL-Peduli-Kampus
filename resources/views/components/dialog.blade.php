{{--
    Dialog modal berbasis elemen <dialog> native (fokus terkunci di dalam dialog,
    tombol Escape menutup, fokus kembali ke pemicu). Perilaku buka/tutup ada di resources/js/app.js.

    <x-button data-dialog-open="dialog-tambah">Tambah</x-button>
    <x-dialog id="dialog-tambah" title="Tambah kategori" :autoopen="$gagal" reset>
        <form ...>...</form>
    </x-dialog>

    autoopen: dibuka otomatis saat halaman dimuat (mis. setelah validasi server gagal).
    reset:    isian dikosongkan (ke data-default) dan pesan galat dibersihkan saat dibuka lewat tombol.
--}}
@props([
    'id',
    'title',
    'description' => null,
    'autoopen'    => false,
    'reset'       => false,
    'size'        => 'md',
])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul" @if ($description) aria-describedby="{{ $id }}-deskripsi" @endif
        @if ($autoopen) data-dialog-autoopen @endif
        @if ($reset) data-dialog-reset @endif
        {{ $attributes->class([
            'm-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] overflow-y-auto overscroll-contain rounded-2xl border border-line bg-surface p-0 text-ink shadow-floating',
            'backdrop:bg-slate-900/50 backdrop:backdrop-blur-[2px]',
            $size === 'lg' ? 'max-w-2xl' : 'max-w-lg',
        ]) }}>
    <div class="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-line bg-surface px-5 py-4 sm:px-6">
        <div class="min-w-0">
            <h2 id="{{ $id }}-judul" data-dialog-title class="text-base font-bold tracking-tight text-ink">{{ $title }}</h2>
            @if ($description)
                <p id="{{ $id }}-deskripsi" class="mt-0.5 text-sm text-muted">{{ $description }}</p>
            @endif
        </div>
        <button type="button" data-dialog-close aria-label="Tutup dialog"
                class="-mr-2 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-muted transition-colors duration-150 hover:bg-canvas hover:text-ink">
            <x-icon name="x-mark" class="h-5 w-5" />
        </button>
    </div>
    <div class="px-5 py-5 sm:px-6">
        {{ $slot }}
    </div>
</dialog>
