@extends('layouts.app')
@section('title', 'Importar datos')

@section('content')
<x-page-header title="Importar datos" subtitle="Carga masiva desde CSV (separado por coma o punto y coma, UTF-8)" />

<div class="card mb-3"><div class="card-body small">
    <strong>Orden recomendado:</strong> 1 Unidades, 2 Operadores, 3 Ajustes, 4 Revisiones optocontrol, 5 Actividades generales, 6 Inventario, 7 Tecnologias.
    Puedes volver a subir el mismo archivo: los registros que ya existen se omiten (o se completan) y no se duplican.
    Para un Excel: <em>Archivo &gt; Guardar como &gt; CSV UTF-8</em>.
</div></div>

@if ($errores = session('errores'))
    @if (count($errores))
    <div class="card mb-3"><div class="card-header">Avisos de la importacion <x-badge tone="warning">{{ count($errores) }}</x-badge></div>
        <div class="card-body small" style="max-height:240px;overflow:auto"><ul class="mb-0 ps-3">@foreach ($errores as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    </div>
    @endif
@endif

<div class="row g-3">
    @foreach ([
        ['unidades', '1. Unidades', 'bi-bus-front', 'numero_economico, zona', 'nombre_unidad, activo. Si la zona no existe se crea.'],
        ['operadores', '2. Operadores', 'bi-person-badge', 'clave_operador, nombre_completo', 'numero_economico (asigna unidad), activo'],
        ['ajustes', '3. Ajustes TELPO', 'bi-receipt', 'fecha, monto_total, numero_economico', 'folio, hora, clave_operador, operador, firmado, observaciones, ingeniero, archivo_origen. El operador se busca por clave o por nombre parecido.'],
        ['revisiones', '4. Revisiones optocontrol', 'bi-tools', 'disp, numero_economico, fecha_reporte, problema', 'hora_entrada, hora_salida, ruta, nombre_unidad, solucion, status, tiempo_estancia, responsable'],
        ['actividades', '5. Actividades generales', 'bi-journal-check', 'fecha, area', 'problema, solucion, status (pendiente, en_proceso, concluido), atendio'],
        ['inventario', '6. Inventario', 'bi-box-seam', 'nombre, categoria', 'clave_inventario, estado (activo, usado, danado, baja, desecho), unidad_medida, ubicacion, mac, folio_inventario, descripcion, marca, modelo, numero_serie, imei, sim, telefono, cantidad, stock, entregado, departamento, area, nombre_recibe, clave_empleado, fecha_entrega, puesto, sede, observaciones'],
        ['tecnologias', '7. Tecnologias (Telpos, GPS, radios)', 'bi-cpu', 'tipo', 'codigo, numero_economico (vacio = sin unidad), ubicacion, numero_serie, modelo, fecha_instalacion, activo, observaciones y los campos del tipo. Se actualiza por codigo o IMEI.'],
        ['asignaciones', '8. Operador que trae cada unidad', 'bi-person-check', 'clave_operador, numero_economico', 'nombre_completo (para dar de alta al operador si no existe). Solo cambia las unidades del archivo; las demas se quedan igual.'],
    ] as [$ruta, $titulo, $icono, $req, $opc])
        <div class="col-lg-4">
            <form method="POST" action="{{ route('admin.importar.' . $ruta) }}" enctype="multipart/form-data" class="card h-100">
                @csrf
                <div class="card-body">
                    <span class="stat-icon tone-primary mb-3"><i class="bi {{ $icono }}"></i></span>
                    <h2 class="h5">{{ $titulo }}</h2>
                    <p class="small text-muted mb-1"><strong>Obligatorias:</strong> {{ $req }}</p>
                    <p class="small text-muted"><strong>Opcionales:</strong> {{ $opc }}</p>
                    <input type="file" name="archivo" accept=".csv,.txt" class="form-control" required>
                    @if ($ruta === 'tecnologias')
                        <a href="{{ route('admin.importar.plantilla.tecnologias') }}" class="small d-inline-block mt-2"><i class="bi bi-download me-1"></i>Descargar plantilla</a>
                    @endif
                </div>
                <div class="card-body border-top"><button class="btn btn-primary w-100"><i class="bi bi-upload me-1"></i>Importar</button></div>
            </form>
        </div>
    @endforeach
</div>
@endsection
