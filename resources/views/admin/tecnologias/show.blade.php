@extends('layouts.app')
@section('title', $tecnologia->tipo->etiqueta())

@section('content')
<x-page-header :title="$tecnologia->tipo->etiqueta() . ' ' . ($tecnologia->codigo ?? '') . ' - ' . $tecnologia->ubicacion_visible" :subtitle="$tecnologia->nombre" :back="route('admin.tecnologias.index')" back-label="Tecnologias">
    <x-slot:actions><a href="{{ route('admin.tecnologias.edit', $tecnologia) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Editar</a></x-slot:actions>
</x-page-header>
<div class="row"><div class="col-lg-7"><div class="card"><div class="card-body">
    <x-dl :items="array_merge([
        'Codigo' => $tecnologia->codigo,
        'Unidad' => $tecnologia->unidad?->etiqueta,
        'Zona' => ucfirst($tecnologia->unidad?->zona?->nombre ?? ''),
        'Ubicacion' => $tecnologia->unidad ? null : ($tecnologia->ubicacion ?: 'Sin asignar'),
        'Numero de serie' => $tecnologia->numero_serie,
        'Modelo' => $tecnologia->modelo,
        'Instalacion' => $tecnologia->fecha_instalacion?->format('d/m/Y'),
    ], $tecnologia->datos, [
        'Observaciones' => $tecnologia->observaciones,
        'Registrada por' => $tecnologia->creador?->nombre_visible,
        'Alta' => $tecnologia->created_at?->format('d/m/Y'),
    ])">
        <dt>Estado</dt><dd><x-badge :tone="$tecnologia->activo ? 'success' : 'muted'" dot>{{ $tecnologia->activo ? 'Activa' : 'Inactiva' }}</x-badge></dd>
    </x-dl>
</div></div></div></div>
@endsection
