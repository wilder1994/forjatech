@php
    $procedureTotal = max(1, array_sum(array_column($snapshot->procedures, 'total')));
    $brandMax = max(1, ...array_map(fn ($row) => $row['total'], $snapshot->brands ?: [['total' => 1]]));
    $payload = json_encode($charts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
@endphp
<div class="space-y-3" id="ft-dashboard" data-payload="{{ $payload }}">
    <div class="flex flex-col gap-2 lg:flex-row lg:items-end">
        <div class="grid flex-1 gap-2 sm:grid-cols-2 xl:grid-cols-5">
            @php
                $orderQuery = ['year' => $snapshot->year, 'exclude_anulado' => '1'];
            @endphp
            @if ($canOrders)
                <a class="stat stat-link" href="{{ url('/ordenes').'?'.http_build_query($orderQuery) }}"><div><div class="text-[11px] uppercase text-mute">Órdenes {{ $snapshot->year }}</div><div class="font-display text-2xl leading-none">{{ $snapshot->ordersTotal }}</div></div></a>
                <a class="stat stat-link border-emerald-900/50" href="{{ url('/ordenes').'?'.http_build_query($orderQuery + ['status' => 'entregado']) }}"><div><div class="text-[11px] uppercase text-mute">Entregadas</div><div class="font-display text-2xl leading-none text-emerald-300">{{ $snapshot->delivered }}</div></div></a>
                <a class="stat stat-link border-amber-900/40" href="{{ url('/ordenes').'?'.http_build_query($orderQuery + ['status' => 'en_proceso']) }}"><div><div class="text-[11px] uppercase text-mute">En proceso</div><div class="font-display text-2xl leading-none text-amber-300">{{ $snapshot->inProgress }}</div></div></a>
                <a class="stat stat-link border-red-900/40" href="{{ url('/ordenes').'?'.http_build_query($orderQuery + ['status' => 'pendiente']) }}"><div><div class="text-[11px] uppercase text-mute">Pendientes</div><div class="font-display text-2xl leading-none text-red-300">{{ $snapshot->pending }}</div></div></a>
            @else
                <div class="stat"><div><div class="text-[11px] uppercase text-mute">Órdenes {{ $snapshot->year }}</div><div class="font-display text-2xl leading-none">{{ $snapshot->ordersTotal }}</div></div></div>
                <div class="stat border-emerald-900/50"><div><div class="text-[11px] uppercase text-mute">Entregadas</div><div class="font-display text-2xl leading-none text-emerald-300">{{ $snapshot->delivered }}</div></div></div>
                <div class="stat border-amber-900/40"><div><div class="text-[11px] uppercase text-mute">En proceso</div><div class="font-display text-2xl leading-none text-amber-300">{{ $snapshot->inProgress }}</div></div></div>
                <div class="stat border-red-900/40"><div><div class="text-[11px] uppercase text-mute">Pendientes</div><div class="font-display text-2xl leading-none text-red-300">{{ $snapshot->pending }}</div></div></div>
            @endif
            @if ($canClients)
                <a class="stat stat-link" href="{{ url('/clientes').'?'.http_build_query(['active' => '1']) }}"><div><div class="text-[11px] uppercase text-mute">Clientes</div><div class="font-display text-2xl leading-none">{{ $snapshot->clients }}</div></div></a>
            @else
                <div class="stat"><div><div class="text-[11px] uppercase text-mute">Clientes</div><div class="font-display text-2xl leading-none">{{ $snapshot->clients }}</div></div></div>
            @endif
        </div>
        <label class="mb-1 block w-28 shrink-0">
            <span class="sr-only">Año</span>
            <select class="field" wire:model.live="year">
                @for ($y = now()->year; $y >= now()->year - 4; $y--)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>
        </label>
    </div>

    <div class="grid gap-3 xl:grid-cols-2">
        <section class="card p-3">
            <h2 class="mb-2 font-display tracking-wide">Recibidas y entregadas</h2>
            <div id="db-flow" class="db-plot" role="img" aria-label="Órdenes recibidas y entregadas por mes"></div>
        </section>
        <section class="card p-3">
            <h2 class="mb-2 font-display tracking-wide">Facturación</h2>
            <div id="db-revenue" class="db-plot" role="img" aria-label="Facturación por mes"></div>
        </section>
    </div>

    <div class="grid gap-3 xl:grid-cols-2">
        <section class="card p-3">
            <h2 class="mb-2 font-display tracking-wide">Tipo de procedimiento</h2>
            <div class="db-split">
                <div id="db-procedures" class="db-plot db-plot--donut" role="img" aria-label="Distribución de procedimientos"></div>
                <ul class="db-scroll">
                    @forelse ($snapshot->procedures as $row)
                        <li class="flex items-center justify-between gap-3 border-b border-line/60 py-1.5 text-sm last:border-0">
                            <span class="flex min-w-0 items-start gap-2">
                                <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $row['color'] }}"></span>
                                <span>{{ $row['label'] }}</span>
                            </span>
                            <span class="shrink-0 tabular-nums text-mute">{{ $row['total'] }} · {{ round($row['total'] / $procedureTotal * 100) }}%</span>
                        </li>
                    @empty
                        <li class="text-sm text-mute">Sin servicios registrados.</li>
                    @endforelse
                </ul>
            </div>
        </section>
        <section class="card p-3">
            <h2 class="mb-2 font-display tracking-wide">Marcas más registradas</h2>
            <div class="db-scroll">
                @forelse ($snapshot->brands as $row)
                    <div class="border-b border-line/60 py-1.5 last:border-0">
                        <div class="mb-1.5 flex justify-between gap-3 text-sm">
                            <span class="truncate">{{ $row['label'] }}</span>
                            <span class="shrink-0 tabular-nums text-mute">{{ $row['total'] }}</span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-ink">
                            <div class="h-full rounded-full bg-gradient-to-r from-brass2 to-brass" style="width: {{ max(4, ($row['total'] / $brandMax) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-mute">Sin órdenes en el año.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="table-wrap">
        <div class="flex items-center justify-between px-3 py-2">
            <h2 class="font-display tracking-wide">Órdenes recientes</h2>
            @if ($canOrders)
                <a class="text-sm text-brass" href="{{ url('/ordenes') }}">Ver todas</a>
            @endif
        </div>
        <table class="grid-table">
            <thead><tr><th>Fecha</th><th>Orden</th><th>Cliente</th><th>Arma</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($snapshot->recent as $order)
                <tr>
                    <td>{{ $order->ordered_at->format('d/m/Y') }}</td>
                    <td>@if ($canOrders)<a class="text-brass" href="{{ url('/ordenes/'.$order->id.'/editar') }}">{{ $order->code() }}</a>@else {{ $order->code() }} @endif</td>
                    <td>{{ $order->client->name }}</td>
                    <td>{{ $order->weapon->brand->name }} {{ $order->weapon->caliber->name }}</td>
                    <td><span class="pill pill-{{ $order->status->tone() }}">{{ $order->status->label() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-mute">Aún no hay órdenes.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>
