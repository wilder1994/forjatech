<div class="card w-full max-w-md p-6">
    <div class="mb-6">
        <div class="font-display text-3xl tracking-wide">{{ $shop?->trade_name ?? 'ARMERÍA' }}</div>
        <p class="text-sm text-mute">{{ $shop?->tagline ?? 'Ingreso del taller' }}</p>
    </div>
    <form wire:submit="attempt" class="space-y-3">
        <label><span class="label">Correo</span><input class="field" type="email" wire:model="email" autofocus></label>
        <label><span class="label">Contraseña</span><input class="field" type="password" wire:model="password"></label>
        <label class="flex items-center gap-2 text-sm text-mute"><input type="checkbox" wire:model="remember"> Recordarme</label>
        @if ($errors->any())<p class="text-sm text-red-300">{{ $errors->first() }}</p>@endif
        <button class="btn-gold w-full" type="submit">Ingresar</button>
    </form>
</div>
