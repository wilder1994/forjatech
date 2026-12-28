<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.session-watch-central')
    <title>Forjatech · Licencias</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Oswald:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
    <div class="mx-auto max-w-6xl px-6 py-8">
        <div class="mb-6 flex items-end justify-between">
            <div>
                <div class="font-display text-3xl tracking-wide">FORJATECH</div>
            </div>
            @auth('platform')
                <form method="post" action="{{ url('/salir') }}">@csrf<button class="btn-ghost">Salir</button></form>
            @endauth
        </div>
        @if (session('ok')) <div class="flash">{{ session('ok') }}</div> @endif
        @yield('content')
    </div>
</body>
</html>
