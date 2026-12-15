<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Armería no encontrada</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center font-sans">
    <div class="card max-w-md p-6">
        <h1 class="font-display text-3xl">No hay licencia en este dominio</h1>
        <p class="mt-2 text-sm text-mute">{{ $host }} no corresponde a una armería activa.</p>
    </div>
</body>
</html>
