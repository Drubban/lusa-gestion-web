@extends('layouts.app')
@section('title', 'Actividad ' . $actividad->fecha?->format('d/m/Y'))

@section('content')
<x-page-header :title="'Actividad del ' . $actividad->fecha?->format('d/m/Y')" :subtitle="$actividad->area" :back="route('admin.actividades-generales.index')" back-label="Actividades generales">
    <x-slot:actions>
        <a href="{{ route('admin.actividades-generales.edit', $actividad) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Editar</a>
        <x-delete-button :action="route('admin.actividades-generales.destroy', $actividad)" label="Eliminar" />
    </x-slot:actions>
</x-page-header>
<div class="row"><div class="col-lg-8"><div class="card"><div class="card-body">
    <x-dl :items="[
        'Area' => $actividad->area,
        'Problema / actividad' => $actividad->problema,
        'Solucion' => $actividad->solucion,
        'Atendio' => $actividad->atendio,
        'Registrado por' => $actividad->creador?->nombre_visible,
    ]">
        <dt>Estado</dt><dd><x-badge :tone="$actividad->status->tono()" dot>{{ $actividad->status->etiqueta() }}</x-badge></dd>
    </x-dl>
</div></div></div></div>
@endsection
