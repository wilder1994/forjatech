<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c1915; }
        .head { width: 100%; margin: 0 0 12px; }
        .head td { border: 0; padding: 0; background: transparent; vertical-align: middle; }
        .logo { width: 72px; height: 72px; }
        h1 { font-size: 16px; margin: 0; letter-spacing: 1px; }
        p { margin: 2px 0 0; color: #5c564c; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1c1915; color: #f3efe6; text-align: left; padding: 6px; font-size: 10px; }
        td { border-bottom: 1px solid #ddd6c8; padding: 5px 6px; }
        tr:nth-child(even) td { background: #faf7f1; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            @if (! empty($logo))
                <td style="width: 84px;"><img class="logo" src="{{ $logo }}" alt=""></td>
            @endif
            <td>
                <h1>{{ $shop }} · REPORTE INDUMIL</h1>
                <p>Generado {{ $generated }} · {{ $orders->count() }} registros</p>
            </td>
        </tr>
    </table>
    <table>
        <thead>
            <tr>
                <th>Orden</th>
                <th>Mes</th>
                <th>Clase de arma</th>
                <th>Marca</th>
                <th>Calibre</th>
                <th>Número de serie</th>
                <th>Procedimiento</th>
                <th>Cliente</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td>{{ $order->code() }}</td>
                    <td>{{ $order->ordered_at?->locale('es')->monthName }}</td>
                    <td>{{ $order->weapon?->weaponClass?->name }}</td>
                    <td>{{ $order->weapon?->brand?->name }}</td>
                    <td>{{ $order->weapon?->caliber?->name }}</td>
                    <td>{{ $order->weapon?->serial_number }}</td>
                    <td>{{ $order->procedures_label }}</td>
                    <td>{{ $order->client?->name }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
