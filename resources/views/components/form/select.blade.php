{{--
    Select berlabel dengan pesan error. Opsi diberikan lewat slot.

    <x-form.select name="service_id" label="Jenis layanan" required>
        <option value="1">...</option>
    </x-form.select>
--}}
@props([
    'name',
    'label',
    'id'       => null,
    'hint'     => null,
    'required' => false,
])

@php
    $baseId = str_replace(['.', '[', ']', '*'], '-', $name);
    $inputId = $id ?? $baseId;
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $baseId . '-hint ' : '') . ($hasError ? $baseId . '-error' : ''));
@endphp

<div>
    <label for="{{ $inputId }}" class="block text-sm font-semibold text-ink">
        {{ $label }}@if ($required)<span class="text-danger-strong" aria-hidden="true"> *</span>@endif
    </label>
    <div class="relative mt-1.5">
        <select id="{{ $inputId }}" name="{{ $name }}"
                @if ($required) required @endif
                @if ($hasError) aria-invalid="true" @endif
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes->class([
                    'block h-11 w-full appearance-none rounded-lg border bg-surface pl-3.5 pr-10 text-sm text-ink',
                    'transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20',
                    'border-line' => ! $hasError,
                    'border-danger' => $hasError,
                ]) }}>
            {{ $slot }}
        </select>
        <x-icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
    </div>
    @if ($hint)
        <p id="{{ $baseId }}-hint" class="mt-1.5 text-xs break-words text-muted">{{ $hint }}</p>
    @endif
    <x-form.error :name="$name" />
</div>
