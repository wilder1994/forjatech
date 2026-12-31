<div>
    <div class="mb-3 flex items-center justify-between gap-3">
        <a href="{{ url('/ordenes') }}" class="text-xs uppercase tracking-wide text-mute">Volver al listado</a>
        <h1 class="font-display text-2xl tracking-wide">Orden {{ $order ? $order->code() : $this->displayOrderNumber() }}</h1>
    </div>
    @if (session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
    @if ($notice)<div class="flash">{{ $notice }}</div>@endif
    @if ($errors->any())<div class="mb-3 rounded-md border border-red-900/50 bg-red-950/30 px-3 py-2 text-sm text-red-200">{{ $errors->first() }}</div>@endif

    <div class="order-sheet">
        <section class="card space-y-3 p-3">
            <div class="order-head">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-mute">Orden:</span>
                    @if (! $order && ! $readonly)
                        <input class="field order-number-field" wire:model.live="orderNumber" inputmode="numeric" maxlength="10" @disabled($readonly)>
                    @else
                        <span class="text-sm">{{ $order ? $order->code() : $this->displayOrderNumber() }}</span>
                    @endif
                </div>
                <label class="flex items-center justify-center gap-2">
                    <span class="text-xs font-semibold text-mute">Estado:</span>
                    <select class="field w-36" wire:model="status" @disabled($readonly)>
                        @foreach ($statuses as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach
                    </select>
                </label>
                <div class="text-right">
                    <button type="button" class="text-sm text-brass" wire:click="$set('historyOpen', true)">Historial</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                @if ($order)
                    <span class="flex items-center gap-2 text-sm"><span class="text-xs text-mute">Inicio</span>{{ $ordered_at ? \Illuminate\Support\Carbon::parse($ordered_at)->format('d/m/Y') : '—' }}</span>
                    <span class="flex items-center gap-2 text-sm"><span class="text-xs text-mute">Promesa</span>{{ $promised_at ? \Illuminate\Support\Carbon::parse($promised_at)->format('d/m/Y') : '—' }}</span>
                    <label class="flex items-center gap-2"><span class="text-xs text-mute">Entrega</span><input type="date" class="field w-36" wire:model="delivered_at" @disabled($readonly)></label>
                    <label class="flex min-w-0 flex-1 items-center gap-2"><span class="text-xs text-mute">Nota</span><input class="field" wire:model="notes" placeholder="Nota de la entrega" @disabled($readonly)></label>
                @else
                    <label class="flex items-center gap-2"><span class="text-xs text-mute">Inicio</span><input type="date" class="field w-36" wire:model="ordered_at" @disabled($readonly)></label>
                    <label class="flex items-center gap-2"><span class="text-xs text-mute">Promesa</span><input type="date" class="field w-36" wire:model="promised_at" @disabled($readonly)></label>
                    <label class="flex items-center gap-2"><span class="text-xs text-mute">Entrega</span><input type="date" class="field w-36" wire:model="delivered_at" @disabled($readonly)></label>
                @endif
            </div>

            @if ($order)
                <div class="grid gap-3 md:grid-cols-2 text-sm">
                    <div><span class="text-xs font-semibold text-mute">Cliente:</span> <span>{{ $clientQuery }}</span></div>
                    <div><span class="text-xs font-semibold text-mute">Arma:</span> <span>{{ $weaponQuery }}</span></div>
                </div>
            @elseif ($clientOpen)
                <div class="space-y-2">
                    <div class="text-sm font-semibold">Nuevo cliente</div>
                    <div class="grid grid-cols-2 gap-2 md:grid-cols-4">
                        <label><span class="text-xs text-mute">Tipo</span><select class="field" wire:model="new_document_type">@foreach ($documentTypes as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach</select></label>
                        <label><span class="text-xs text-mute">Documento</span><input class="field" wire:model="new_document_number"></label>
                        <label><span class="text-xs text-mute">Nombre</span><input class="field" wire:model="new_client_name"></label>
                        <label><span class="text-xs text-mute">Teléfono</span><input class="field" wire:model="new_phone"></label>
                    </div>
                    <div class="flex gap-2">
                        @unless ($clientReady)
                            <button type="button" class="btn-ghost" wire:click="createClient">Guardar cliente</button>
                        @else
                            <button type="button" class="btn-gold" wire:click="closeClient">Volver</button>
                        @endunless
                    </div>
                </div>
            @else
                <div class="grid gap-3 md:grid-cols-2">
                    <div class="relative">
                        <div class="mb-1 flex items-center justify-between">
                            <span class="text-xs font-semibold text-mute">Cliente:</span>
                            @unless ($readonly)<button type="button" class="text-xs text-brass" wire:click="$set('clientOpen', true)">Nuevo</button>@endunless
                        </div>
                        <input class="field" wire:model.live.debounce.250ms="clientQuery" placeholder="Cédula, nombre, serie o arma" @disabled($readonly)>
                        @if ($clientHits->isNotEmpty())
                            <div class="suggest">
                                @foreach ($clientHits as $hit)
                                    <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-white/5" wire:click="chooseClient({{ $hit->id }})">{{ $hit->name }} — {{ $hit->document_number }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="relative">
                        <div class="mb-1 flex items-center justify-between">
                            <span class="text-xs font-semibold text-mute">Arma:</span>
                            @unless ($readonly)<button type="button" class="text-xs text-brass" wire:click="$set('weaponOpen', true)" @disabled(! $client_id)>Nueva</button>@endunless
                        </div>
                        <input class="field" wire:model.live.debounce.250ms="weaponQuery" placeholder="{{ $client_id ? 'Permiso, serie o marca' : 'Primero elija el cliente' }}" @disabled($readonly || ! $client_id)>
                        @if ($weaponHits->isNotEmpty())
                            <div class="suggest">
                                @foreach ($weaponHits as $weapon)
                                    <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-white/5" wire:click="chooseWeapon({{ $weapon->id }})">{{ $this->weaponLabel($weapon) }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @if (! $order && $weaponOpen)
                <div class="space-y-2">
                    <div class="text-sm font-semibold">Nueva arma de este cliente</div>
                    <div class="grid grid-cols-2 gap-2 md:grid-cols-5">
                        <label><span class="text-xs text-mute">Clase</span><select class="field" wire:model="new_class"><option value="">Seleccione</option>@foreach ($classes as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                        <label><span class="text-xs text-mute">Marca</span><select class="field" wire:model="new_brand"><option value="">Seleccione</option>@foreach ($brands as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                        <label><span class="text-xs text-mute">Calibre</span><select class="field" wire:model="new_caliber"><option value="">Seleccione</option>@foreach ($calibers as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
                        <label><span class="text-xs text-mute">Permiso</span><input class="field" wire:model="new_permit"></label>
                        <label><span class="text-xs text-mute">Serie</span><input class="field" wire:model="new_serial"></label>
                    </div>
                    <div class="flex gap-2">
                        @unless ($weaponReady)
                            <button type="button" class="btn-ghost" wire:click="createWeapon">Guardar arma</button>
                        @else
                            <button type="button" class="btn-gold" wire:click="closeWeapon">Volver</button>
                        @endunless
                    </div>
                </div>
            @endif

            @unless ($order)
                <label class="block">
                    <span class="text-xs font-semibold text-mute">Notas:</span>
                    <textarea class="field mt-1" rows="2" wire:model="notes" @disabled($readonly)></textarea>
                </label>
            @endunless
            @if ($status === 'anulado')
                <label class="block">
                    <span class="text-xs font-semibold text-mute">Motivo de anulación:</span>
                    <input class="field mt-1" wire:model="cancel_reason" @disabled($readonly)>
                </label>
            @endif

            <div class="border-t border-line pt-3">
                <div class="mb-2 flex items-center justify-between">
                    <span class="text-sm font-semibold">Servicios</span>
                    @unless ($readonly)<button type="button" class="btn-ghost" wire:click="openLine">Agregar</button>@endunless
                </div>
                <div class="order-scroll">
                    <div class="order-cells order-cells--services">
                        <span class="head">Tipo</span>
                        <span class="head">Servicio</span>
                        <span class="head justify-end">Cantidad</span>
                        <span class="head justify-end">Precio</span>
                        <span class="head"></span>
                        @foreach ($lines as $index => $line)
                            <span>{{ \App\Enums\CatalogCategory::tryFrom($line['category'])?->label() }}</span>
                            <span class="truncate">{{ $line['name'] }}</span>
                            <span class="p-0"><input type="number" min="1" class="cell-input" wire:model="lines.{{ $index }}.quantity" @disabled($readonly)></span>
                            <span class="p-0"><input type="number" min="0" class="cell-input" wire:model="lines.{{ $index }}.unit_price" @disabled($readonly)></span>
                            <span class="justify-end">
                                @unless ($readonly)<button type="button" class="text-[10px] text-red-300" wire:click="removeLine({{ $index }})">Quitar</button>@endunless
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="border-t border-line pt-3">
                <div class="mb-2 text-sm font-semibold">Pagos</div>
                <div class="order-scroll">
                    <div class="order-cells order-cells--pays">
                        <span class="head">Medio de pago</span>
                        <span class="head justify-end">Valor</span>
                        <span class="head">Fecha</span>
                        <span class="head">Referencia</span>
                        @foreach ($payments as $payment)
                            <span>{{ \App\Enums\PaymentMethod::tryFrom($payment['method'])?->label() }}</span>
                            <span class="justify-end">{{ \App\Support\Money::format($payment['amount']) }}</span>
                            <span>{{ \Illuminate\Support\Carbon::parse($payment['paid_at'])->format('d/m/Y') }}</span>
                            <span class="truncate">{{ $payment['reference'] }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="order-money">
                    <span class="text-sm"><span class="font-semibold text-mute">Total:</span> {{ \App\Support\Money::format($subtotal) }}</span>
                    <span class="text-sm"><span class="font-semibold text-mute">Pendiente:</span> {{ \App\Support\Money::format(max($subtotal - $paid, 0)) }}</span>
                    <span class="text-sm"><span class="font-semibold text-mute">Pagado:</span> {{ \App\Support\Money::format($paid) }}</span>
                    @if (! $readonly && (! $order || ($subtotal - $paid) > 0))
                        <span class="actions">
                            <button type="button" class="btn-ghost" wire:click="openAbono">Abono</button>
                            <button type="button" class="btn-ghost" wire:click="openTotal">Pago total</button>
                        </span>
                    @endif
                </div>
                @if (! $readonly && (! $order || ($subtotal - $paid) > 0))
                    <div class="mt-3 flex justify-end">
                        <button type="button" class="btn-gold" wire:click="save">Guardar</button>
                    </div>
                @endif
            </div>
        </section>

        <section class="card pdf-panel {{ $order ? 'pdf-panel--match' : '' }} p-3">
            @unless ($readonly)
                <label class="drop-pdf">
                    Seleccione, pegue o arrastre PDF
                    <input type="file" accept="application/pdf,.pdf" class="logo-file" wire:model.live="pdfUpload">
                </label>
                <div class="text-xs text-mute" wire:loading wire:target="pdfUpload">Cargando PDF…</div>
            @endunless
            <div class="pdf-list">
                @foreach ($order?->documents ?? [] as $document)
                    <div class="pdf-item">
                        <svg class="pdf-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="M7 3.75h6.5L19 9.25V20.25A1.75 1.75 0 0 1 17.25 22H7A1.75 1.75 0 0 1 5.25 20.25V5.5A1.75 1.75 0 0 1 7 3.75Z"/>
                            <path d="M13.5 3.75V9.25H19"/>
                            <path d="M8.5 13.25h7M8.5 16.5h5"/>
                        </svg>
                        <span class="pdf-item-name">{{ $document->original_name }}</span>
                        <button type="button" class="pdf-action" wire:click="showPreviewDocument({{ $document->id }})">Ver</button>
                        <a class="pdf-action" href="{{ route('orders.document', $document) }}">Descargar</a>
                        @if ($canDeleteDocuments)
                            <button type="button" class="pdf-action pdf-action--danger" wire:click="deleteDocument({{ $document->id }})">Eliminar</button>
                        @endif
                    </div>
                @endforeach
                @foreach ($stagedPdfs as $index => $staged)
                    <div class="pdf-item">
                        <svg class="pdf-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="M7 3.75h6.5L19 9.25V20.25A1.75 1.75 0 0 1 17.25 22H7A1.75 1.75 0 0 1 5.25 20.25V5.5A1.75 1.75 0 0 1 7 3.75Z"/>
                            <path d="M13.5 3.75V9.25H19"/>
                            <path d="M8.5 13.25h7M8.5 16.5h5"/>
                        </svg>
                        <span class="pdf-item-name">{{ $staged['name'] }}</span>
                        <button type="button" class="pdf-action" wire:click="showPreviewStaged({{ $index }})">Ver</button>
                        <button type="button" class="pdf-action" wire:click="downloadStaged({{ $index }})">Descargar</button>
                        @if ($canDeleteDocuments)
                            <button type="button" class="pdf-action pdf-action--danger" wire:click="deleteStaged({{ $index }})">Eliminar</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    @if ($pdfModalOpen && $pdfUpload)
        <div class="modal-back" wire:keydown.escape.window="cancelPdf">
            <div class="modal pdf-name-modal" role="dialog" aria-modal="true" wire:click.stop>
                <div class="pdf-file-row">
                    <svg class="pdf-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M7 3.75h6.5L19 9.25V20.25A1.75 1.75 0 0 1 17.25 22H7A1.75 1.75 0 0 1 5.25 20.25V5.5A1.75 1.75 0 0 1 7 3.75Z"/>
                        <path d="M13.5 3.75V9.25H19"/>
                        <path d="M8.5 13.25h7M8.5 16.5h5"/>
                    </svg>
                    <span class="pdf-item-name">{{ $pdfUpload->getClientOriginalName() }}</span>
                </div>
                <label class="block">
                    <span class="text-xs text-mute">Nuevo nombre</span>
                    <input class="field mt-1 {{ $pdfNameInvalid ? 'field-neon-error' : '' }}" wire:model.live="pdfName" placeholder="Nuevo nombre">
                    @if ($pdfNameInvalid)
                        <span class="pdf-name-error">Debe escribir un nombre.</span>
                    @endif
                </label>
                <label class="block">
                    <span class="text-xs text-mute">Observaciones (opcionales)</span>
                    <textarea class="field mt-1" rows="2" wire:model="pdfNote" placeholder="Observaciones (opcionales)"></textarea>
                </label>
                <div class="pdf-name-actions">
                    <button type="button" class="btn-ghost" wire:click="cancelPdf">Cancelar</button>
                    <button type="button" class="btn-ghost" wire:click="renamePdf">Renombrar</button>
                    <button type="button" class="btn-gold" wire:click="savePdf">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    @if ($previewUrl)
        <div class="modal-back" wire:click="closePreview" wire:keydown.escape.window="closePreview">
            <div class="modal pdf-modal" role="dialog" aria-modal="true" wire:click.stop>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="min-w-0 truncate font-display text-xl">{{ $previewName }}</h2>
                    <button type="button" class="btn-ghost" wire:click="closePreview">Cerrar</button>
                </div>
                <iframe class="pdf-frame" src="{{ $previewUrl }}" title="{{ $previewName }}"></iframe>
            </div>
        </div>
    @endif

    @if ($lineOpen)
        <div class="modal-back"><div class="modal max-w-md">
            <h2 class="font-display text-xl">Agregar servicio</h2>
            <div class="mt-3 space-y-3">
                <label><span class="text-xs text-mute">Tipo:</span>
                    <select class="field" wire:model.live="lineKind">
                        @foreach ($categories as $category)<option value="{{ $category->value }}">{{ $category->label() }}</option>@endforeach
                    </select>
                </label>
                <label><span class="text-xs text-mute">Servicio:</span>
                    <select class="field" wire:model.live="lineItemId">
                        @foreach ($catalog->get($lineKind, collect()) as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span class="text-xs text-mute">Cantidad:</span><input type="number" min="1" class="field" wire:model="lineQty"></label>
                <label><span class="text-xs text-mute">Precio:</span><input type="number" min="0" class="field" wire:model="linePrice"></label>
            </div>
            <div class="mt-4 flex justify-end gap-2">
                <button type="button" class="btn-ghost" wire:click="$set('lineOpen', false)">Cancelar</button>
                <button type="button" class="btn-gold" wire:click="acceptLine">Aceptar</button>
            </div>
        </div></div>
    @endif

    @if ($payOpen)
        <div class="modal-back"><div class="modal max-w-md">
            <h2 class="font-display text-xl">{{ $payMode === 'total' ? 'Pago total' : 'Abono' }}</h2>
            @if ($payAsk)
                <p class="mt-3 text-sm">{{ $payMode === 'total' ? '¿Estás seguro que deseas hacer tu pago total?' : '¿Estás seguro que deseas realizar este abono?' }}</p>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="btn-ghost" wire:click="$set('payAsk', false)">Cancelar</button>
                    <button type="button" class="btn-gold" wire:click="confirmPay">Aceptar</button>
                </div>
            @else
                <div class="mt-3 space-y-3">
                    <label><span class="text-xs text-mute">Medio de pago:</span>
                        <select class="field" wire:model="payMethod">@foreach ($methods as $method)<option value="{{ $method->value }}">{{ $method->label() }}</option>@endforeach</select>
                    </label>
                    <label><span class="text-xs text-mute">Valor:</span>
                        @if ($payMode === 'total')
                            <div class="text-sm">{{ \App\Support\Money::format($payAmount) }}</div>
                        @else
                            <input type="number" min="0" class="field" wire:model="payAmount">
                        @endif
                    </label>
                    <label><span class="text-xs text-mute">Fecha:</span><input type="date" class="field" wire:model="payDate"></label>
                    <label><span class="text-xs text-mute">Referencia:</span><input class="field" wire:model="payReference"></label>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="btn-ghost" wire:click="$set('payOpen', false)">Cancelar</button>
                    <button type="button" class="btn-gold" wire:click="askPay">Aceptar</button>
                </div>
            @endif
        </div></div>
    @endif

    @if ($historyOpen)
        <div class="modal-back"><div class="modal max-w-2xl">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-display text-xl">Historial · orden {{ $order ? $order->code() : $this->displayOrderNumber() }}</h2>
                <button type="button" class="btn-ghost" wire:click="$set('historyOpen', false)">Cerrar</button>
            </div>
            <div class="order-scroll max-h-80" style="max-height: 20rem;">
                <div class="grid grid-cols-[92px_52px_120px_minmax(0,1fr)] gap-x-2 text-sm">
                    @foreach (['Fecha', 'Hora', 'Usuario', 'Acción'] as $title)
                        <div class="border-b border-line pb-1 text-[10px] font-semibold uppercase text-mute">{{ $title }}</div>
                    @endforeach
                    @forelse ($history as $entry)
                        <div class="border-b border-line/60 py-1">{{ $entry->created_at->format('d/m/Y') }}</div>
                        <div class="border-b border-line/60 py-1">{{ $entry->created_at->format('H:i') }}</div>
                        <div class="border-b border-line/60 py-1">{{ $entry->user?->name ?? 'Sistema' }}</div>
                        <div class="border-b border-line/60 py-1">{{ $entry->summary }}</div>
                    @empty
                        @foreach ($draftHistory as $entry)
                            @php($parts = explode(' ', $entry['at'], 2))
                            <div class="border-b border-line/60 py-1">{{ $parts[0] }}</div>
                            <div class="border-b border-line/60 py-1">{{ $parts[1] ?? '' }}</div>
                            <div class="border-b border-line/60 py-1">{{ $entry['user'] }}</div>
                            <div class="border-b border-line/60 py-1">{{ $entry['action'] }}</div>
                        @endforeach
                    @endforelse
                </div>
            </div>
        </div></div>
    @endif
</div>
