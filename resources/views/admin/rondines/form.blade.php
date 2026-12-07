@extends('layouts.app')
@section('title', $rondin->exists ? 'Editar registro de rondín' : 'Registrar unidad en rondín')

@section('content')
<x-page-header :title="$rondin->exists ? 'Editar registro' : 'Registrar unidad'" subtitle="Marca cómo están los equipos de la unidad. Si no tiene batería, solo activa la opción." :back="route('admin.rondines.index', ['fecha' => $rondin->fecha?->toDateString()])" back-label="Rondines" />

<div class="row"><div class="col-lg-9 col-xl-7">
<form method="POST" enctype="multipart/form-data" action="{{ $rondin->exists ? route('admin.rondines.update', $rondin) : route('admin.rondines.store') }}" class="card" data-rondin-form>
    @csrf @if($rondin->exists) @method('PUT') @endif
    @if ($rondin->exists)<input type="hidden" name="uuid" value="{{ $rondin->uuid }}">@endif
    <div class="card-body">
        <div class="form-section">
            <x-form.select name="unidad_id" label="Unidad" :options="$unidades" :selected="$rondin->unidad?->hashid ?? ($rondin->unidad_id ? \App\Models\Unidad::find($rondin->unidad_id)?->hashid : null)" required
                data-revisadas="{{ json_encode($revisadas) }}" :data-actual="$rondin->unidad?->hashid" />
            <div class="alert alert-warning py-2 small d-none" data-aviso-revisada><i class="bi bi-info-circle me-1"></i>Esta unidad ya tiene registro en esta fecha. Puedes guardarla de nuevo si volviste a revisarla.</div>
            <div class="row">
                <div class="col-6"><x-form.input type="date" name="fecha" label="Fecha" :value="$rondin->fecha?->format('Y-m-d')" :max="today()->toDateString()" required wrapper="mb-0" /></div>
                <div class="col-6"><x-form.input type="time" name="hora" label="Hora" :value="substr((string) $rondin->hora, 0, 5)" required wrapper="mb-0" /></div>
            </div>
        </div>

        <div class="form-section">
            <label class="sin-bateria" for="sin_bateria">
                <input type="hidden" name="sin_bateria" value="0">
                <input type="checkbox" id="sin_bateria" name="sin_bateria" value="1" @checked(old('sin_bateria', $rondin->sin_bateria)) data-sin-bateria>
                <span><i class="bi bi-battery"></i> Unidad sin batería</span>
                <small>No se registra el estado de los equipos.</small>
            </label>

            <div data-equipos>
                @foreach ($equipos as $campo => $etiqueta)
                    @php $actual = old($campo, $rondin->{$campo}?->value); @endphp
                    <fieldset class="equipo-rondin">
                        <legend>{{ $etiqueta }}</legend>
                        <div class="estado-opciones" role="radiogroup" aria-label="{{ $etiqueta }}">
                            @foreach ($estados as $estado)
                                <label class="estado-opcion tone-{{ $estado->tono() }} @if($estado === \App\Enums\EstadoEquipoRondin::NoInstalado) estado-secundario @endif">
                                    <input type="radio" name="{{ $campo }}" value="{{ $estado->value }}" @checked($actual === $estado->value)>
                                    <i class="bi {{ $estado->icono() }}"></i><span>{{ $estado->etiqueta() }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error($campo)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </fieldset>
                @endforeach
            </div>
        </div>

        <div class="form-section">
            <label class="form-label" for="foto">Foto de la unidad <span class="text-muted fw-normal">(opcional)</span></label>
            <input type="file" id="foto" name="foto" accept="image/*" capture="environment" @class(['form-control', 'is-invalid' => $errors->has('foto')]) data-foto-input>
            @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <img alt="" class="rondin-preview d-none mt-2" data-foto-preview>
            @if ($rondin->exists && $rondin->foto)
                <div class="d-flex align-items-center gap-3 mt-2" data-foto-actual>
                    <img src="{{ route('admin.rondines.foto', [$rondin, 'min' => 1]) }}" class="rondin-mini" alt="Foto actual">
                    <div class="form-check"><input type="hidden" name="quitar_foto" value="0"><input class="form-check-input" type="checkbox" name="quitar_foto" value="1" id="quitar_foto"><label class="form-check-label small" for="quitar_foto">Quitar foto actual</label></div>
                </div>
            @endif
            <div class="form-text">La foto se reduce y se le quitan los datos de ubicación al guardarla.</div>
        </div>

        <x-form.textarea name="observaciones" label="Observaciones (opcional)" :value="$rondin->observaciones" rows="2" maxlength="2000" wrapper="mb-0" />
    </div>
    <div class="card-body border-top d-flex flex-wrap gap-2 justify-content-end">
        <a href="{{ route('admin.rondines.index', ['fecha' => $rondin->fecha?->toDateString()]) }}" class="btn btn-light">Cancelar</a>
        @if ($rondin->exists)
            <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Guardar cambios</button>
        @else
            <button class="btn btn-light" name="accion" value="terminar"><i class="bi bi-check2 me-1"></i>Guardar y ver lista</button>
            <button class="btn btn-primary" name="accion" value="siguiente"><i class="bi bi-arrow-right-circle me-1"></i>Guardar y siguiente unidad</button>
        @endif
    </div>
</form>
</div></div>
@endsection
