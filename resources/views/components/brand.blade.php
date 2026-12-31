{{--
    Identitas merek Telkomplain (logomark merah-hitam + nama aplikasi).

    Satu-satunya titik render branding aplikasi; jangan menulis ulang markup logo di view lain.
    Aset logomark: public/brand/telkomplain-mark.svg (vektor, latar transparan).

    Props:
      - variant  : 'sidebar' (sidebar desktop), 'header' (header mobile/tablet),
                   'auth' (halaman masuk/daftar di atas latar merek merah).
      - href     : opsional; bila diisi, branding dirender sebagai tautan.
      - subtitle : teks baris kedua; null memakai bawaan varian, '' menyembunyikannya.
--}}
@props([
    'variant' => 'sidebar',
    'href' => null,
    'subtitle' => null,
])

@php
    $presets = [
        'sidebar' => [
            'wrapper'  => 'flex min-w-0 items-center gap-3',
            'tile'     => null,
            'mark'     => 'h-9 w-auto shrink-0',
            'text'     => 'min-w-0 leading-tight',
            'name'     => 'block text-[17px] font-bold tracking-tight text-ink',
            'sub'      => 'block truncate text-xs font-medium text-muted',
            'subtitle' => 'Telkom University Surabaya',
        ],
        'header' => [
            'wrapper'  => 'flex min-w-0 items-center gap-2.5',
            'tile'     => null,
            'mark'     => 'h-8 w-auto shrink-0',
            'text'     => 'min-w-0',
            'name'     => 'block truncate text-base font-bold tracking-tight text-ink',
            'sub'      => null,
            'subtitle' => '',
        ],
        // Latar halaman auth berwarna merah, sehingga logomark ditempatkan di atas
        // ubin putih solid agar warna asli merah-hitam tetap kontras dan terbaca.
        'auth' => [
            'wrapper'  => 'flex w-fit items-center gap-3 rounded-2xl lg:gap-4',
            'tile'     => 'flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white shadow-raised lg:h-14 lg:w-14',
            'mark'     => 'h-7 w-auto lg:h-9',
            'text'     => 'leading-tight',
            'name'     => 'block text-xl font-bold tracking-tight lg:text-2xl',
            'sub'      => 'block text-[11px] font-semibold tracking-[0.14em] text-white/90 lg:text-xs',
            'subtitle' => 'TELKOM UNIVERSITY SURABAYA',
        ],
    ];

    $preset = $presets[$variant] ?? $presets['sidebar'];
    $subtitleText = $subtitle ?? $preset['subtitle'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class($preset['wrapper']) }}>
    @if ($preset['tile'])
        <span class="{{ $preset['tile'] }}">
            <img src="{{ asset('brand/telkomplain-mark.svg') }}" alt="" width="331" height="298" class="{{ $preset['mark'] }}" decoding="async">
        </span>
    @else
        <img src="{{ asset('brand/telkomplain-mark.svg') }}" alt="" width="331" height="298" class="{{ $preset['mark'] }}" decoding="async">
    @endif
    <span class="{{ $preset['text'] }}">
        <span class="{{ $preset['name'] }}">Telkomplain</span>
        @if ($subtitleText !== '' && $preset['sub'])
            <span class="{{ $preset['sub'] }}">{{ $subtitleText }}</span>
        @endif
    </span>
</{{ $tag }}>
