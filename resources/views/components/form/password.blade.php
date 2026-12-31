{{--
    Input password berlabel dengan tombol tampil/sembunyikan dan pesan error validasi.
    Nilai TIDAK PERNAH diisi ulang dari old() maupun data tersimpan.

    <x-form.password name="password" label="Password" autocomplete="new-password" required />

    Tombol toggle disembunyikan sampai resources/js/app.js aktif (data-password-toggle).
--}}
@props([
    'name',
    'label',
    'id'       => null,
    'hint'     => null,
    'required' => false,
    'size'     => 'md',
    'filled'   => false,
])

@php
    $baseId = str_replace(['.', '[', ']', '*'], '-', $name);
    $inputId = $id ?? $baseId;
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $baseId . '-hint ' : '') . ($hasError ? $baseId . '-error' : ''));
    $toggleLabel = mb_strtolower($label);
@endphp

<div>
    <label for="{{ $inputId }}" class="block text-sm font-semibold text-ink">
        {{ $label }}@if ($required)<span class="text-danger-strong" aria-hidden="true"> *</span>@endif
    </label>
    <div class="relative mt-1.5">
        <input type="password" id="{{ $inputId }}" name="{{ $name }}"
               @if ($required) required @endif
               @if ($hasError) aria-invalid="true" @endif
               @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
               {{ $attributes->class([
                   'block w-full rounded-lg border pl-3 pr-12 text-sm text-ink placeholder:text-slate-400',
                   $size === 'lg' ? 'h-12' : 'h-11',
                   $filled ? 'bg-slate-50 focus:bg-white' : 'bg-surface',
                   'transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20',
                   'border-line' => ! $hasError,
                   'border-danger' => $hasError,
               ]) }}>
        <button type="button" hidden data-password-toggle data-label="{{ $toggleLabel }}"
                aria-controls="{{ $inputId }}" aria-pressed="false" aria-label="Tampilkan {{ $toggleLabel }}"
                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-lg text-muted transition-colors duration-150 hover:text-ink">
            <x-icon name="eye" class="h-5 w-5" data-icon="show" />
            <x-icon name="eye-off" class="hidden h-5 w-5" data-icon="hide" />
        </button>
    </div>
    @if ($hint)
        <p id="{{ $baseId }}-hint" class="mt-1.5 text-xs break-words text-muted">{{ $hint }}</p>
    @endif
    <x-form.error :name="$name" />
</div>
