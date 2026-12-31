{{--
    Kerangka bagian formulir bernomor.

    <x-form-section step="1" title="Informasi pengaduan" description="...">...</x-form-section>
--}}
@props([
    'step'        => null,
    'title',
    'description' => null,
])

@php $headingId = 'bagian-' . \Illuminate\Support\Str::slug($title); @endphp

<section aria-labelledby="{{ $headingId }}"
         {{ $attributes->class(['rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6']) }}>
    <div class="flex items-start gap-3">
        @if ($step)
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-subtle text-sm font-bold text-brand" aria-hidden="true">{{ $step }}</span>
        @endif
        <div class="min-w-0">
            <h2 id="{{ $headingId }}" class="text-base font-bold tracking-tight text-ink">{{ $title }}</h2>
            @if ($description)
                <p class="mt-0.5 text-sm leading-relaxed text-muted">{{ $description }}</p>
            @endif
        </div>
    </div>
    <div class="mt-5 space-y-5">
        {{ $slot }}
    </div>
</section>
