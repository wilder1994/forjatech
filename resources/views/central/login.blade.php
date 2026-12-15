@extends('layouts.central')
@section('content')
<div class="mx-auto max-w-md">
    <form method="post" action="{{ url('/ingresar') }}" class="card space-y-3 p-6">
        @csrf
        <h1 class="font-display text-2xl">Ingreso de plataforma</h1>
        <label><span class="label">Correo</span><input class="field" type="email" name="email" value="{{ old('email') }}" required></label>
        <label><span class="label">Contraseña</span><input class="field" type="password" name="password" required></label>
        @if ($errors->any())<p class="text-sm text-red-300">{{ $errors->first() }}</p>@endif
        <button class="btn-gold w-full">Entrar</button>
    </form>
</div>
@endsection
