@php $months = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre']; @endphp
<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl tracking-wide">Reporte INDUMIL</h1>
        </div>
        <button class="btn-gold" wire:click="download">Descargar PDF</button>
    </div>
    <div class="mb-3 flex flex-wrap gap-2">
        <input class="field min-w-[240px] flex-1" wire:model.live.debounce.250ms="q" placeholder="Serie, cliente, procedimiento u orden">
        <button class="btn-ghost" wire:click="$toggle('filtersOpen')">Filtros</button>
    </div>
    <div class="table-wrap">
        <table class="grid-table">
            <thead>
                <tr>
                    <th></th><th>Orden</th><th>Mes</th><th>Clase</th><th>Marca</th><th>Calibre</th><th>Serie</th><th>Procedimiento</th><th>Cliente</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><input type="checkbox" value="{{ $order->id }}" wire:model="selected"></td>
                    <td>{{ $order->code() }}</td>
                    <td class="capitalize">{{ $order->ordered_at->locale('es')->monthName }}</td>
                    <td>{{ $order->weapon->weaponClass->name }}</td>
                    <td>{{ $order->weapon->brand->name }}</td>
                    <td>{{ $order->weapon->caliber->name }}</td>
                    <td>{{ $order->weapon->serial_number }}</td>
                    <td>{{ $order->procedures_label }}</td>
                    <td>{{ $order->client->name }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-8 text-center text-mute">Sin registros para el filtro.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
    @if ($filtersOpen)
        <div class="modal-back"><div class="modal">
            <h2 class="font-display text-2xl">Filtros del reporte</h2>
            <div class="mt-3 grid gap-3 md:grid-cols-2">
                <label><span class="label">Año</span><input class="field" wire:model="year"></label>
                <label><span class="label">Mes</span><select class="field" wire:model="month"><option value="">Todos</option>@foreach ($months as $n => $name)<option value="{{ $n }}">{{ $name }}</option>@endforeach</select></label>
                <label><span class="label">Desde</span><input type="date" class="field" wire:model="from"></label>
                <label><span class="label">Hasta</span><input type="date" class="field" wire:model="to"></label>
                <label><span class="label">Clase</span><select class="field" wire:model="weapon_class_id"><option value="">Todas</option>@foreach ($classes as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                <label><span class="label">Marca</span><select class="field" wire:model="brand_id"><option value="">Todas</option>@foreach ($brands as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                <label><span class="label">Calibre</span><select class="field" wire:model="caliber_id"><option value="">Todos</option>@foreach ($calibers as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                <label><span class="label">Procedimiento</span><select class="field" wire:model="procedure_id"><option value="">Todos</option>@foreach ($procedures as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
            </div>
            <div class="mt-4 flex justify-end"><button class="btn-gold" wire:click="$set('filtersOpen', false)">Aplicar</button></div>
        </div></div>
    @endif
</div>
