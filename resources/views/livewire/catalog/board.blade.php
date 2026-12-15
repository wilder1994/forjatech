<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl tracking-wide">{{ $line->label() }}</h1>
        </div>
        @if ($canManage)<button class="btn-gold" wire:click="create">Nuevo servicio</button>@endif
    </div>
    <div class="mb-3 flex gap-2">
        <a class="nav-link {{ $line->value === 'personalizacion' ? 'active' : '' }}" href="{{ url('/catalogo/personalizacion') }}">Personalización</a>
        <a class="nav-link {{ $line->value === 'mantenimiento' ? 'active' : '' }}" href="{{ url('/catalogo/mantenimiento') }}">Mantenimiento</a>
        <a class="nav-link {{ $line->value === 'reparacion' ? 'active' : '' }}" href="{{ url('/catalogo/reparacion') }}">Reparación</a>
        <input class="field ml-auto max-w-xs" wire:model.live.debounce.250ms="q" placeholder="Buscar servicio">
    </div>
    <div class="table-wrap">
        <table class="grid-table">
            <thead><tr><th>Servicio</th><th>Detalle</th><th>Procedimiento INDUMIL</th><th>Precio</th><th>Días</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>{{ $item->name }}<div class="text-xs text-mute">{{ $item->description }}</div></td>
                    <td>{{ $item->detail() }}</td>
                    <td>{{ $item->procedure?->name }}</td>
                    <td>{{ \App\Support\Money::format($item->price) }}</td>
                    <td>{{ $item->estimated_days }}</td>
                    <td class="text-xs">@if ($canManage)<button wire:click="edit({{ $item->id }})">Editar</button> <button class="text-red-300" wire:click="destroy({{ $item->id }})" wire:confirm="¿Eliminar el servicio?">Eliminar</button>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-mute">No hay servicios en esta línea.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $items->links() }}</div>
    @if ($formOpen)
        <div class="modal-back"><div class="modal max-w-xl">
            <h2 class="font-display text-2xl">{{ $editing ? 'Editar servicio' : 'Nuevo servicio' }}</h2>
            <div class="mt-3 grid gap-3">
                <label><span class="label">Nombre</span><input class="field" wire:model="name"></label>
                <label><span class="label">Descripción</span><textarea class="field" wire:model="description"></textarea></label>
                <div class="grid gap-3 md:grid-cols-2">
                    <label><span class="label">Precio</span><input type="number" min="0" class="field" wire:model="price"></label>
                    <label><span class="label">Días estimados</span><input type="number" min="0" class="field" wire:model="estimated_days"></label>
                </div>
                <label><span class="label">Procedimiento para el reporte</span><select class="field" wire:model="procedure_id"><option value="">Sin procedimiento</option>@foreach ($procedures as $procedure)<option value="{{ $procedure->id }}">{{ $procedure->name }}</option>@endforeach</select></label>
                @if ($line->value === 'personalizacion')
                    <label><span class="label">Acabado / color</span><input class="field" wire:model="finish"></label>
                    <label><span class="label">Cobertura</span><input class="field" wire:model="coverage" placeholder="Completa, corredera, armazón"></label>
                @elseif ($line->value === 'mantenimiento')
                    <label><span class="label">Tipo</span><select class="field" wire:model="maintenance_kind"><option value="">Seleccione</option><option>Preventivo</option><option>General</option><option>Correctivo</option></select></label>
                @else
                    <label><span class="label">Pieza o sistema</span><input class="field" wire:model="component" placeholder="Seguro, martillo, guardamonte"></label>
                @endif
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="is_active"> Activo en el catálogo</label>
            </div>
            @if ($errors->any())<p class="mt-2 text-sm text-red-300">{{ $errors->first() }}</p>@endif
            <div class="mt-4 flex justify-end gap-2"><button class="btn-ghost" wire:click="$set('formOpen', false)">Cancelar</button><button class="btn-gold" wire:click="save">Guardar</button></div>
        </div></div>
    @endif
</div>
