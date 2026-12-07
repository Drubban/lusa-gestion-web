@extends('layouts.app')
@section('title', 'Reporte de rondín')

@php
    $fechaLarga = \Illuminate\Support\Carbon::parse($r['fecha'])->locale('es')->translatedFormat('l j \d\e F \d\e Y');
@endphp

@section('content')
<x-page-header title="Reporte de rondín" :subtitle="ucfirst($fechaLarga)" :back="route('admin.rondines.index', ['fecha' => $r['fecha']])" back-label="Rondines">
    <x-slot:actions>
        @if ($r['total'])
            <a href="{{ route('admin.rondines.pdf', ['fecha' => $r['fecha'], 'fotos' => 1]) }}" class="btn btn-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Descargar PDF con fotos</a>
            <a href="{{ route('admin.rondines.pdf', ['fecha' => $r['fecha'], 'fotos' => 0]) }}" class="btn btn-light">PDF sin fotos</a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="card mb-3"><div class="card-body">
    <form class="filters" method="GET">
        <div><label class="form-label" for="fecha">Fecha del rondín</label><input type="date" class="form-control" id="fecha" name="fecha" value="{{ $r['fecha'] }}" max="{{ today()->toDateString() }}"></div>
        <div><button class="btn btn-light">Ver</button></div>
    </form>
</div></div>

@if (! $r['total'])
    <div class="card"><div class="card-body"><x-empty icon="bi-moon-stars" text="No hay registros de rondín en esta fecha." /></div></div>
@else
<div class="card reporte-rondin"><div class="card-body">
    @include('admin.rondines._narrativa')
    <div class="table-responsive mt-3"><table class="table">
        <thead><tr><th>#</th><th>Hora</th><th>Unidad</th>@foreach (\App\Models\ChecklistRondin::EQUIPOS as $etiqueta)<th>{{ $etiqueta }}</th>@endforeach<th>Observaciones</th>@if($conFotos)<th>Foto</th>@endif</tr></thead>
        <tbody>
        @foreach ($r['registros'] as $i => $reg)
            <tr>
                <td class="tabular text-muted">{{ $i + 1 }}</td>
                <td class="tabular">{{ $reg->hora_corta }}</td>
                <td class="fw-semibold">{{ $reg->unidad?->numero_economico }}<span class="sub">{{ ucfirst($reg->unidad?->zona?->nombre ?? '') }}</span></td>
                @foreach (array_keys(\App\Models\ChecklistRondin::EQUIPOS) as $equipo)
                    <td>@include('admin.rondines._estado', ['rondin' => $reg, 'equipo' => $equipo])</td>
                @endforeach
                <td class="small">{{ $reg->observaciones ?: '-' }}</td>
                @if($conFotos)<td>@if ($reg->foto)<img src="{{ route('admin.rondines.foto', [$reg, 'min' => 1]) }}" class="rondin-mini" alt="" loading="lazy">@else<span class="text-muted">-</span>@endif</td>@endif
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <p class="mt-4 mb-0 fw-semibold">Esta revisión fue hecha por el {{ $r['responsable'] }}</p>
</div></div>
@endif
@endsection
