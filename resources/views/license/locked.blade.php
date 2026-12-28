<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.session-watch')
    <title>Licencia</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center font-sans">
    <div class="card max-w-md p-6 text-center">
        <h1 class="font-display text-3xl">Licencia cerrada</h1>
        <p class="mt-2 text-sm text-mute">{{ $tenant->name }} no tiene la licencia vigente. La licencia se administra desde WCodex.</p>
        <form method="post" action="{{ url('/salir') }}" class="mt-4">@csrf<button class="btn-gold">Salir</button></form>
    </div>
</body>
</html>
