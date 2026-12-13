@extends('layouts.app')
@section('title', 'Inventario de sistemas')

@section('content')
<x-page-header title="Inventario de sistemas" subtitle="Entregas de equipo y consumibles por departamento">
    <x-slot:actions><a href="{{ route('admin.inventario.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Registrar entrega</a></x-slot:actions>
</x-page-header>
<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="GET">
            <div class="grow"><label class="form-label">Buscar</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Articulo, serie, IMEI, MAC, persona o clave"></div>
            <x-form.select name="categoria" label="Categoria" :options="$categorias" :selected="request('categoria')" placeholder="Todas" wrapper="" />
            <x-form.select name="sede" label="Sede" :options="$sedes->mapWithKeys(fn ($s) => [$s => $s])->all()" :selected="request('sede')" placeholder="Todas" wrapper="" />
            <x-form.select name="existencia" label="Existencia" :options="['con_stock' => 'Con stock en almacen']" :selected="request('existencia')" placeholder="Todo" wrapper="" />
            <x-form.select name="estado" label="Estado" :options="$estados" :selected="request('estado')" placeholder="Disponibles" wrapper="" />
            <div><label class="form-label">Desde</label><input type="date" class="form-control" name="desde" value="{{ request('desde') }}"></div>
            <div><label class="form-label">Hasta</label><input type="date" class="form-control" name="hasta" value="{{ request('hasta') }}"></div>
            <div><button class="btn btn-light"><i class="bi bi-funnel me-1"></i>Filtrar</button></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>No.</th><th>Articulo</th><th>Categoria</th><th>Cant.</th><th>Stock / entregado</th><th>Responsable</th><th>Departamento / sede</th><th></th></tr></thead>
        <tbody>
        @forelse ($inventarios as $i)
            <tr>
                <td class="tabular">{{ $i->clave_inventario ?? ($i->folio_inventario ?? '-') }}<span class="sub">{{ $i->fecha_entrega?->format('d/m/Y') }}</span></td>
                <td><a href="{{ route('admin.inventario.show', $i) }}" class="fw-semibold">{{ $i->nombre }}</a><span class="sub">{{ trim($i->marca . ' ' . $i->modelo) }} @if($i->numero_serie) - S/N {{ $i->numero_serie }} @endif</span></td>
                <td><x-badge :tone="$i->categoria?->esEquipo() ? 'primary' : 'purple'">{{ $i->categoria?->etiqueta() }}</x-badge>@if($i->estado && $i->estado !== \App\Enums\EstadoInventario::Activo)<span class="sub"><x-badge :tone="$i->estado->tono()">{{ $i->estado->etiqueta() }}</x-badge></span>@endif</td>
                <td class="tabular">{{ $i->cantidad }}</td>
                <td class="tabular">@if($i->stock > 0)<x-badge tone="success">{{ $i->stock }} en stock</x-badge>@else<span class="text-muted">0 en stock</span>@endif<span class="sub">{{ $i->entregado }} entregado(s)</span></td>
                <td>{{ $i->nombre_recibe ?: '-' }}<span class="sub">{{ trim($i->clave_empleado . ' ' . $i->puesto) }}</span></td>
                <td>{{ ucfirst($i->departamento?->nombre ?? ($i->area ?: '-')) }}<span class="sub">{{ trim($i->sede . ($i->ubicacion ? ' · ' . $i->ubicacion : '')) }}</span></td>
                <td class="table-actions">
                    <x-icon-link :href="route('admin.inventario.edit', $i)" icon="bi-pencil" title="Editar" />
                    <x-delete-button :action="route('admin.inventario.destroy', $i)" />
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty icon="bi-box-seam" text="Sin registros de inventario." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$inventarios" />
</div>
@endsection
