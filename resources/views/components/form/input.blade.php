{{--
    Input teks berlabel dengan nilai old() dan pesan error validasi.

    <x-form.input name="judul" label="Judul pengaduan" required maxlength="150" />
    <x-form.input name="email" type="email" label="Email kampus" hint="Gunakan email resmi kampus." />

    Atribut tambahan (placeholder, maxlength, autocomplete, dll.) diteruskan ke <input>.
--}}
@props([
    'name',
    'label',
    'type'     => 'text',
    'id'       => null,
    'value'    => null,
    'hint'     => null,
    'required' => false,
    'size'     => 'md',
    'filled'   => false,
])

@php
    $inputId = $id ?? str_replace(['.', '[', ']', '*'], '-', $name);
    $baseId = str_replace(['.', '[', ']', '*'], '-', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $baseId . '-hint ' : '') . ($hasError ? $baseId . '-error' : ''));
@endphp

<div>
    <label for="{{ $inputId }}" class="block text-sm font-semibold text-ink">
        {{ $label }}@if ($required)<span class="text-danger-strong" aria-hidden="true"> *</span>@endif
    </label>
    <input type="{{ $type }}" id="{{ $inputId }}" name="{{ $name }}"
           @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
           @if ($required) required @endif
           @if ($hasError) aria-invalid="true" @endif
           @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
           {{ $attributes->class([
               'mt-1.5 block w-full rounded-lg border px-3 text-sm text-ink placeholder:text-slate-400',
               $size === 'lg' ? 'h-12' : 'h-11',
               $filled ? 'bg-slate-50 focus:bg-white' : 'bg-surface',
               'transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20',
               'border-line' => ! $hasError,
               'border-danger' => $hasError,
           ]) }}>
    @if ($hint)
        <p id="{{ $baseId }}-hint" class="mt-1.5 text-xs break-words text-muted">{{ $hint }}</p>
    @endif
    <x-form.error :name="$name" />
</div>
