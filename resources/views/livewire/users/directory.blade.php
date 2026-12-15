<div>
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h1 class="font-display text-3xl tracking-wide">Usuarios</h1>
        </div>
        @if ($canManage)<button class="btn-gold" wire:click="create">Nuevo usuario</button>@endif
    </div>
    <div class="table-wrap">
        <table class="grid-table">
            <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Último ingreso</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->roleLabel() }}</td>
                    <td>{{ $user->is_active ? 'Activo' : 'Inactivo' }}</td>
                    <td>{{ $user->last_login_at?->format('d/m/Y H:i') }}</td>
                    <td>@if ($canManage)<button class="text-sm text-brass" wire:click="edit({{ $user->id }})">Editar</button>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if ($formOpen)
        <div class="modal-back"><div class="modal max-w-4xl">
            <h2 class="font-display text-2xl">{{ $editing ? 'Editar usuario' : 'Nuevo usuario' }}</h2>
            <div class="mt-3 grid gap-3 md:grid-cols-2">
                <label><span class="label">Nombre</span><input class="field" wire:model="name"></label>
                <label><span class="label">Correo</span><input class="field" wire:model="email"></label>
                <label><span class="label">Contraseña {{ $editing ? '(vacío la conserva)' : '' }}</span><input type="password" class="field" wire:model="password"></label>
                <label><span class="label">Rol</span><select class="field" wire:model.live="role">@foreach ($roles as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach</select></label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="is_active"> Activo</label>
            </div>
            @if ($role === 'colaborador')
                <h3 class="mb-2 mt-5 font-display text-xl">Matriz de permisos</h3>
                <table class="grid-table">
                    <thead><tr><th>Módulo</th>@foreach ($levelLabels as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach ($modules as $key => $module)
                        <tr>
                            <td>{{ $module['label'] }}</td>
                            @foreach ($levelLabels as $level => $label)
                                <td><input type="radio" wire:model="levels.{{ $key }}" value="{{ $level }}"></td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
            @if ($errors->any())<p class="mt-2 text-sm text-red-300">{{ $errors->first() }}</p>@endif
            <div class="mt-4 flex justify-end gap-2"><button class="btn-ghost" wire:click="$set('formOpen', false)">Cancelar</button><button class="btn-gold" wire:click="save">Guardar</button></div>
        </div></div>
    @endif
</div>
