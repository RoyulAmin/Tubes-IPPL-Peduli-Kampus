{{--
    Durasi dalam menit (nilai dari backend) ditampilkan sebagai teks yang mudah dibaca.
    Nilai null menampilkan teks kosong yang ditentukan lewat prop "empty".

    <x-duration :minutes="$ringkasan['rata_rata_respons_menit']" empty="Belum ada data" />
--}}
@props([
    'minutes',
    'empty' => 'Belum ada data',
])

@php
    $text = $empty;
    if ($minutes !== null && is_numeric($minutes)) {
        $total = (int) round((float) $minutes);
        if ($total < 1) {
            $text = 'Kurang dari 1 menit';
        } elseif ($total < 60) {
            $text = $total . ' menit';
        } elseif ($total < 1440) {
            $hours = intdiv($total, 60);
            $rest = $total % 60;
            $text = $hours . ' jam' . ($rest > 0 ? ' ' . $rest . ' menit' : '');
        } else {
            $days = intdiv($total, 1440);
            $hours = intdiv($total % 1440, 60);
            $text = $days . ' hari' . ($hours > 0 ? ' ' . $hours . ' jam' : '');
        }
    }
@endphp

<span {{ $attributes }}>{{ $text }}</span>
