{{--
    Textarea berlabel dengan old(), pesan error, dan penghitung karakter opsional.

    <x-form.textarea name="deskripsi" label="Deskripsi" required rows="6" :maxlength="2000" counter />
--}}
@props([
    'name',
    'label',
    'id'        => null,
    'value'     => null,
    'hint'      => null,
    'required'  => false,
    'maxlength' => null,
    'counter'   => false,
])

@php
    $baseId = str_replace(['.', '[', ']', '*'], '-', $name);
    $inputId = $id ?? $baseId;
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $baseId . '-hint ' : '') . ($hasError ? $baseId . '-error' : ''));
    $current = (string) old($name, $value);
@endphp

<div>
    <div class="flex items-baseline justify-between gap-3">
        <label for="{{ $inputId }}" class="block text-sm font-semibold text-ink">
            {{ $label }}@if ($required)<span class="text-danger-strong" aria-hidden="true"> *</span>@endif
        </label>
        @if ($counter && $maxlength)
            <span class="text-xs tabular-nums text-muted" data-counter-for="{{ $inputId }}" aria-hidden="true">{{ mb_strlen($current) }}/{{ $maxlength }}</span>
        @endif
    </div>
    <textarea id="{{ $inputId }}" name="{{ $name }}"
              @if ($required) required @endif
              @if ($maxlength) maxlength="{{ $maxlength }}" @endif
              @if ($hasError) aria-invalid="true" @endif
              @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
              {{ $attributes->class([
                  'mt-1.5 block w-full resize-y rounded-lg border bg-surface px-3.5 py-2.5 text-sm leading-relaxed text-ink placeholder:text-slate-400',
                  'transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20',
                  'border-line' => ! $hasError,
                  'border-danger' => $hasError,
              ]) }}>{{ $current }}</textarea>
    @if ($hint)
        <p id="{{ $baseId }}-hint" class="mt-1.5 text-xs break-words text-muted">{{ $hint }}</p>
    @endif
    <x-form.error :name="$name" />
</div>
