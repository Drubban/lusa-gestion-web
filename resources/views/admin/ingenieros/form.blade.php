@extends('layouts.app')
@section('title', $ingeniero->exists ? 'Editar ingeniero' : 'Nuevo ingeniero')

@section('content')
<x-page-header :title="$ingeniero->exists ? 'Editar ' . $ingeniero->nombre_completo : 'Nuevo ingeniero de sistemas'" :back="route('admin.ingenieros.index')" back-label="Ingenieros" />
<div class="row"><div class="col-lg-8 col-xl-6">
<form method="POST" action="{{ $ingeniero->exists ? route('admin.ingenieros.update', $ingeniero) : route('admin.ingenieros.store') }}" class="card" autocomplete="off">
    @csrf @if($ingeniero->exists) @method('PUT') @endif
    <div class="card-body">
        <div class="row">
            <div class="col-sm-6"><x-form.input name="nombres" label="Nombre(s)" :value="$ingeniero->nombres" required maxlength="100" /></div>
            <div class="col-sm-6"><x-form.input name="apellidos" label="Apellidos" :value="$ingeniero->apellidos" required maxlength="100" /></div>
        </div>
        <div class="row">
            <div class="col-sm-4"><x-form.input name="clave" label="Clave de trabajo" :value="$ingeniero->clave" required maxlength="4" minlength="4" pattern="[0-9]{4}" inputmode="numeric" hint="4 digitos." /></div>
        </div>
        <x-form.switch name="activo" label="Activo (aparece al registrar revisiones)" :checked="$ingeniero->activo ?? true" wrapper="mb-0" />
    </div>
    <div class="card-body border-top"><x-form.actions :cancel="route('admin.ingenieros.index')" /></div>
</form>
</div></div>
@endsection
