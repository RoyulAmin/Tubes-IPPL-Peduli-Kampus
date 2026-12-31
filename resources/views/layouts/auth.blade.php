<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    @php
        // Isi section sudah di-escape oleh Blade saat @section('title', '...') didefinisikan.
        $pageTitle = trim(View::yieldContent('title'));
    @endphp
    <title>{!! $pageTitle !== '' ? $pageTitle . ' - Telkomplain' : 'Telkomplain' !!}</title>
    @include('partials.theme')
</head>
<body class="min-h-dvh bg-surface">
    <main id="konten">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
