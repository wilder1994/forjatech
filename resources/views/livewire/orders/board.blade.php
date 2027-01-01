@php $months = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre']; @endphp
<div>
    @if (session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl tracking-wide">Órdenes de servicio</h1>
        </div>
        @if ($canManage)
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="btn-ghost" wire:click="export">Exportar</button>
                <button type="button" class="btn-ghost" wire:click="openImport">Importar</button>
                <button type="button" class="btn-ghost" wire:click="downloadFormat">Formato</button>
                <a class="btn-gold" href="{{ url('/ordenes/nueva') }}">Nueva orden</a>
            </div>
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
    <div class="table-wrap orders-grid">
        <table class="grid-table">
            <thead>
                <tr>
                    @foreach ($filterColumns as $column => $label)
                        <th class="th-filter {{ in_array($column, ['valor', 'estado'], true) ? 'th-filter--end' : '' }}">
                            <button type="button" class="th-filter-btn {{ isset($columnFilters[$column]) || $sort === $column ? 'is-on' : '' }}" wire:click="toggleColumnFilter('{{ $column }}')">
                                <span>{{ $label }}</span>
                                <span class="th-filter-caret" aria-hidden="true">▾</span>
                            </button>
                            @if ($openFilter === $column)
                                <div class="th-menu" wire:click.stop wire:keydown.escape.window="closeColumnFilter">
                                    <button type="button" class="th-menu-item" wire:click="sortColumn('{{ $column }}', 'asc')">Ordenar A a Z</button>
                                    <button type="button" class="th-menu-item" wire:click="sortColumn('{{ $column }}', 'desc')">Ordenar Z a A</button>
                                    <button type="button" class="th-menu-item" wire:click="clearColumnFilter">Quitar filtro</button>
                                    <input class="field mt-2" wire:model.live.debounce.200ms="filterSearch" placeholder="Buscar">
                                    <label class="th-check" wire:key="draft-all-{{ count($draftValues) }}-{{ count($columnOptions) }}">
                                        <input type="checkbox" wire:click.prevent="toggleDraftAll" @checked(count($draftValues) === count($columnOptions) && $columnOptions !== [])>
                                        <span>(Seleccionar todo)</span>
                                    </label>
                                    <div class="th-menu-list">
                                        @foreach ($columnOptions as $option)
                                            @if ($filterSearch === '' || str_contains(mb_strtolower($option['label']), mb_strtolower($filterSearch)))
                                                <label class="th-check" wire:key="draft-{{ $column }}-{{ $option['value'] }}-{{ in_array($option['value'], $draftValues, true) ? '1' : '0' }}">
                                                    <input type="checkbox" wire:click.prevent="toggleDraftValue({{ \Illuminate\Support\Js::from($option['value']) }})" @checked(in_array($option['value'], $draftValues, true))>
                                                    <span>{{ $option['label'] }}</span>
                                                </label>
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="th-menu-actions">
                                        <button type="button" class="btn-ghost" wire:click="closeColumnFilter">Cancelar</button>
                                        <button type="button" class="btn-gold" wire:click="applyColumnFilter">Aceptar</button>
                                    </div>
                                </div>
                            @endif
                        </th>
                    @endforeach
                    @if ($canManage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                <tr class="{{ $order->status->rowClass() }}">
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
                    <label><span class="label">Año</span><select class="field" wire:model="year"><option value="">Todos</option>@for ($y = now()->year; $y >= now()->year - 4; $y--)<option value="{{ $y }}">{{ $y }}</option>@endfor</select></label>
                    <label><span class="label">Mes</span><select class="field" wire:model="month"><option value="">Todos</option>@foreach ($months as $n => $name)<option value="{{ $n }}">{{ $name }}</option>@endforeach</select></label>
                    <label class="flex items-center gap-2 text-sm md:col-span-2"><input type="checkbox" wire:model="exclude_anulado" value="1"> Ocultar anuladas</label>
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

    @if ($importOpen)
        <div class="modal-back" data-order-import>
            <div class="modal pdf-name-modal">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-display text-xl">Importar órdenes</h2>
                    <button type="button" class="btn-ghost" wire:click="closeImport">Cerrar</button>
                </div>
                <label class="drop-pdf">
                    Seleccione, pegue o arrastre Excel
                    <input type="file" accept=".xlsx,.xlsm,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="logo-file" wire:model.live="workbook">
                </label>
                <div class="text-xs text-mute" wire:loading wire:target="workbook,previewPaste">Leyendo archivo…</div>
                @if ($errors->any())<p class="text-sm text-red-300">{{ $errors->first() }}</p>@endif
            </div>
        </div>
    @endif

    @if ($previewOpen)
        <div class="modal-back">
            <div class="modal import-preview-modal">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 class="font-display text-xl">Vista previa</h2>
                    <div class="flex gap-2">
                        <button type="button" class="btn-ghost" wire:click="closeImport">Cancelar</button>
                        <button type="button" class="btn-gold" wire:click="loadImport">Cargar</button>
                    </div>
                </div>
                @if ($importNotice)<p class="mb-2 text-sm text-mute">{{ $importNotice }}</p>@endif
                <div class="import-preview">
                    {{-- import-row--crear import-row--igual import-row--actualizar import-row--error --}}
                    <table class="import-grid">
                        <thead>
                            <tr>
                                @foreach (\App\Support\Orders\OrderSheet::HEADERS as $header)
                                    <th>{{ $header }}</th>
                                @endforeach
                                <th>Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($importRows as $row)
                                <tr class="import-row import-row--{{ $row['kind'] }}">
                                    @foreach ($row['cells'] as $index => $cell)
                                        <td class="{{ in_array((int) $index, array_map('intval', $row['changed']), true) ? 'import-cell--changed' : '' }}">{{ $cell }}</td>
                                    @endforeach
                                    <td>{{ $row['observation'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
