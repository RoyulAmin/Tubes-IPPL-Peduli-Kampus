{{--
    Aset tampilan bersama Telkomplain.

    Design tokens, gaya dasar, dan utility kustom berada di resources/css/app.css
    dan dikompilasi oleh Vite + @tailwindcss/vite (npm run build / npm run dev).
    Font Plus Jakarta Sans dimuat dari Google Fonts.
--}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
