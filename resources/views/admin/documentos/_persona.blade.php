{{--
    Persona del documento, independiente de la unidad.
    Parametros: $documento (o modelo con operador/persona_*), $operadores, $historial (bool: mostrar ajustes y adeudos)
--}}
@php
    $tipoActual = old('persona_tipo', ($documento->persona_tipo ?? \App\Enums\TipoPersonaDocumento::Operador)->value ?? 'operador');
    $historial = $historial ?? false;
@endphp
<div data-persona>
    <label class="form-label">¿Quien es? <span class="text-danger">*</span></label>
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach (\App\Enums\TipoPersonaDocumento::cases() as $tipo)
            <label class="check-chip"><input type="radio" name="persona_tipo" value="{{ $tipo->value }}" data-persona-tipo @checked($tipoActual === $tipo->value)> {{ $tipo->etiqueta() }}</label>
        @endforeach
    </div>
    <div data-persona-operador>
        <x-form.select name="operador_id" label="Operador" :options="$operadores" :selected="$documento->operador?->hashid" placeholder="Selecciona al operador"
            data-historial-url="{{ $historial ? route('admin.operadores.historial', '__ID__') : '' }}"
            hint="Se elige aparte de la unidad: puede traerla un operador distinto al asignado." />
    </div>
    <div data-persona-otro class="d-none">
        <div class="row">
            <div class="col-sm-8"><x-form.input name="persona_nombre" label="Nombre completo" :value="$documento->persona_nombre" maxlength="150" /></div>
            <div class="col-sm-4"><x-form.input name="persona_clave" label="Clave" :value="$documento->persona_clave" maxlength="20" /></div>
        </div>
        <p class="form-text mt-n2" data-persona-nota-nuevo>Con clave, el operador de nuevo ingreso se da de alta en el catalogo de operadores.</p>
    </div>
    @if ($historial)
        <div class="historial-operador d-none" data-historial-panel aria-live="polite">
            <div class="small fw-semibold mb-2"><i class="bi bi-clock-history me-1"></i>Historial del operador</div>
            <div class="row g-2">
                <div class="col-6"><div class="mini-stat"><span data-h="ajustes">-</span><small>Ajustes registrados</small></div></div>
                <div class="col-6"><div class="mini-stat"><span data-h="revisiones_adeudo">-</span><small>Revisiones de adeudo</small></div></div>
            </div>
            <div class="small text-muted mt-2" data-h="detalle"></div>
        </div>
    @endif
</div>
