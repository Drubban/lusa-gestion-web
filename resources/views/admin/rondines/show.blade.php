@extends('layouts.app')
@section('title', 'Rondín ' . $rondin->unidad?->numero_economico)

@section('content')
<x-page-header :title="'Unidad ' . $rondin->unidad?->numero_economico" :subtitle="'Rondín del ' . $rondin->fecha?->format('d/m/Y') . ' a las ' . $rondin->hora_corta" :back="route('admin.rondines.index', ['fecha' => $rondin->fecha?->toDateString()])" back-label="Rondines">
    <x-slot:actions>
        <a href="{{ route('admin.rondines.edit', $rondin) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Editar</a>
        <x-delete-button :action="route('admin.rondines.destroy', $rondin)" label="Eliminar" />
    </x-slot:actions>
</x-page-header>
<div class="row g-3">
    <div class="col-lg-6"><div class="card"><div class="card-body">
        <x-dl :items="[
            'Unidad' => $rondin->unidad?->etiqueta,
            'Zona' => ucfirst($rondin->unidad?->zona?->nombre ?? ''),
            'Observaciones' => $rondin->observaciones,
            'Registrado por' => $rondin->creador?->nombre_visible,
            'Capturado desde' => $rondin->origen === 'app' ? 'App móvil' : 'Panel web',
        ]">
            @foreach (\App\Models\ChecklistRondin::EQUIPOS as $campo => $etiqueta)
                <dt>{{ $etiqueta }}</dt><dd>@include('admin.rondines._estado', ['equipo' => $campo])</dd>
            @endforeach
        </x-dl>
    </div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-body">
        <div class="card-title-sm">Foto</div>
        @if ($rondin->foto)
            <a href="{{ route('admin.rondines.foto', $rondin) }}" target="_blank" rel="noopener"><img src="{{ route('admin.rondines.foto', $rondin) }}" class="img-fluid rounded" alt="Foto de la unidad"></a>
        @else
            <x-empty icon="bi-camera" text="Sin foto." />
        @endif
    </div></div></div>
</div>
@endsection
