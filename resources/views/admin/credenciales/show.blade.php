@extends('layouts.app')
@section('title', $credencial->nombre_equipo)

@section('content')
<x-page-header :title="$credencial->nombre_equipo" :subtitle="$credencial->tipo->etiqueta() . ' · ' . $credencial->area_visible" :back="route('admin.credenciales.index')" back-label="Gestor de contraseñas">
    <x-slot:actions>
        <a href="{{ route('admin.credenciales.edit', $credencial) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Editar</a>
        <x-delete-button :action="route('admin.credenciales.destroy', $credencial)" label="Eliminar" confirm="Se borrara este acceso del gestor. Continuar?" />
    </x-slot:actions>
</x-page-header>
@include('admin.credenciales._aviso_llave')

<div class="row g-3">
    <div class="col-lg-7"><div class="card"><div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Usuario o correo</dt><dd class="col-sm-8 text-break">{{ $credencial->usuario ?? '-' }}</dd>
            <dt class="col-sm-4">Contraseña</dt>
            <dd class="col-sm-8">
                @if ($credencial->tiene_contrasena)
                    <span class="secreto" data-secreto data-url="{{ route('admin.credenciales.revelar', $credencial) }}" data-notas="1">
                        <span class="tabular fw-semibold" data-secreto-valor>••••••••</span>
                        <button type="button" class="btn btn-sm btn-light ms-2" data-secreto-ver @disabled(! $bovedaLista)><i class="bi bi-eye me-1"></i>Ver</button>
                        <button type="button" class="btn btn-sm btn-light" data-secreto-copiar @disabled(! $bovedaLista)><i class="bi bi-clipboard me-1"></i>Copiar</button>
                    </span>
                    <div class="small text-muted mt-1">Se oculta sola despues de {{ $segundos }} segundos. Cada consulta queda en la bitacora.</div>
                @else
                    <x-badge tone="danger">Sin contraseña guardada</x-badge>
                @endif
            </dd>
            <dt class="col-sm-4">IP, URL o portal</dt><dd class="col-sm-8 text-break">{{ $credencial->direccion ?? '-' }}</dd>
            <dt class="col-sm-4">Area</dt><dd class="col-sm-8">{{ $credencial->area_visible }}</dd>
            <dt class="col-sm-4">Pertenece a</dt><dd class="col-sm-8">{{ $credencial->pertenece_a ?? '-' }}</dd>
            <dt class="col-sm-4">Responsable</dt><dd class="col-sm-8">{{ $credencial->responsable_nombre ?? '-' }}@if($credencial->responsable_clave) (clave {{ $credencial->responsable_clave }})@endif</dd>
            <dt class="col-sm-4">Notas privadas</dt><dd class="col-sm-8"><span class="text-muted small" data-secreto-notas>{{ $credencial->notas_cifradas ? 'Se muestran al ver la contraseña.' : '-' }}</span></dd>
            <dt class="col-sm-4">Ultimo cambio de contraseña</dt><dd class="col-sm-8">{{ $credencial->contrasena_cambiada_en?->format('d/m/Y H:i') ?? '-' }}</dd>
            <dt class="col-sm-4">Modificado por</dt><dd class="col-sm-8">{{ $credencial->editor?->nombre_visible ?? '-' }} · {{ $credencial->updated_at?->format('d/m/Y H:i') }}</dd>
        </dl>
    </div></div></div>
    <div class="col-lg-5"><div class="card"><div class="card-body">
        <div class="card-title-sm">Inventario</div>
        @if ($credencial->inventario)
            <x-dl :items="[
                'Clave' => $credencial->inventario->clave_inventario,
                'Equipo' => $credencial->inventario->nombre,
                'Numero de serie' => $credencial->inventario->numero_serie,
                'Responsable en inventario' => $credencial->inventario->nombre_recibe,
            ]" />
            <a href="{{ route('admin.inventario.show', $credencial->inventario) }}" class="btn btn-light btn-sm mt-2">Ver en inventario</a>
        @elseif ($credencial->numero_serie)
            <p class="small text-muted mb-0">Serie {{ $credencial->numero_serie }} sin ligar.</p>
        @else
            <p class="small text-muted mb-0">Sin numero de serie. Agregalo al editar para ligarlo con el inventario.</p>
        @endif
    </div></div></div>
</div>
@endsection
