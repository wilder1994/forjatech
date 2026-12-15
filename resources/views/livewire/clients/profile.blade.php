<div>
    <a href="{{ url('/clientes') }}" class="text-xs uppercase tracking-wide text-mute">Clientes</a>
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl tracking-wide">{{ $client->name }}</h1>
            <p class="text-sm text-mute">{{ $client->documentLabel() }} · {{ $client->phone }} · {{ $client->city }}</p>
        </div>
    </div>
    <div class="mb-4 grid gap-3 md:grid-cols-4">
        <div class="stat"><div><div class="text-xs uppercase text-mute">Órdenes</div><div class="font-display text-2xl">{{ $totals['all'] }}</div></div></div>
        <div class="stat"><div><div class="text-xs uppercase text-mute">Pendientes</div><div class="font-display text-2xl text-red-300">{{ $totals['pending'] }}</div></div></div>
        <div class="stat"><div><div class="text-xs uppercase text-mute">En proceso</div><div class="font-display text-2xl text-amber-300">{{ $totals['progress'] }}</div></div></div>
        <div class="stat"><div><div class="text-xs uppercase text-mute">Entregadas</div><div class="font-display text-2xl text-emerald-300">{{ $totals['done'] }}</div></div></div>
    </div>

    <section class="card mb-4 p-4">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-display text-xl">Armas</h2>@if ($canManage)<button class="btn-ghost" wire:click="editWeapon">Nueva arma</button>@endif</div>
        <table class="grid-table">
            <thead><tr><th>Clase</th><th>Marca</th><th>Calibre</th><th>Permiso</th><th>Serie</th><th></th></tr></thead>
            <tbody>
            @forelse ($weapons as $weapon)
                <tr>
                    <td>{{ $weapon->weaponClass->name }}</td>
                    <td>{{ $weapon->brand->name }}</td>
                    <td>{{ $weapon->caliber->name }}</td>
                    <td>{{ $weapon->permit_number }}</td>
                    <td>{{ $weapon->serial_number }}</td>
                    <td class="text-xs">@if ($canManage)<button wire:click="editWeapon({{ $weapon->id }})">Editar</button> <button class="text-red-300" wire:click="destroyWeapon({{ $weapon->id }})" wire:confirm="¿Eliminar el arma?">Eliminar</button>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-mute">Sin armas registradas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    <section class="table-wrap">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
            <h2 class="font-display text-xl">Historial de órdenes</h2>
            <div class="flex gap-2">
                <input class="field w-56" wire:model.live.debounce.250ms="q" placeholder="Filtrar historial">
                <select class="field w-36" wire:model.live="status"><option value="">Estado</option>@foreach ($statuses as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach</select>
                <button class="btn-gold" wire:click="export">Excel {{ $selected === [] ? 'del filtro' : 'de la selección' }}</button>
            </div>
        </div>
        <table class="grid-table">
            <thead><tr><th></th><th>Fecha</th><th>Orden</th><th>Serie</th><th>Procedimiento</th><th>Valor</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><input type="checkbox" value="{{ $order->id }}" wire:model="selected"></td>
                    <td>{{ $order->ordered_at->format('d/m/Y') }}</td>
                    <td><a class="text-brass" href="{{ url('/ordenes/'.$order->id.'/editar') }}">{{ $order->code() }}</a></td>
                    <td>{{ $order->weapon->serial_number }}</td>
                    <td>{{ $order->procedures_label }}</td>
                    <td>{{ \App\Support\Money::format($order->subtotal) }}</td>
                    <td><span class="pill pill-{{ $order->status->tone() }}">{{ $order->status->label() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center text-mute">Este cliente aún no tiene órdenes.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    @if ($weaponOpen)
        <div class="modal-back"><div class="modal max-w-lg">
            <h2 class="font-display text-2xl">{{ $weaponId ? 'Editar arma' : 'Nueva arma' }}</h2>
            <div class="mt-3 grid gap-3">
                <label><span class="label">Clase</span><select class="field" wire:model="weapon_class_id"><option value="">Seleccione</option>@foreach ($classes as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                <label><span class="label">Marca</span><select class="field" wire:model="brand_id"><option value="">Seleccione</option>@foreach ($brands as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                <label><span class="label">Calibre</span><select class="field" wire:model="caliber_id"><option value="">Seleccione</option>@foreach ($calibers as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                <label><span class="label">Permiso</span><input class="field" wire:model="permit_number"></label>
                <label><span class="label">Serie</span><input class="field" wire:model="serial_number"></label>
                <label><span class="label">Notas</span><textarea class="field" wire:model="weapon_notes"></textarea></label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="weapon_active"> Activa</label>
            </div>
            @if ($errors->any())<p class="mt-2 text-sm text-red-300">{{ $errors->first() }}</p>@endif
            <div class="mt-4 flex justify-end gap-2"><button class="btn-ghost" wire:click="$set('weaponOpen', false)">Cancelar</button><button class="btn-gold" wire:click="saveWeapon">Guardar</button></div>
        </div></div>
    @endif
</div>
