@extends('layouts.app')
@section('title', 'Revision de adeudos')

@section('content')
<x-page-header title="Revision de adeudos" subtitle="Reclamos de adeudo de operadores revisados por Sistemas">
    <x-slot:actions><a href="{{ route('admin.revisiones-adeudo.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nueva revision</a></x-slot:actions>
</x-page-header>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Revisiones" :value="number_format($totales->cantidad)" icon="bi-clipboard-check" tone="primary" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Reclamado / ajustado" :value="'$' . number_format($totales->monto, 2) . ' / $' . number_format($totales->ajustado, 2)" icon="bi-cash-coin" tone="accent" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Proceden" :value="number_format($totales->procede ?? 0)" icon="bi-check2-circle" tone="success" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Pendientes" :value="number_format($totales->pendiente ?? 0)" icon="bi-hourglass-split" tone="purple" /></div>
</div>
<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="GET">
            <div class="grow"><label class="form-label">Buscar</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Operador, clave o unidad"></div>
            <x-form.select name="ingeniero" label="Ingeniero" :options="$ingenieros" :selected="request('ingeniero')" placeholder="Todos" wrapper="" />
            <x-form.select name="dictamen" label="Dictamen" :options="$dictamenes" :selected="request('dictamen')" placeholder="Todos" wrapper="" />
            <div><label class="form-label">Desde</label><input type="date" class="form-control" name="desde" value="{{ request('desde') }}"></div>
            <div><label class="form-label">Hasta</label><input type="date" class="form-control" name="hasta" value="{{ request('hasta') }}"></div>
            <div><button class="btn btn-light"><i class="bi bi-funnel me-1"></i>Filtrar</button></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Folio</th><th>Revision</th><th>Operador</th><th>Unidad</th><th class="text-end">Reclama</th><th class="text-end">Ajustado</th><th>80% efectivo</th><th>Tarea</th><th>Revision</th><th>Dictamen</th><th></th></tr></thead>
        <tbody>
        @forelse ($revisiones as $r)
            <tr>
                <td class="fw-semibold"><a href="{{ route('admin.revisiones-adeudo.show', $r) }}">{{ $r->folio }}</a></td>
                <td class="small tabular">{{ $r->fecha_revision->format('d/m/Y') }}<span class="sub">Adeudo: {{ $r->fecha_adeudo->format('d/m/Y') }}</span></td>
                <td>{{ $r->operador?->nombre_completo }}<span class="sub">Clave {{ $r->operador?->clave_operador }}</span></td>
                <td class="fw-semibold">{{ $r->unidad?->numero_economico }}</td>
                <td class="text-end tabular">${{ number_format($r->monto_reclamado, 2) }}</td>
                <td class="text-end tabular">{{ $r->monto_ajustado === null ? '-' : '$' . number_format($r->monto_ajustado, 2) }}</td>
                <td><x-badge :tone="$r->dejo_80_efectivo ? 'success' : 'danger'">{{ $r->dejo_80_efectivo ? 'Si' : 'No' }}</x-badge></td>
                <td><x-badge :tone="$r->tiene_tarea ? 'success' : 'muted'">{{ $r->tiene_tarea ? 'Si' : 'No' }}</x-badge></td>
                <td class="small">{{ implode(', ', $r->tipos_revision) }}</td>
                <td><x-badge :tone="$r->dictamen->tono()">{{ $r->dictamen->etiqueta() }}</x-badge></td>
                <td class="table-actions">
                    <x-icon-link :href="route('admin.revisiones-adeudo.pdf', $r)" icon="bi-file-earmark-pdf" title="PDF" />
                    <x-icon-link :href="route('admin.revisiones-adeudo.edit', $r)" icon="bi-pencil" title="Editar" />
                    <x-delete-button :action="route('admin.revisiones-adeudo.destroy', $r)" />
                </td>
            </tr>
        @empty
            <tr><td colspan="10"><x-empty icon="bi-cash-coin" text="No hay revisiones de adeudo con esos filtros." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="card-body border-top">{{ $revisiones->links() }}</div>
</div>
@endsection
