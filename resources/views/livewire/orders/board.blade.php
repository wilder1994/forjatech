@php $months = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre']; @endphp
<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl tracking-wide">Órdenes de servicio</h1>
        </div>
        @if ($canManage)
            <a class="btn-gold" href="{{ url('/ordenes/nueva') }}">Nueva orden</a>
        @endif
    </div>
    <div class="mb-3 flex flex-wrap gap-2">
        <div class="relative min-w-[280px] flex-1">
            <input class="field" wire:model.live.debounce.250ms="q" placeholder="Buscar por orden, documento, nombre, serie o permiso">
            @if ($suggestions->isNotEmpty())
                <div class="suggest">
                    @foreach ($suggestions as $hit)
                        <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-white/5" wire:click="pick('{{ $hit->code() }}')">
                            {{ $hit->code() }} · {{ $hit->client->name }} · {{ $hit->weapon->serial_number }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
        <button type="button" class="btn-ghost" wire:click="$toggle('filtersOpen')">Filtros @if ($activeFilters) ({{ $activeFilters }}) @endif</button>
    </div>
    <div class="table-wrap">
        <table class="grid-table">
            <thead>
                <tr>
                    <th>Fecha</th><th>Orden</th><th>Cliente</th><th>Documento</th><th>Arma</th><th>Serie</th><th>Procedimiento</th><th>Valor</th><th>Estado</th>@if ($canManage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>{{ $order->ordered_at->format('d/m/Y') }}</td>
                    <td><a class="text-brass" href="{{ url('/ordenes/'.$order->id.'/editar') }}">{{ $order->code() }}</a></td>
                    <td>{{ $order->client->name }}</td>
                    <td>{{ $order->client->document_number }}</td>
                    <td>{{ $order->weapon->weaponClass->name }} {{ $order->weapon->brand->name }}</td>
                    <td>{{ $order->weapon->serial_number }}</td>
                    <td class="max-w-[220px] truncate">{{ $order->procedures_label }}</td>
                    <td>{{ \App\Support\Money::format($order->subtotal) }}</td>
                    <td><span class="pill pill-{{ $order->status->tone() }}">{{ $order->status->label() }}</span></td>
                    @if ($canManage)
                        <td><button class="text-xs text-red-300" wire:click="destroy({{ $order->id }})" wire:confirm="¿Eliminar la orden {{ $order->code() }}?">Eliminar</button></td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="10" class="py-8 text-center text-mute">No hay órdenes con ese criterio.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>

    @if ($filtersOpen)
        <div class="modal-back">
            <div class="modal">
                <div class="mb-4 flex items-center justify-between"><h2 class="font-display text-2xl">Filtros</h2><button class="btn-ghost" wire:click="$set('filtersOpen', false)">Cerrar</button></div>
                <div class="grid gap-3 md:grid-cols-2">
                    <label><span class="label">Estado</span><select class="field" wire:model="status"><option value="">Todos</option>@foreach ($statuses as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach</select></label>
                    <label><span class="label">Mes</span><select class="field" wire:model="month"><option value="">Todos</option>@foreach ($months as $n => $name)<option value="{{ $n }}">{{ $name }}</option>@endforeach</select></label>
                    <label><span class="label">Desde</span><input type="date" class="field" wire:model="from"></label>
                    <label><span class="label">Hasta</span><input type="date" class="field" wire:model="to"></label>
                    <label><span class="label">Clase</span><select class="field" wire:model="weapon_class_id"><option value="">Todas</option>@foreach ($classes as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                    <label><span class="label">Marca</span><select class="field" wire:model="brand_id"><option value="">Todas</option>@foreach ($brands as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                    <label><span class="label">Calibre</span><select class="field" wire:model="caliber_id"><option value="">Todos</option>@foreach ($calibers as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                    <label><span class="label">Procedimiento</span><select class="field" wire:model="procedure_id"><option value="">Todos</option>@foreach ($procedures as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                    <label><span class="label">Medio de pago</span><select class="field" wire:model="payment_method"><option value="">Todos</option>@foreach ($methods as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach</select></label>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button class="btn-ghost" wire:click="clearFilters">Limpiar</button>
                    <button class="btn-gold" wire:click="applyFilters">Aplicar</button>
                </div>
            </div>
        </div>
    @endif
</div>
