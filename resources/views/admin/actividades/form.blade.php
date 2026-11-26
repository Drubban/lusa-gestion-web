@extends('layouts.app')
@section('title', $actividad->exists ? 'Editar actividad' : 'Nueva actividad')

@section('content')
<x-page-header :title="$actividad->exists ? 'Editar actividad' : 'Nueva actividad'" :back="route('admin.actividades-generales.index')" back-label="Actividades generales" />
<div class="row"><div class="col-lg-8 col-xl-7">
<form method="POST" action="{{ $actividad->exists ? route('admin.actividades-generales.update', $actividad) : route('admin.actividades-generales.store') }}" class="card">
    @csrf @if($actividad->exists) @method('PUT') @endif
    <div class="card-body">
        <div class="row">
            <div class="col-sm-4"><x-form.input type="date" name="fecha" label="Fecha" :value="$actividad->fecha?->format('Y-m-d')" required /></div>
            <div class="col-sm-8"><x-form.input name="area" label="Area" :value="$actividad->area" required maxlength="150" list="areas-sugeridas" placeholder="Ej. Taller, Tabulacion, Sistemas" /></div>
        </div>
        <datalist id="areas-sugeridas">@foreach ($areas as $area)<option value="{{ $area }}">@endforeach</datalist>
        <x-form.textarea name="problema" label="Problema o actividad" :value="$actividad->problema" rows="3" maxlength="3000" />
        <x-form.textarea name="solucion" label="Solucion" :value="$actividad->solucion" rows="3" maxlength="3000" />
        <div class="row">
            <div class="col-sm-6"><x-form.select name="status" label="Estado" :options="$estados" :selected="$actividad->status?->value" required /></div>
            <div class="col-sm-6"><x-form.input name="atendio" label="Atendio" :value="$actividad->atendio" maxlength="255" placeholder="Ej. Eduardo, José Luis" /></div>
        </div>
    </div>
    <div class="card-body border-top"><x-form.actions :cancel="route('admin.actividades-generales.index')" /></div>
</form>
</div></div>
@endsection
