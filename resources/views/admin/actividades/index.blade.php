@extends('layouts.app')
@section('title', 'Actividades generales')

@section('content')
<x-page-header title="Actividades generales" subtitle="Soporte y tareas del departamento que no son de una unidad">
    <x-slot:actions><a href="{{ route('admin.actividades-generales.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nueva actividad</a></x-slot:actions>
</x-page-header>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-4"><x-stat label="Pendientes" :value="$porEstado['pendiente'] ?? 0" icon="bi-hourglass-split" tone="warning" :href="route('admin.actividades-generales.index', ['status' => 'pendiente'])" /></div>
    <div class="col-6 col-lg-4"><x-stat label="En proceso" :value="$porEstado['en_proceso'] ?? 0" icon="bi-gear" tone="info" :href="route('admin.actividades-generales.index', ['status' => 'en_proceso'])" /></div>
    <div class="col-12 col-lg-4"><x-stat label="Concluidas" :value="$porEstado['concluido'] ?? 0" icon="bi-check2-circle" tone="success" /></div>
</div>
<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="GET">
            <div class="grow"><label class="form-label">Buscar</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Problema, solucion, area o quien atendio"></div>
            <x-form.select name="area" label="Area" :options="$areas->mapWithKeys(fn ($a) => [$a => $a])->all()" :selected="request('area')" placeholder="Todas" wrapper="" />
            <x-form.select name="status" label="Estado" :options="$estados" :selected="request('status')" placeholder="Todos" wrapper="" />
            <div><label class="form-label">Desde</label><input type="date" class="form-control" name="desde" value="{{ request('desde') }}"></div>
            <div><label class="form-label">Hasta</label><input type="date" class="form-control" name="hasta" value="{{ request('hasta') }}"></div>
            <div><button class="btn btn-light"><i class="bi bi-funnel me-1"></i>Filtrar</button></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Fecha</th><th>Area</th><th>Problema / actividad</th><th>Solucion</th><th>Atendio</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @forelse ($actividades as $a)
            <tr>
                <td class="tabular">{{ $a->fecha?->format('d/m/Y') }}</td>
                <td class="fw-semibold">{{ $a->area }}</td>
                <td style="max-width:280px"><a href="{{ route('admin.actividades-generales.show', $a) }}">{{ \Illuminate\Support\Str::limit($a->problema ?: '(sin descripcion)', 80) }}</a></td>
                <td style="max-width:280px" class="text-muted">{{ \Illuminate\Support\Str::limit($a->solucion ?? '-', 80) }}</td>
                <td>{{ $a->atendio ?: '-' }}</td>
                <td><x-badge :tone="$a->status->tono()" dot>{{ $a->status->etiqueta() }}</x-badge></td>
                <td class="table-actions">
                    <x-icon-link :href="route('admin.actividades-generales.edit', $a)" icon="bi-pencil" title="Editar" />
                    <x-delete-button :action="route('admin.actividades-generales.destroy', $a)" />
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="bi-journal-check" text="Sin actividades registradas." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$actividades" />
</div>
@endsection
