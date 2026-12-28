@extends('layouts.app')
@section('title', $credencial->exists ? 'Editar acceso' : 'Nuevo acceso')

@section('content')
<x-page-header :title="$credencial->exists ? 'Editar ' . $credencial->nombre_equipo : 'Nuevo acceso'" :back="route('admin.credenciales.index')" back-label="Gestor de contraseñas" />
@include('admin.credenciales._aviso_llave')

<form method="POST" action="{{ $credencial->exists ? route('admin.credenciales.update', $credencial) : route('admin.credenciales.store') }}" autocomplete="off">
    @csrf @if($credencial->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-7"><div class="card"><div class="card-body">
            <div class="form-section">
                <div class="form-section-title">Acceso</div>
                <div class="row">
                    <div class="col-sm-5"><x-form.select name="tipo" label="Tipo" :options="$tipos" :selected="$credencial->tipo?->value" :placeholder="false" required /></div>
                    <div class="col-sm-7"><x-form.input name="nombre_equipo" label="Nombre del equipo o cuenta" :value="$credencial->nombre_equipo" required maxlength="150" /></div>
                </div>
                <x-form.input name="usuario" label="Usuario o correo" :value="$credencial->usuario" required maxlength="190" autocomplete="off" />
                <div class="mb-3">
                    <label class="form-label" for="contrasena">Contraseña @unless($credencial->exists)<span class="text-danger">*</span>@endunless</label>
                    <div class="input-group">
                        <input type="password" class="form-control @error('contrasena') is-invalid @enderror" id="contrasena" name="contrasena" maxlength="500" autocomplete="new-password" @required(! $credencial->exists) data-password-input>
                        <button type="button" class="btn btn-light" data-password-toggle title="Mostrar u ocultar"><i class="bi bi-eye"></i></button>
                        <button type="button" class="btn btn-light" data-password-generar title="Generar una contraseña segura"><i class="bi bi-magic"></i></button>
                    </div>
                    @error('contrasena')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if ($credencial->exists)<div class="form-text">Dejala vacia para conservar la actual.</div>@endif
                </div>
                <x-form.input name="direccion" label="IP, URL o portal" :value="$credencial->direccion" maxlength="255" />
            </div>
            <div class="form-section">
                <div class="form-section-title">Area y responsable</div>
                <div class="row">
                    <div class="col-sm-6"><x-form.select name="area" label="Area" :options="$areas" :selected="$credencial->area?->value" :placeholder="false" required /></div>
                    <div class="col-sm-6"><x-form.input name="area_detalle" label="Nombre del area (si es Otra)" :value="$credencial->area_detalle" maxlength="100" /></div>
                </div>
                <x-form.input name="pertenece_a" label="¿A quien pertenece?" :value="$credencial->pertenece_a" maxlength="150" />
                <div class="row">
                    <div class="col-sm-4"><x-form.input name="responsable_clave" label="Clave del responsable" :value="$credencial->responsable_clave" maxlength="20" /></div>
                    <div class="col-sm-8"><x-form.input name="responsable_nombre" label="Nombre del responsable del equipo" :value="$credencial->responsable_nombre" maxlength="150" /></div>
                </div>
            </div>
        </div></div></div>
        <div class="col-lg-5">
            <div class="card mb-3"><div class="card-body">
                <div class="form-section-title">Inventario</div>
                <x-form.input name="numero_serie" label="Numero de serie" :value="$credencial->numero_serie" maxlength="100"
                    data-serie-url="{{ route('admin.credenciales.serie') }}" hint="Si existe en inventario se liga; si no, al guardar se da de alta." />
                <div class="small" data-serie-resultado aria-live="polite">
                    @if ($credencial->inventario)
                        <span class="text-success"><i class="bi bi-check-circle me-1"></i>Ligado a <a href="{{ route('admin.inventario.show', $credencial->inventario) }}">{{ $credencial->inventario->clave_inventario }} - {{ $credencial->inventario->nombre }}</a></span>
                    @endif
                </div>
            </div></div>
            <div class="card"><div class="card-body">
                <div class="form-section-title">Notas privadas</div>
                <x-form.textarea name="notas" label="Notas (se guardan cifradas)" rows="4" hint="Claves de recuperacion, PIN, puertos, etc." />
                @if ($credencial->exists && $credencial->notas_cifradas)
                    <div class="form-text mt-n2 mb-2">Ya tiene notas guardadas. Escribe aqui solo si quieres reemplazarlas.</div>
                    <x-form.switch name="borrar_notas" label="Borrar las notas guardadas" wrapper="mb-0" />
                @endif
            </div></div>
        </div>
    </div>
    <div class="mt-3"><x-form.actions :cancel="route('admin.credenciales.index')" /></div>
</form>
@endsection
