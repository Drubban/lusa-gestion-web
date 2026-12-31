@extends('layouts.app')
@section('title', $revision->folio)

@section('content')
<x-page-header :title="$revision->folio" subtitle="Revision de adeudo" :back="route('admin.revisiones-adeudo.index')" back-label="Revision de adeudos">
    <x-slot:actions>
        <a href="{{ route('admin.revisiones-adeudo.pdf', $revision) }}" class="btn btn-light"><i class="bi bi-file-earmark-pdf me-1"></i>Documento PDF</a>
        <a href="{{ route('admin.revisiones-adeudo.edit', $revision) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Editar</a>
        <x-delete-button :action="route('admin.revisiones-adeudo.destroy', $revision)" label="Eliminar" />
    </x-slot:actions>
</x-page-header>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3"><div class="card-body">
            <x-dl :items="[
                'Operador' => $revision->operador?->nombre_completo . ' (' . $revision->operador?->clave_operador . ')',
                'Unidad en el adeudo' => $revision->unidad?->etiqueta,
                'Zona' => ucfirst($revision->unidad?->zona?->nombre ?? ''),
                'Fecha del adeudo' => $revision->fecha_adeudo->format('d/m/Y'),
                'Monto que reclama' => '$' . number_format($revision->monto_reclamado, 2),
                'Total ajustado' => $revision->monto_ajustado === null ? 'Sin capturar' : '$' . number_format($revision->monto_ajustado, 2)
                    . ($revision->monto_no_ajustado > 0 ? ' (no se ajustaron $' . number_format($revision->monto_no_ajustado, 2) . ')' : ''),
                'Dejo el ' . config('adeudos.porcentaje_efectivo') . '% en efectivo' => $revision->dejo_80_efectivo ? 'Si' : 'No',
                'Tiene tarea' => $revision->tiene_tarea ? 'Si' : 'No',
                'Tipo de revision' => implode(', ', $revision->tipos_revision),
                'Ingeniero a cargo' => $revision->ingeniero ? $revision->ingeniero->nombre_completo . ' (clave ' . $revision->ingeniero->clave . ')' : null,
                'Fecha de revision' => $revision->fecha_revision->format('d/m/Y') . ' ' . substr((string) $revision->hora_revision, 0, 5),
                'Observaciones' => $revision->observaciones,
                'Capturado por' => $revision->creador?->nombre_visible,
            ]">
                <dt>Dictamen</dt><dd><x-badge :tone="$revision->dictamen->tono()">{{ $revision->dictamen->etiqueta() }}</x-badge></dd>
            </x-dl>
        </div></div>
        <div class="card">
            <div class="card-header">Otras revisiones de este operador</div>
            <ul class="list-group list-group-flush">
                @forelse ($otras as $o)
                    <li class="list-group-item d-flex justify-content-between"><a href="{{ route('admin.revisiones-adeudo.show', $o) }}">{{ $o->folio }} · {{ $o->fecha_revision->format('d/m/Y') }}</a><span>${{ number_format($o->monto_reclamado, 2) }} <x-badge :tone="$o->dictamen->tono()">{{ $o->dictamen->etiqueta() }}</x-badge></span></li>
                @empty
                    <li class="list-group-item text-muted small">Es su primera revision de adeudo.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-5"><div class="card"><div class="card-body">
        <div class="card-title-sm">Firmas</div>
        @foreach (\App\Models\RevisionAdeudo::FIRMAS as $tipo => $etiqueta)
            @php $firma = $revision->firma($tipo); @endphp
            <div class="mb-3 pb-3 border-bottom">
                <div class="small text-muted mb-1">{{ $etiqueta }}</div>
                @if ($firma)
                    <img src="{{ $firma->data_uri }}" class="firma-img" alt="{{ $etiqueta }}">
                    @unless($firma->integridadValida())<div class="small text-danger"><i class="bi bi-shield-exclamation"></i> La firma no coincide con su huella original.</div>@endunless
                @else
                    <span class="text-muted small">Sin firma</span>
                @endif
            </div>
        @endforeach
    </div></div></div>
</div>
@endsection
