@extends('layouts.app')
@section('title', $revision->exists ? 'Editar revision de adeudo' : 'Nueva revision de adeudo')

@php
    $siNo = fn (string $campo, ?bool $valor) => ['campo' => $campo, 'actual' => old($campo, $valor === null ? null : ($valor ? '1' : '0'))];
@endphp

@section('content')
<x-page-header :title="$revision->exists ? 'Editar ' . $revision->folio : 'Nueva revision de adeudo'" :back="route('admin.revisiones-adeudo.index')" back-label="Revision de adeudos" />

@if (! $ingenieros)
    <div class="alert alert-warning">Primero registra a los ingenieros de sistemas en <a href="{{ route('admin.ingenieros.create') }}">Ingenieros de sistemas</a>.</div>
@endif

<form method="POST" action="{{ $revision->exists ? route('admin.revisiones-adeudo.update', $revision) : route('admin.revisiones-adeudo.store') }}">
    @csrf @if($revision->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-7"><div class="card"><div class="card-body">
            <div class="form-section">
                <div class="form-section-title">Operador y unidad</div>
                <div data-persona>
                    <div data-persona-operador>
                        <x-form.select name="operador_id" label="Operador" :options="$operadores" :selected="$revision->operador?->hashid" placeholder="Selecciona al operador" required
                            data-historial-url="{{ route('admin.operadores.historial', '__ID__') }}" />
                    </div>
                    <div class="historial-operador d-none" data-historial-panel aria-live="polite">
                        <div class="small fw-semibold mb-2"><i class="bi bi-clock-history me-1"></i>Historial del operador</div>
                        <div class="row g-2">
                            <div class="col-6"><div class="mini-stat"><span data-h="ajustes">-</span><small>Ajustes registrados</small></div></div>
                            <div class="col-6"><div class="mini-stat"><span data-h="revisiones_adeudo">-</span><small>Revisiones de adeudo</small></div></div>
                        </div>
                        <div class="small text-muted mt-2" data-h="detalle"></div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-7"><x-form.select name="unidad_id" label="Unidad que traia en el adeudo" :options="$unidades" :selected="$revision->unidad?->hashid" placeholder="Selecciona la unidad" required /></div>
                    <div class="col-sm-5"><x-form.input type="date" name="fecha_adeudo" label="Fecha del adeudo" :value="$revision->fecha_adeudo?->format('Y-m-d')" required /></div>
                </div>
            </div>
            <div class="form-section">
                <div class="form-section-title">Reclamo</div>
                <div class="row">
                    <div class="col-sm-5"><x-form.input type="number" step="0.01" min="0" name="monto_reclamado" label="Monto que reclama ($)" :value="$revision->monto_reclamado" required /></div>
                    <div class="col-sm-5"><x-form.input type="number" step="0.01" min="0" name="monto_ajustado" label="Total ajustado ($)" :value="$revision->monto_ajustado" hint="Lo que realmente se le ajusto. Dejalo vacio si aun no se define." /></div>
                </div>
                <div class="row">
                    @foreach ([['dejo_80_efectivo', '¿Dejo el ' . config('adeudos.porcentaje_efectivo') . '% en efectivo?', $revision->dejo_80_efectivo], ['tiene_tarea', '¿Tiene tarea?', $revision->tiene_tarea]] as [$campo, $texto, $valor])
                        @php $actual = old($campo, $valor === null ? null : ($valor ? '1' : '0')); @endphp
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">{{ $texto }} <span class="text-danger">*</span></label>
                            <div class="d-flex gap-2">
                                <label class="check-chip"><input type="radio" name="{{ $campo }}" value="1" required @checked($actual === '1')> Si</label>
                                <label class="check-chip"><input type="radio" name="{{ $campo }}" value="0" @checked($actual === '0')> No</label>
                            </div>
                            @error($campo)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="form-section">
                <div class="form-section-title">Revision</div>
                <label class="form-label">Tipo de revision <span class="text-danger">*</span></label>
                <div class="d-flex flex-wrap gap-2 mb-1">
                    <label class="check-chip"><input type="hidden" name="revision_opto" value="0"><input type="checkbox" name="revision_opto" value="1" @checked(old('revision_opto', $revision->revision_opto))> Optocontrol</label>
                    <label class="check-chip"><input type="hidden" name="revision_videos" value="0"><input type="checkbox" name="revision_videos" value="1" @checked(old('revision_videos', $revision->revision_videos))> Videos</label>
                </div>
                @error('revision_videos')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <div class="row mt-3">
                    <div class="col-sm-6"><x-form.select name="ingeniero_id" label="Ingeniero a cargo" :options="$ingenieros" :selected="$revision->ingeniero?->hashid" required /></div>
                    <div class="col-sm-6"><x-form.select name="dictamen" label="Dictamen" :options="$dictamenes" :selected="$revision->dictamen" :placeholder="false" required /></div>
                </div>
                <div class="row">
                    <div class="col-sm-6"><x-form.input type="date" name="fecha_revision" label="Fecha de revision" :value="$revision->fecha_revision?->format('Y-m-d')" required /></div>
                    <div class="col-sm-6"><x-form.input type="time" name="hora_revision" label="Hora" :value="substr((string) $revision->hora_revision, 0, 5)" required /></div>
                </div>
                <x-form.textarea name="observaciones" label="Observaciones de la revision" :value="$revision->observaciones" />
            </div>
        </div></div></div>
        <div class="col-lg-5"><div class="card"><div class="card-body">
            <div class="form-section-title">Firmas</div>
            @foreach (\App\Models\RevisionAdeudo::FIRMAS as $tipo => $etiqueta)
                <x-firma-pad :name="'firmas[' . $tipo . ']'" :label="$etiqueta" :actual="$revision->exists ? $revision->firma($tipo)?->data_uri : null" />
            @endforeach
        </div></div></div>
    </div>
    <div class="mt-3"><x-form.actions :cancel="route('admin.revisiones-adeudo.index')" /></div>
</form>
@endsection
