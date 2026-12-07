@extends('layouts.app')
@section('title', 'Rondines nocturnos')

@php
    $fechaLarga = \Illuminate\Support\Carbon::parse($fecha)->locale('es')->translatedFormat('l j \d\e F \d\e Y');
    $esHoy = $fecha === today()->toDateString();
@endphp

@section('content')
<x-page-header title="Rondines nocturnos" :subtitle="ucfirst($fechaLarga)">
    <x-slot:actions>
        <a href="{{ route('admin.rondines.reporte', ['fecha' => $fecha]) }}" class="btn btn-light"><i class="bi bi-file-earmark-text me-1"></i>Reporte del dia</a>
        @if ($reporte['total'])
            <a href="{{ route('admin.rondines.pdf', ['fecha' => $fecha]) }}" class="btn btn-light"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
        @endif
        <a href="{{ route('admin.rondines.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Registrar unidad</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Unidades revisadas" :value="$reporte['unidades_distintas']" icon="bi-bus-front" tone="primary" :hint="$esHoy ? 'Faltan ' . $faltantes . ' de ' . $unidadesActivas . ' activas' : null" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Todo encendido" :value="$reporte['total'] - $reporte['con_falla']" icon="bi-check2-circle" tone="success" :href="route('admin.rondines.index', ['fecha' => $fecha, 'estado' => 'ok'])" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Con equipo apagado o a revisión" :value="$reporte['con_falla'] - $reporte['sin_bateria']" icon="bi-exclamation-triangle" tone="warning" :href="route('admin.rondines.index', ['fecha' => $fecha, 'estado' => 'con_falla'])" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Sin batería" :value="$reporte['sin_bateria']" icon="bi-battery" tone="dark" :href="route('admin.rondines.index', ['fecha' => $fecha, 'estado' => 'sin_bateria'])" /></div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="GET">
            <div><label class="form-label" for="fecha">Fecha</label><input type="date" class="form-control" id="fecha" name="fecha" value="{{ $fecha }}" max="{{ today()->toDateString() }}"></div>
            <x-form.select name="estado" label="Mostrar" :options="['ok' => 'Todo encendido', 'con_falla' => 'Con falla o sin batería', 'sin_bateria' => 'Sin batería']" :selected="request('estado')" placeholder="Todos" wrapper="" />
            <div class="grow"><label class="form-label" for="search">Buscar</label><input class="form-control" id="search" name="search" value="{{ request('search') }}" placeholder="Unidad u observaciones"></div>
            <div><button class="btn btn-light"><i class="bi bi-funnel me-1"></i>Ver</button></div>
        </form>
        @if ($reporte['total'])
            <p class="small text-muted mb-0 mt-3"><i class="bi bi-clock me-1"></i>Rondín de las {{ $reporte['primera'] }} a las {{ $reporte['ultima'] }} &middot; {{ $reporte['total'] }} {{ $reporte['total'] === 1 ? 'registro' : 'registros' }}</p>
        @endif
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Hora</th><th>Unidad</th>@foreach (\App\Models\ChecklistRondin::EQUIPOS as $etiqueta)<th>{{ $etiqueta }}</th>@endforeach<th>Foto</th><th>Observaciones</th><th></th></tr></thead>
        <tbody>
        @forelse ($registros as $r)
            <tr>
                <td class="tabular fw-semibold">{{ $r->hora_corta }}</td>
                <td><a href="{{ route('admin.rondines.show', $r) }}" class="fw-semibold">{{ $r->unidad?->numero_economico }}</a><span class="sub">{{ $r->unidad?->nombre_unidad ?: ucfirst($r->unidad?->zona?->nombre ?? '') }}</span></td>
                @foreach (array_keys(\App\Models\ChecklistRondin::EQUIPOS) as $equipo)
                    <td>@include('admin.rondines._estado', ['rondin' => $r, 'equipo' => $equipo])</td>
                @endforeach
                <td>@if ($r->foto)<a href="{{ route('admin.rondines.foto', $r) }}" target="_blank" rel="noopener"><img src="{{ route('admin.rondines.foto', [$r, 'min' => 1]) }}" class="rondin-mini" alt="Foto {{ $r->unidad?->numero_economico }}" loading="lazy"></a>@else<span class="text-muted">-</span>@endif</td>
                <td style="max-width:260px" class="small">{{ \Illuminate\Support\Str::limit($r->observaciones ?? '', 90) ?: '-' }}</td>
                <td class="table-actions">
                    <x-icon-link :href="route('admin.rondines.edit', $r)" icon="bi-pencil" title="Editar" />
                    <x-delete-button :action="route('admin.rondines.destroy', $r)" />
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty icon="bi-moon-stars" text="No hay unidades registradas en esta fecha." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
