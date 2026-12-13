@extends('layouts.app')
@section('title', $inventario->exists ? 'Editar entrega' : 'Registrar entrega')

@section('content')
<x-page-header :title="$inventario->exists ? 'Editar entrega' : 'Registrar entrega'" :back="route('admin.inventario.index')" back-label="Inventario"
    subtitle="Un solo formulario para equipo y consumibles: los campos de equipo aparecen segun la categoria." />
<div class="row"><div class="col-xl-9">
<form method="POST" enctype="multipart/form-data" action="{{ $inventario->exists ? route('admin.inventario.update', $inventario) : route('admin.inventario.store') }}" class="card">
    @csrf @if($inventario->exists) @method('PUT') @endif
    <div class="card-body">
        <div class="form-section">
            <div class="form-section-title">Articulo</div>
            <div class="row">
                <div class="col-md-2"><x-form.input type="number" name="folio_inventario" label="No." :value="$inventario->folio_inventario" min="1" hint="Folio del almacen." /></div>
                <div class="col-md-3"><x-form.input name="clave_inventario" label="Clave" :value="$inventario->clave_inventario" maxlength="30" hint="Ej. ALM-0012, TPV-14." /></div>
                <div class="col-md-4"><x-form.select name="categoria" label="Categoria" :options="$categorias" :selected="$inventario->categoria" required data-categoria-select="{{ json_encode($categoriasEquipo) }}" /></div>
                <div class="col-md-3"><x-form.select name="estado" label="Estado" :options="$estados" :selected="$inventario->estado?->value ?? 'activo'" required /></div>
            </div>
            <x-form.input name="nombre" label="Nombre del articulo" :value="$inventario->nombre" required maxlength="100" placeholder="Ej. Laptop, toner, tarjeta SIM" />
            <div class="row">
                <div class="col-md-3"><x-form.input type="number" name="cantidad" label="Cantidad total" :value="$inventario->cantidad" min="1" required /></div>
                <div class="col-md-3"><x-form.input name="unidad_medida" label="Unidad de medida" :value="$inventario->unidad_medida" maxlength="15" placeholder="PZ, MT, JGO" /></div>
                <div class="col-md-3"><x-form.input type="number" name="stock" label="En almacen (stock)" :value="$inventario->stock" min="0" /></div>
                <div class="col-md-3"><x-form.input type="number" name="entregado" label="Colocadas / entregadas" :value="$inventario->entregado" min="0" hint="Vacio = cantidad menos stock." /></div>
            </div>
            <div class="row">
                <div class="col-md-4"><x-form.input name="marca" label="Marca" :value="$inventario->marca" maxlength="100" /></div>
                <div class="col-md-4" data-solo-equipo><x-form.input name="modelo" label="Modelo" :value="$inventario->modelo" maxlength="100" data-requerido="1" /></div>
                <div class="col-md-4" data-solo-equipo><x-form.input name="numero_serie" label="Numero de serie" :value="$inventario->numero_serie" maxlength="100" hint="En celulares basta el IMEI." /></div>
            </div>
            <div class="row">
                <div class="col-md-4"><x-form.input name="imei" label="IMEI" :value="$inventario->imei" maxlength="100" /></div>
                <div class="col-md-4"><x-form.input name="sim" label="SIM" :value="$inventario->sim" maxlength="100" /></div>
                <div class="col-md-4"><x-form.input name="telefono" label="Telefono" :value="$inventario->telefono" maxlength="50" /></div>
            </div>
            <div class="row">
                <div class="col-md-4"><x-form.input name="mac" label="MAC" :value="$inventario->mac" maxlength="50" /></div>
                <div class="col-md-8"><x-form.input name="ubicacion" label="Ubicacion fisica" :value="$inventario->ubicacion" maxlength="150" placeholder="Ej. Pared de herramientas, Bodega caja negra" /></div>
            </div>
            <x-form.textarea name="descripcion" label="Descripcion / datos adicionales" :value="$inventario->descripcion" hint="No guardes contrasenas aqui; usa un gestor de contrasenas." />
        </div>
        <div class="form-section">
            <div class="form-section-title">Entrega</div>
            <div class="row">
                <div class="col-md-4"><x-form.input type="date" name="fecha_entrega" label="Fecha de entrega" :value="$inventario->fecha_entrega?->format('Y-m-d')" /></div>
                <div class="col-md-4"><x-form.select name="departamento_id" label="Departamento" :options="$departamentos" :selected="$inventario->departamento?->hashid" placeholder="Sin departamento" /></div>
                <div class="col-md-4"><x-form.input name="area" label="Area" :value="$inventario->area" maxlength="100" /></div>
            </div>
            <div class="row">
                <div class="col-md-5"><x-form.input name="nombre_recibe" label="Responsable / quien recibe" :value="$inventario->nombre_recibe" maxlength="100" /></div>
                <div class="col-md-3"><x-form.input name="clave_empleado" label="Clave de empleado" :value="$inventario->clave_empleado" maxlength="50" /></div>
                <div class="col-md-4"><x-form.input name="puesto" label="Puesto" :value="$inventario->puesto" maxlength="100" /></div>
            </div>
            <div class="row">
                <div class="col-md-4"><x-form.input name="sede" label="Sede / zona" :value="$inventario->sede" maxlength="100" placeholder="Ej. Zapata, Zona 0" /></div>
                <div class="col-md-8"><x-form.textarea name="observaciones" label="Observaciones" :value="$inventario->observaciones" rows="2" /></div>
            </div>
        </div>
        <div class="form-section">
            <div class="form-section-title">Evidencia</div>
            @if($inventario->imagen_url)<p class="small"><a href="{{ $inventario->imagen_url }}" target="_blank" rel="noopener">Ver archivo actual</a></p>@endif
            <x-form.input type="file" name="imagen" label="Foto o PDF de la responsiva" accept=".jpg,.jpeg,.png,.webp,.pdf" hint="Maximo 5 MB." wrapper="mb-0" />
        </div>
    </div>
    <div class="card-body border-top"><x-form.actions :cancel="route('admin.inventario.index')" /></div>
</form>
</div></div>
@endsection
