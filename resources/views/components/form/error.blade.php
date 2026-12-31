{{--
    Pesan error validasi untuk satu field. ID-nya dipakai oleh aria-describedby.

    <x-form.error name="judul" />
--}}
@props(['name'])

@php
    $errorId = str_replace(['.', '[', ']', '*'], '-', $name) . '-error';
@endphp

@error($name)
    <p id="{{ $errorId }}" {{ $attributes->class(['mt-1.5 flex items-start gap-1.5 text-sm text-danger-strong']) }}>
        <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
        <span>{{ $message }}</span>
    </p>
@enderror
