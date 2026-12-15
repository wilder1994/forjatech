@extends('layouts.central')
@section('content')
<a href="{{ url('/licencias') }}" class="text-xs uppercase tracking-wide text-mute">Licencias</a>
<h1 class="mb-4 font-display text-3xl">Nueva armería</h1>
<form method="post" action="{{ url('/licencias') }}" class="card grid max-w-3xl gap-3 p-5 md:grid-cols-2">
    @csrf
    <label><span class="label">Nombre del taller</span><input class="field" name="name" value="{{ old('name') }}" required></label>
    <label><span class="label">Subdominio</span><input class="field" name="slug" value="{{ old('slug') }}" placeholder="taller" required></label>
    <label class="md:col-span-2"><span class="label">Lema</span><input class="field" name="tagline" value="{{ old('tagline', 'Especializados en recubrimiento cerámico Cerakote') }}"></label>
    <label><span class="label">Plan</span><select class="field" name="plan"><option value="standard">Estándar</option><option value="taller">Taller</option></select></label>
    <label><span class="label">Inicio</span><input type="date" class="field" name="license_starts_at" value="{{ old('license_starts_at', now()->toDateString()) }}" required></label>
    <label><span class="label">Vencimiento</span><input type="date" class="field" name="license_ends_at" value="{{ old('license_ends_at', now()->addYear()->toDateString()) }}"></label>
    <label><span class="label">Administrador</span><input class="field" name="admin_name" value="{{ old('admin_name') }}" required></label>
    <label><span class="label">Correo del administrador</span><input type="email" class="field" name="admin_email" value="{{ old('admin_email') }}" required></label>
    <label><span class="label">Clave inicial</span><input class="field" name="admin_password" required minlength="8"></label>
    @if ($errors->any())<p class="md:col-span-2 text-sm text-red-300">{{ $errors->first() }}</p>@endif
    <div class="md:col-span-2"><button class="btn-gold">Crear licencia</button></div>
</form>
@endsection
