@extends('layouts.app')
@section('title', $ajuste->exists ? 'Editar ajuste' : 'Nuevo ajuste')

@section('content')
<x-page-header :title="$ajuste->exists ? 'Editar ajuste ' . $ajuste->folio_visible : 'Nuevo ajuste'" :back="route('admin.ajustes.index')" back-label="Ajustes" />
<div class="row"><div class="col-lg-8 col-xl-6">
<form method="POST" action="{{ $ajuste->exists ? route('admin.ajustes.update', $ajuste) : route('admin.ajustes.store') }}" class="card" enctype="multipart/form-data">
    @csrf @if($ajuste->exists) @method('PUT') @endif
    <div class="card-body">
        <div class="row">
            <div class="col-sm-6"><x-form.input name="folio" label="Folio" :value="$ajuste->folio" maxlength="50" hint="Dejalo vacio si el formato no trae folio." /></div>
            <div class="col-sm-6"><x-form.input type="number" step="0.01" min="0" name="monto_total" label="Monto total" :value="$ajuste->monto_total" required /></div>
        </div>
        <div class="row">
            <div class="col-sm-6"><x-form.input type="date" name="fecha" label="Fecha" :value="$ajuste->fecha?->format('Y-m-d')" required /></div>
            <div class="col-sm-6"><x-form.input type="time" name="hora" label="Hora" :value="substr((string) $ajuste->hora, 0, 5)" required /></div>
        </div>
        <x-form.select name="operador_id" label="Operador" :options="$operadores" :selected="$ajuste->operador?->hashid" required hint="La clave se toma del catalogo de operadores." />
        <x-form.select name="unidad_id" label="Unidad" :options="$unidades" :selected="$ajuste->unidad?->hashid" required />
        <x-form.select name="zona_id" label="Zona" :options="$zonas" :selected="$ajuste->zona?->hashid" placeholder="La de la unidad" />
        <x-form.input name="ingeniero" label="Ingeniero que autoriza" :value="$ajuste->ingeniero" maxlength="150" />
        <x-form.textarea name="observaciones" label="Observaciones" :value="$ajuste->observaciones" rows="2" maxlength="3000" />
        <x-form.input type="file" name="documento_pdf" label="Formato firmado (PDF)" accept="application/pdf"
            :hint="$ajuste->documento ? 'Ya tiene un PDF; si subes otro lo reemplaza. Maximo 10 MB.' : 'Opcional. Maximo 10 MB.'" />
        <x-form.switch name="firmado" label="Ajuste firmado" :checked="$ajuste->firmado" wrapper="mb-0" />
    </div>
    <div class="card-body border-top"><x-form.actions :cancel="route('admin.ajustes.index')" /></div>
</form>
</div></div>
@endsection
