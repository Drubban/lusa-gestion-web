@extends('layouts.app')
@section('title', 'Tecnologias')

@section('content')
<x-page-header title="Tecnologias" subtitle="Equipos de las unidades: instalados, en almacen o retirados">
    <x-slot:actions><a href="{{ route('admin.tecnologias.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Registrar tecnologia</a></x-slot:actions>
</x-page-header>
<div class="row g-3 mb-3">
    @foreach ($tipos as $valor => $texto)
        <div class="col-6 col-md-4 col-xl"><x-stat :label="$texto" :value="$conteo[$valor] ?? 0" :icon="match($valor) { 'barras' => 'bi-upc-scan', 'telpo' => 'bi-credit-card-2-front', 'gps' => 'bi-geo-alt', 'radio' => 'bi-broadcast', default => 'bi-camera-video' }" :tone="match($valor) { 'barras' => 'primary', 'telpo' => 'accent', 'gps' => 'success', 'radio' => 'info', default => 'purple' }" :href="route('admin.tecnologias.index', ['tipo' => $valor])" /></div>
    @endforeach
</div>
<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="GET">
            <div class="grow"><label class="form-label">Buscar</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Unidad, codigo, serie, IMEI o telefono"></div>
            <x-form.select name="tipo" label="Tipo" :options="$tipos" :selected="request('tipo')" placeholder="Todos" wrapper="" />
            <x-form.select name="asignacion" label="Asignacion" :options="['en_unidad' => 'Instalados en unidad', 'sin_unidad' => 'Sin unidad']" :selected="request('asignacion')" placeholder="Todos" wrapper="" />
            <x-form.select name="activo" label="Estado" :options="['1' => 'Activos', '0' => 'Inactivos']" :selected="request('activo')" placeholder="Todos" wrapper="" />
            <div><button class="btn btn-light"><i class="bi bi-funnel me-1"></i>Filtrar</button></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Codigo</th><th>Tipo</th><th>Unidad / ubicacion</th><th>Detalle</th><th>Instalacion</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @forelse ($tecnologias as $t)
            @php $datos = array_filter($t->datos, fn ($v) => $v !== null && $v !== ''); @endphp
            <tr>
                <td class="fw-semibold"><a href="{{ route('admin.tecnologias.show', $t) }}">{{ $t->codigo ?: ($t->nombre ?: 'Ver') }}</a>@if($t->numero_serie)<span class="sub">S/N {{ $t->numero_serie }}</span>@endif</td>
                <td><x-badge tone="primary">{{ $t->tipo->etiqueta() }}</x-badge></td>
                <td>@if($t->unidad)<span class="fw-semibold">{{ $t->unidad->numero_economico }}</span>@else<span class="text-muted">{{ $t->ubicacion ?: 'Sin asignar' }}</span>@endif</td>
                <td class="small text-muted">{{ collect($datos)->take(3)->map(fn ($v, $k) => "$k: $v")->implode(' / ') }}</td>
                <td class="tabular small">{{ $t->fecha_instalacion?->format('d/m/Y') ?? '-' }}</td>
                <td><x-badge :tone="$t->activo ? 'success' : 'muted'" dot>{{ $t->activo ? 'Activa' : 'Inactiva' }}</x-badge></td>
                <td class="table-actions">
                    <x-icon-link :href="route('admin.tecnologias.edit', $t)" icon="bi-pencil" title="Editar" />
                    <x-delete-button :action="route('admin.tecnologias.destroy', $t)" />
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="bi-cpu" text="Sin tecnologias registradas." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$tecnologias" />
</div>
@endsection
