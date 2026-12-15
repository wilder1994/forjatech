<div>
    <h1 class="mb-4 font-display text-3xl tracking-wide">Configuración</h1>
    @if ($notice)<div class="flash">{{ $notice }}</div>@endif
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['taller' => 'Taller', 'clase' => 'Clase de arma', 'marca' => 'Marca', 'calibre' => 'Calibre', 'procedimiento' => 'Procedimiento', 'licencia' => 'Licencia', 'importar' => 'Importar Excel'] as $key => $label)
            <button type="button" class="nav-link {{ $tab === $key ? 'active' : '' }}" wire:click="openTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'taller')
        <section class="card max-w-3xl space-y-3 p-4">
            <div class="grid gap-3 md:grid-cols-2">
                <label><span class="label">Razón social</span><input class="field" wire:model="legal_name" @disabled(! $canManage)></label>
                <label><span class="label">Nombre comercial</span><input class="field" wire:model="trade_name" @disabled(! $canManage)></label>
                <label><span class="label">NIT</span><input class="field" wire:model="nit" @disabled(! $canManage)></label>
                <label><span class="label">Ciudad</span><input class="field" wire:model="city" @disabled(! $canManage)></label>
                <label class="md:col-span-2"><span class="label">Lema</span><input class="field" wire:model="tagline" @disabled(! $canManage)></label>
                <label class="md:col-span-2"><span class="label">Dirección</span><input class="field" wire:model="address" @disabled(! $canManage)></label>
                <label><span class="label">Teléfono</span><input class="field" wire:model="phone" @disabled(! $canManage)></label>
                <label><span class="label">Correo</span><input class="field" wire:model="email" @disabled(! $canManage)></label>
                @if ($canManage)
                    <div class="logo-pair md:col-span-2">
                        <div class="logo-pick" wire:ignore x-data="logoCropper(@js($logoUrl), 'logo')">
                            @include('livewire.settings.crop-field', ['title' => 'Logo'])
                        </div>
                        <div class="logo-pick" wire:ignore x-data="logoCropper(@js($headerUrl), 'header')">
                            @include('livewire.settings.crop-field', ['title' => 'Header'])
                        </div>
                    </div>
                @endif
            </div>
            @if ($canManage)<button class="btn-gold" wire:click="saveShop">Guardar taller</button>@endif
        </section>
    @endif

    @if (in_array($tab, ['clase', 'marca', 'calibre', 'procedimiento'], true))
        @php $rows = match ($tab) { 'clase' => $classes, 'marca' => $brands, 'calibre' => $calibers, default => $procedures }; @endphp
        <section class="grid gap-4 lg:grid-cols-[280px_1fr]">
            @if ($canManage)
                <form class="card space-y-3 p-4" wire:submit="saveCatalog">
                    <h2 class="font-display text-xl">{{ $catalogId ? 'Editar' : 'Nuevo' }}</h2>
                    <input class="field" wire:model="catalogName" placeholder="Nombre">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="catalogActive"> Activo</label>
                    @if ($errors->any())<p class="text-sm text-red-300">{{ $errors->first() }}</p>@endif
                    <button class="btn-gold" type="submit">Guardar</button>
                </form>
            @endif
            <div class="table-wrap">
                <table class="grid-table">
                    <thead><tr><th>Nombre</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row->name }}</td>
                            <td>{{ $row->is_active ? 'Activo' : 'Inactivo' }}</td>
                            <td class="text-xs">@if ($canManage)<button wire:click="editCatalog('{{ $tab }}', {{ $row->id }})">Editar</button> <button class="text-red-300" wire:click="deleteCatalog('{{ $tab }}', {{ $row->id }})">Eliminar</button>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($tab === 'licencia')
        <section class="card max-w-xl space-y-3 p-4">
            <label><span class="label">Estado</span><select class="field" wire:model="license_status" @disabled(! $isSupport)><option value="active">Activa</option><option value="suspended">Suspendida</option></select></label>
            <label><span class="label">Vence</span><input type="date" class="field" wire:model="license_ends_at" @disabled(! $isSupport)></label>
            @if ($isSupport)<button class="btn-gold" wire:click="saveLicense">Guardar licencia</button>@endif
        </section>
    @endif

    @if ($tab === 'importar')
        <section class="card max-w-xl space-y-3 p-4">
            @if ($canManage)
                <input type="file" class="field" wire:model="workbook" accept=".xlsx,.xlsm,.xls">
                <button class="btn-gold" wire:click="importWorkbook">Importar</button>
            @endif
            @if ($errors->any())<p class="text-sm text-red-300">{{ $errors->first() }}</p>@endif
        </section>
    @endif
</div>
