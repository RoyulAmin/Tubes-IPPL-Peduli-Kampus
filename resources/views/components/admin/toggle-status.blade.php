{{--
    Formulir PATCH untuk mengaktifkan/menonaktifkan data (field is_active = 1 atau 0),
    dengan konfirmasi sebelum dikirim dan pencegahan pengiriman ganda.

    <x-admin.toggle-status :action="route('admin.categories.toggle-status', $category)" :active="$category->is_active"
                           :label="$category->nama" deactivate-note="Kategori tidak lagi tersedia untuk pengaduan baru." />
--}}
@props([
    'action',
    'active'         => false,
    'label',
    'deactivateNote' => null,
    'activateNote'   => null,
])

@php
    $message = $active
        ? 'Nonaktifkan "' . $label . '"?' . ($deactivateNote ? ' ' . $deactivateNote : '')
        : 'Aktifkan kembali "' . $label . '"?' . ($activateNote ? ' ' . $activateNote : '');
@endphp

<form action="{{ $action }}" method="POST" data-confirm="{{ $message }}" data-submit-once {{ $attributes->class(['inline']) }}>
    @csrf
    @method('PATCH')
    <input type="hidden" name="is_active" value="{{ $active ? 0 : 1 }}">
    <button type="submit"
            aria-label="{{ ($active ? 'Nonaktifkan ' : 'Aktifkan ') . $label }}"
            @class([
                'inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold transition-colors duration-150',
                'disabled:cursor-not-allowed disabled:opacity-60',
                'text-danger-strong hover:bg-danger-subtle' => $active,
                'text-success-strong hover:bg-success-subtle' => ! $active,
            ])>
        <x-icon :name="$active ? 'ban' : 'check-circle'" class="h-4 w-4" />
        {{ $active ? 'Nonaktifkan' : 'Aktifkan' }}
    </button>
</form>
