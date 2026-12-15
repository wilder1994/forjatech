<div>
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h1 class="font-display text-3xl tracking-wide">Notificaciones</h1>
        </div>
        <button class="btn-ghost" wire:click="readAll">Marcar leídas</button>
    </div>
    <div class="space-y-2">
        @forelse ($alerts as $alert)
            <button type="button" wire:click="read({{ $alert->id }})" class="card block w-full px-4 py-3 text-left {{ $alert->read_at ? 'opacity-60' : '' }}">
                <div class="text-xs uppercase tracking-wide text-brass">{{ $alert->kind }}</div>
                <div class="font-semibold">{{ $alert->title }}</div>
                <div class="text-sm text-mute">{{ $alert->body }}</div>
            </button>
        @empty
            <p class="text-mute">No hay avisos.</p>
        @endforelse
    </div>
</div>
