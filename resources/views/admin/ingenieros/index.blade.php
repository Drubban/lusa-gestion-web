@extends('layouts.app')
@section('title', 'Ingenieros de sistemas')

@section('content')
<x-page-header title="Ingenieros de sistemas" subtitle="Personal que realiza y firma las revisiones">
    <x-slot:actions><a href="{{ route('admin.ingenieros.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nuevo ingeniero</a></x-slot:actions>
</x-page-header>
<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="GET">
            <div class="grow"><label class="form-label">Buscar</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Nombre, apellido o clave"></div>
            <div><button class="btn btn-light"><i class="bi bi-funnel me-1"></i>Filtrar</button></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Clave</th><th>Nombre</th><th class="text-end">Revisiones de adeudo</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @forelse ($ingenieros as $i)
            <tr>
                <td class="fw-semibold tabular">{{ $i->clave }}</td>
                <td>{{ $i->nombres }} <span class="fw-semibold">{{ $i->apellidos }}</span></td>
                <td class="text-end tabular">{{ $i->revisiones_adeudo_count }}</td>
                <td><x-badge :tone="$i->activo ? 'success' : 'muted'" dot>{{ $i->activo ? 'Activo' : 'Inactivo' }}</x-badge></td>
                <td class="table-actions">
                    <x-icon-link :href="route('admin.ingenieros.edit', $i)" icon="bi-pencil" title="Editar" />
                    <x-delete-button :action="route('admin.ingenieros.destroy', $i)" confirm="Si ya firmo revisiones solo se desactivara. Continuar?" />
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty icon="bi-person-gear" text="Aun no hay ingenieros registrados." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="card-body border-top">{{ $ingenieros->links() }}</div>
</div>
@endsection
