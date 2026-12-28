@extends('layouts.app')
@section('title', 'Gestor de contraseñas')

@section('content')
<x-page-header title="Gestor de contraseñas" subtitle="Accesos de equipos, DVR, redes, correos y plataformas. Las contraseñas se guardan cifradas.">
    <x-slot:actions>
        <button type="button" class="btn btn-light" data-bs-toggle="collapse" data-bs-target="#importar-accesos"><i class="bi bi-upload me-1"></i>Importar</button>
        <a href="{{ route('admin.credenciales.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nuevo acceso</a>
    </x-slot:actions>
</x-page-header>

@include('admin.credenciales._aviso_llave')

@if (session('errores'))
    <div class="alert alert-warning small"><ul class="mb-0">@foreach (session('errores') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="collapse mb-3" id="importar-accesos">
    <form method="POST" action="{{ route('admin.credenciales.importar') }}" enctype="multipart/form-data" class="card"><div class="card-body">
        @csrf
        <p class="small text-muted mb-2"><strong>Columnas:</strong> tipo, nombre_equipo, usuario, contrasena, area, area_detalle, pertenece_a, direccion, numero_serie, responsable_clave, responsable_nombre, notas.
            Si ya existe el mismo tipo + equipo + usuario, se actualiza. Las contraseñas se cifran al guardarse; despues de importar <strong>borra el CSV</strong>.</p>
        <div class="d-flex gap-2"><input type="file" name="archivo" accept=".csv,.txt" class="form-control" required><button class="btn btn-primary" @disabled(! $bovedaLista)>Importar</button></div>
        @error('archivo')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div></form>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Accesos guardados" :value="number_format($total)" icon="bi-key" tone="primary" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Equipos de computo" :value="number_format($conteos['equipo_computo'] ?? 0)" icon="bi-pc-display" tone="purple" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Correos y plataformas" :value="number_format(($conteos['correo'] ?? 0) + ($conteos['plataforma'] ?? 0))" icon="bi-envelope" tone="accent" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Sin contraseña" :value="number_format($sinContrasena)" icon="bi-exclamation-triangle" tone="danger" /></div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="GET">
            <div class="grow"><label class="form-label">Buscar</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Equipo, usuario, responsable, serie o IP"></div>
            <x-form.select name="tipo" label="Tipo" :options="$tipos" :selected="request('tipo')" placeholder="Todos" wrapper="" />
            <x-form.select name="area" label="Area" :options="$areas" :selected="request('area')" placeholder="Todas" wrapper="" />
            <x-form.select name="estado" label="Revisar" :options="['sin_contrasena' => 'Sin contraseña', 'sin_inventario' => 'Sin ligar a inventario']" :selected="request('estado')" placeholder="Todos" wrapper="" />
            <div><button class="btn btn-light"><i class="bi bi-funnel me-1"></i>Filtrar</button></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Equipo / cuenta</th><th>Usuario o correo</th><th>Contraseña</th><th>Area</th><th>Pertenece a</th><th>Responsable</th><th>Inventario</th><th></th></tr></thead>
        <tbody>
        @forelse ($credenciales as $c)
            <tr>
                <td><a href="{{ route('admin.credenciales.show', $c) }}" class="fw-semibold"><i class="bi {{ $c->tipo->icono() }} me-1 text-muted"></i>{{ $c->nombre_equipo }}</a><span class="sub">{{ $c->tipo->etiqueta() }}@if($c->direccion) · {{ \Illuminate\Support\Str::limit($c->direccion, 40) }}@endif</span></td>
                <td class="small text-break">{{ $c->usuario ?? '-' }}</td>
                <td>
                    @if ($c->tiene_contrasena)
                        <span class="secreto" data-secreto data-url="{{ route('admin.credenciales.revelar', $c) }}">
                            <span class="tabular" data-secreto-valor>••••••••</span>
                            <button type="button" class="btn btn-sm btn-link p-0 ms-1" data-secreto-ver title="Ver" @disabled(! $bovedaLista)><i class="bi bi-eye"></i></button>
                            <button type="button" class="btn btn-sm btn-link p-0 ms-1" data-secreto-copiar title="Copiar" @disabled(! $bovedaLista)><i class="bi bi-clipboard"></i></button>
                        </span>
                    @else
                        <x-badge tone="danger">Sin contraseña</x-badge>
                    @endif
                </td>
                <td class="small">{{ $c->area_visible }}</td>
                <td class="small">{{ $c->pertenece_a ?? '-' }}</td>
                <td class="small">{{ $c->responsable_nombre ?? '-' }}@if($c->responsable_clave)<span class="sub">Clave {{ $c->responsable_clave }}</span>@endif</td>
                <td class="small">
                    @if ($c->inventario)
                        <a href="{{ route('admin.inventario.show', $c->inventario) }}">{{ $c->inventario->clave_inventario ?: 'Ver' }}</a>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
                <td class="table-actions">
                    <x-icon-link :href="route('admin.credenciales.edit', $c)" icon="bi-pencil" title="Editar" />
                    <x-delete-button :action="route('admin.credenciales.destroy', $c)" confirm="Se borrara este acceso del gestor. Continuar?" />
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty icon="bi-key" text="No hay accesos con esos filtros." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="card-body border-top">{{ $credenciales->links() }}</div>
</div>
@endsection
