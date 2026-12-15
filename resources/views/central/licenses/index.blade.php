@extends('layouts.central')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="font-display text-3xl">Armerías</h1>
    <a class="btn-gold" href="{{ url('/licencias/nueva') }}">Nueva licencia</a>
</div>
<div class="table-wrap">
    <table class="grid-table">
        <thead><tr><th>Taller</th><th>Subdominio</th><th>Estado</th><th>Vence</th><th></th></tr></thead>
        <tbody>
        @forelse ($tenants as $tenant)
            <tr>
                <td>{{ $tenant->name }}</td>
                <td>{{ $tenant->id }}.{{ request()->getHost() }}</td>
                <td>{{ $tenant->licenseIsOpen() ? 'Vigente' : 'Cerrada' }}</td>
                <td>{{ $tenant->license_ends_at?->format('d/m/Y') ?: 'Sin vencimiento' }}</td>
                <td class="space-x-2 text-xs">
                    <form class="inline" method="post" action="{{ url('/licencias/'.$tenant->id) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="{{ $tenant->status === 'active' ? 'suspended' : 'active' }}">
                        <input type="hidden" name="license_ends_at" value="{{ $tenant->license_ends_at?->toDateString() }}">
                        <button>{{ $tenant->status === 'active' ? 'Suspender' : 'Activar' }}</button>
                    </form>
                    <form class="inline" method="post" action="{{ url('/licencias/'.$tenant->id.'/soporte') }}">
                        @csrf
                        <button class="text-brass">Entrar como soporte</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-8 text-center text-mute">Todavía no hay licencias.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
