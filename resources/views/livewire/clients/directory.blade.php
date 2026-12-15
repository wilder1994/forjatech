<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl tracking-wide">Clientes</h1>
        </div>
        @if ($canManage)<button class="btn-gold" wire:click="create">Nuevo cliente</button>@endif
    </div>
    <div class="mb-3 flex gap-2">
        <input class="field max-w-md" wire:model.live.debounce.250ms="q" placeholder="Nombre, documento, teléfono o correo">
        <select class="field w-40" wire:model.live="active"><option value="">Todos</option><option value="1">Activos</option><option value="0">Inactivos</option></select>
    </div>
    <div class="table-wrap">
        <table class="grid-table">
            <thead><tr><th>Cliente</th><th>Documento</th><th>Teléfono</th><th>Armas</th><th>Órdenes</th><th>Estado</th>@if ($canManage)<th></th>@endif</tr></thead>
            <tbody>
            @forelse ($clients as $client)
                <tr>
                    <td><a class="text-brass" href="{{ url('/clientes/'.$client->id) }}">{{ $client->name }}</a></td>
                    <td>{{ $client->documentLabel() }}</td>
                    <td>{{ $client->phone }}</td>
                    <td>{{ $client->weapons_count }}</td>
                    <td>{{ $client->orders_count }}</td>
                    <td>{{ $client->is_active ? 'Activo' : 'Inactivo' }}</td>
                    @if ($canManage)
                        <td class="space-x-2 text-xs">
                            <button wire:click="edit({{ $client->id }})">Editar</button>
                            <button class="text-red-300" wire:click="destroy({{ $client->id }})" wire:confirm="¿Eliminar este cliente?">Eliminar</button>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-mute">No hay clientes.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $clients->links() }}</div>
    @if ($formOpen)
        <div class="modal-back"><div class="modal max-w-xl">
            <h2 class="font-display text-2xl">{{ $editing ? 'Editar cliente' : 'Nuevo cliente' }}</h2>
            <div class="mt-3 grid gap-3 md:grid-cols-2">
                <label><span class="label">Tipo</span><select class="field" wire:model="document_type">@foreach ($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach</select></label>
                <label><span class="label">Número</span><input class="field" wire:model="document_number"></label>
                <label class="md:col-span-2"><span class="label">Nombre</span><input class="field" wire:model="name"></label>
                <label><span class="label">Teléfono</span><input class="field" wire:model="phone"></label>
                <label><span class="label">Correo</span><input class="field" wire:model="email"></label>
                <label><span class="label">Ciudad</span><input class="field" wire:model="city"></label>
                <label><span class="label">Dirección</span><input class="field" wire:model="address"></label>
                <label class="md:col-span-2"><span class="label">Notas</span><textarea class="field" wire:model="notes"></textarea></label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="is_active"> Activo</label>
            </div>
            @if ($errors->any())<p class="mt-2 text-sm text-red-300">{{ $errors->first() }}</p>@endif
            <div class="mt-4 flex justify-end gap-2"><button class="btn-ghost" wire:click="$set('formOpen', false)">Cancelar</button><button class="btn-gold" wire:click="save">Guardar</button></div>
        </div></div>
    @endif
</div>
