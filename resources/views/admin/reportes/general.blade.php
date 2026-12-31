@extends('layouts.base')
@section('title', 'Reporte general')

@php
    $n = fn ($v) => $v === null ? '-' : number_format((float) $v);
    $dinero = fn ($v) => $v === null ? '-' : '$' . number_format((float) $v, 2);
    $tonos = ['success' => '#2e9e6a', 'accent' => '#e8a814', 'warning' => '#e8a814', 'danger' => '#c94a4a', 'primary' => '#1d5fad', 'purple' => '#6e4fb8', 'muted' => '#c3cad6'];
    $numero = 0;
    $chart = fn (array $cfg) => json_encode($cfg);
@endphp

@section('body')
<div class="reporte{{ $detallado ? ' reporte-detallado' : '' }}" data-modo-reporte>

    {{-- Barra de opciones (no se imprime) --}}
    <div class="reporte-barra no-print">
        <form method="GET" class="reporte-form">
            <div class="d-flex flex-wrap align-items-end gap-2">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Volver</a>
                <div><label class="form-label small mb-1">Desde</label><input type="date" class="form-control" name="desde" value="{{ $desde->toDateString() }}"></div>
                <div><label class="form-label small mb-1">Hasta</label><input type="date" class="form-control" name="hasta" value="{{ $hasta->toDateString() }}"></div>
                <button class="btn btn-light"><i class="bi bi-arrow-repeat me-1"></i>Actualizar</button>
                <button type="button" class="btn btn-primary ms-auto" data-imprimir><i class="bi bi-printer me-1"></i>Imprimir / Guardar PDF</button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <span class="small text-muted">Periodo:</span>
                @foreach ($presets as $texto => [$d, $h])
                    <a class="chip-link" href="{{ route('admin.reportes.general', ['desde' => $d->toDateString(), 'hasta' => $h->toDateString(), 'secciones' => $secciones, 'zonas' => ($zonas->isEmpty() ? $todasZonas : $zonas)->map->hashid->values()->all(), 'ingeniero' => $ingeniero?->hashid] + ($detallado ? ['detallado' => 1, 'listas' => $listas] : [])) }}">{{ $texto }}</a>
                @endforeach
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <span class="small text-muted">Zonas:</span>
                @foreach ($todasZonas as $z)
                    <label class="check-chip"><input type="checkbox" name="zonas[]" value="{{ $z->hashid }}" @checked($zonas->isEmpty() || $zonas->contains('id', $z->id))> {{ ucwords($z->nombre) }}</label>
                @endforeach
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <span class="small text-muted">Tipo:</span>
                <label class="check-chip check-chip-fuerte"><input type="checkbox" name="detallado" value="1" @checked($detallado) data-autosubmit> Reporte detallado (listas completas)</label>
                <span class="small text-muted">{{ $detallado ? 'Muestra cada registro en tablas.' : 'Sin marcar: resumen con graficas.' }}</span>
            </div>
            @if ($detallado)
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="small text-muted">Listas:</span>
                    @foreach ($listasDisponibles as $clave => $titulo)
                        <label class="check-chip"><input type="checkbox" name="listas[]" value="{{ $clave }}" @checked(in_array($clave, $listas, true))> {{ $titulo }}</label>
                    @endforeach
                </div>
                @foreach ($secciones as $clave)<input type="hidden" name="secciones[]" value="{{ $clave }}">@endforeach
            @else
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="small text-muted">Incluir:</span>
                    @foreach ($todas as $clave => $titulo)
                        <label class="check-chip"><input type="checkbox" name="secciones[]" value="{{ $clave }}" @checked(in_array($clave, $secciones, true))> {{ $titulo }}</label>
                    @endforeach
                </div>
                @foreach ($listas as $clave)<input type="hidden" name="listas[]" value="{{ $clave }}">@endforeach
            @endif
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <span class="small text-muted">Firma el reporte:</span>
                <select name="ingeniero" class="form-select form-select-sm w-auto" data-autosubmit>
                    <option value="">{{ config('rondines.responsable') }} (por defecto)</option>
                    @foreach ($ingenieros as $hash => $etiqueta)
                        <option value="{{ $hash }}" @selected($ingeniero?->hashid === $hash)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                @if (! $ingenieros)<span class="small text-muted">Da de alta ingenieros en Catalogos &gt; Ingenieros de sistemas.</span>@endif
            </div>
            <p class="small text-muted mt-2 mb-0">Para PDF: en la ventana de impresion elige "Guardar como PDF", tamaño Carta y activa "Graficos de fondo".</p>
        </form>
        <div class="reporte-firma-opciones mt-3" data-reporte-firma>
            <div class="row g-3 align-items-start">
                <div class="col-md-4">
                    <label class="form-label small mb-1">Nombre y firma en el reporte</label>
                    <div class="d-flex flex-wrap gap-2">
                        <label class="check-chip"><input type="radio" name="modo_firma" value="ninguna" checked> Sin nombre ni firma</label>
                        <label class="check-chip"><input type="radio" name="modo_firma" value="pantalla"> Firmar en pantalla</label>
                        <label class="check-chip"><input type="radio" name="modo_firma" value="mano"> Dejar linea para firmar a mano</label>
                    </div>
                    <p class="small text-muted mt-2 mb-0">La firma solo se usa para imprimir; no se guarda en el sistema.</p>
                </div>
                <div class="col-md-8" data-firma-pad>
                    <x-firma-pad name="firma_reporte" label="Firma del ingeniero" />
                    <div class="text-danger small d-none mt-n2" data-firma-aviso><i class="bi bi-exclamation-circle me-1"></i>Firma en el recuadro antes de imprimir, o elige "Dejar linea para firmar a mano".</div>
                </div>
            </div>
        </div>
    </div>

    <div class="reporte-hoja">
        {{-- Portada --}}
        <header class="rep-portada">
            <div>
                <div class="rep-marca">LUSA</div>
                <div class="rep-franja"></div>
            </div>
            <div class="text-end">
                <h1>Reporte {{ $detallado ? 'detallado' : 'general' }} del Departamento de Sistemas</h1>
                <div class="rep-periodo">Periodo: {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</div>
                <div class="rep-periodo">Zonas: {{ $zonasTexto }}</div>
                <div class="rep-meta">Generado el {{ now()->format('d/m/Y H:i') }}<span data-rep-elaboro> · Elaboro: {{ $elaboro }}</span></div>
            </div>
        </header>

        <section class="rep-kpis">
            @foreach ([
                ['Unidades activas', $n($resumen['unidades']), 'bi-bus-front'],
                ['Unidades con operador', $n($resumen['unidades_con_operador']), 'bi-person-check'],
                [$zonas->isEmpty() ? 'Operadores activos' : 'Operadores con unidad', $n($resumen['operadores']), 'bi-person-badge'],
                ['Equipos instalados', $n($resumen['tecnologias']), 'bi-cpu'],
                ['Mantenimientos', $n($resumen['mantenimientos']), 'bi-wrench'],
                ['Revisiones optocontrol', $n($resumen['revisiones']), 'bi-tools'],
                ['Ajustes', $n($resumen['ajustes']), 'bi-receipt'],
                ['Monto de ajustes', $dinero($resumen['ajustes_monto']), 'bi-cash-stack'],
                ['Actividades generales', $n($resumen['actividades']), 'bi-journal-check'],
                ['Articulos en inventario', $n($resumen['inventario']), 'bi-box-seam'],
            ] as [$etiqueta, $valor, $icono])
                <div class="rep-kpi"><i class="bi {{ $icono }}"></i><strong>{{ $valor }}</strong><span>{{ $etiqueta }}</span></div>
            @endforeach
        </section>
        @if ($resumen['revisiones_abiertas'])
            <p class="rep-nota">Hay {{ $n($resumen['revisiones_abiertas']) }} revisiones de optocontrol abiertas (pendientes o en proceso) a la fecha.</p>
        @endif

        {{-- Reporte detallado: una tabla por lista --}}
        @foreach ($detalle as $clave => $lista)
            @php $numero++; @endphp
            <section class="rep-seccion rep-detalle">
                <h2><span>{{ $numero }}</span>{{ $lista['titulo'] }}<small>{{ number_format($lista['total']) }} {{ $lista['total'] === 1 ? 'registro' : 'registros' }}@if ($zonas->isNotEmpty() && in_array($clave, ['inventario', 'credenciales', 'actividades'], true)) · general, no depende de la zona @endif</small></h2>
                @if (isset($lista['error']))
                    <p class="rep-nota">{{ $lista['error'] }}</p>
                @else
                    @if ($lista['nota'])<p class="rep-nota">{{ $lista['nota'] }}</p>@endif
                    @if ($lista['filas'])
                        <table class="rep-tabla rep-tabla-detalle">
                            <thead><tr><th>#</th>@foreach ($lista['columnas'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
                            <tbody>
                            @foreach ($lista['filas'] as $i => $fila)
                                <tr><td class="text-muted">{{ $i + 1 }}</td>@foreach ($fila as $celda)<td>{{ $celda }}</td>@endforeach</tr>
                            @endforeach
                            </tbody>
                        </table>
                    @elseif (! $lista['nota'])
                        <p class="rep-nota">Sin registros{{ in_array($clave, ['inventario', 'credenciales', 'unidades'], true) ? '' : ' en el periodo' }}.</p>
                    @endif
                @endif
            </section>
        @endforeach

        @foreach ($detallado ? [] : $secciones as $clave)
            @php $d = $datos[$clave] ?? null; $numero++; @endphp
            @continue(! $d)
            <section class="rep-seccion">
                <h2><span>{{ $numero }}</span>{{ $todas[$clave] }}@if ($zonas->isNotEmpty() && in_array($clave, ['inventario', 'actividades'], true))<small>General, no depende de la zona</small>@endif</h2>
                @if (isset($d['error']))
                    <p class="rep-nota">{{ $d['error'] }}</p>
                    @continue
                @endif

                @switch($clave)
                    @case('unidades')
                        <div class="rep-mini">
                            <div><strong>{{ $n($d['total']) }}</strong><span>Unidades activas</span></div>
                            <div><strong>{{ $n($d['con_operador']) }}</strong><span>Con operador asignado</span></div>
                            <div><strong>{{ $n($d['sin_operador']) }}</strong><span>Sin operador</span></div>
                            <div><strong>{{ $n($d['operadores']) }}</strong><span>{{ $zonas->isEmpty() ? 'Operadores activos' : 'Operadores con unidad' }}</span></div>
                            @if ($d['operadores_sin_unidad'] !== null)<div><strong>{{ $n($d['operadores_sin_unidad']) }}</strong><span>Operadores sin unidad</span></div>@endif
                        </div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Unidades por zona</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'labels' => $d['por_zona']->pluck('zona'), 'datasets' => [
                                    ['label' => 'Con operador', 'data' => $d['por_zona']->pluck('con_operador'), 'color' => 'blue'],
                                    ['label' => 'Total', 'data' => $d['por_zona']->pluck('total'), 'color' => 'muted'],
                                ]]) }}"></canvas></div></div>
                            <div class="rep-card"><h3>Asignacion de operadores</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'doughnut', 'labels' => ['Con operador', 'Sin operador'], 'data' => [$d['con_operador'], $d['sin_operador']], 'colors' => ['#1d5fad', '#c3cad6']]) }}"></canvas></div></div>
                        </div>
                        <table class="rep-tabla"><thead><tr><th>Zona</th><th class="text-end">Unidades</th><th class="text-end">Con operador</th><th class="text-end">% cubierto</th></tr></thead><tbody>
                            @foreach ($d['por_zona'] as $z)
                                <tr><td>{{ $z['zona'] }}</td><td class="text-end">{{ $z['total'] }}</td><td class="text-end">{{ $z['con_operador'] }}</td><td class="text-end">{{ $z['total'] ? round($z['con_operador'] * 100 / $z['total']) : 0 }}%</td></tr>
                            @endforeach
                        </tbody></table>
                        @break

                    @case('tecnologias')
                        <div class="rep-mini">
                            @foreach ($d['tipos'] as $t)
                                <div><strong>{{ $t['cobertura'] }}%</strong><span>Unidades con {{ $t['tipo'] }}</span></div>
                            @endforeach
                            <div><strong>{{ $n($d['sin_equipo']) }}</strong><span>Unidades sin ningun equipo</span></div>
                        </div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Equipos por tipo</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'labels' => $d['tipos']->pluck('tipo'), 'datasets' => [
                                    ['label' => 'Instalados', 'data' => $d['tipos']->pluck('instaladas'), 'color' => 'blue'],
                                    ['label' => 'En almacen / sin unidad' . ($zonas->isNotEmpty() ? ' (general)' : ''), 'data' => $d['tipos']->pluck('sin_unidad'), 'color' => 'gold'],
                                    ['label' => 'Retirados' . ($zonas->isNotEmpty() ? ' (general)' : ''), 'data' => $d['tipos']->pluck('retiradas'), 'color' => 'red'],
                                ]]) }}"></canvas></div></div>
                            <div class="rep-card"><h3>Cobertura en unidades activas (%)</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'horizontal' => true, 'color' => 'green', 'max100' => true, 'labels' => $d['tipos']->pluck('tipo'), 'data' => $d['tipos']->pluck('cobertura')]) }}"></canvas></div></div>
                        </div>
                        @break

                    @case('mantenimiento')
                        <div class="rep-mini">
                            <div><strong>{{ $n($d['total_mantenimientos']) }}</strong><span>Mantenimientos en el periodo</span></div>
                            <div><strong>{{ $n($d['total_capacitaciones']) }}</strong><span>Capacitaciones en el periodo</span></div>
                            <div><strong>{{ $n($d['agendamientos_vencidos']) }}</strong><span>Agendamientos vencidos hoy</span></div>
                        </div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Estado de mantenimiento de las unidades (hoy)</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'legend' => false, 'labels' => $d['semaforo']->pluck('etiqueta'), 'datasets' => [
                                    ['label' => 'Unidades', 'data' => $d['semaforo']->pluck('total'), 'colors' => $d['semaforo']->map(fn ($s) => $tonos[$s['tono']] ?? '#1d5fad')],
                                ]]) }}"></canvas></div></div>
                            <div class="rep-card"><h3>Mantenimientos y capacitaciones por mes</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'labels' => $d['documentos_mes']->pluck('etiqueta'), 'datasets' => [
                                    ['label' => 'Mantenimientos', 'data' => $d['documentos_mes']->pluck('total'), 'color' => 'blue'],
                                    ['label' => 'Capacitaciones', 'data' => $d['capacitaciones_mes']->pluck('total'), 'color' => 'gold'],
                                ]]) }}"></canvas></div></div>
                        </div>
                        <table class="rep-tabla"><thead><tr><th>Agendamientos del periodo</th>@foreach ($d['agendamientos'] as $a)<th class="text-end">{{ $a['etiqueta'] }}</th>@endforeach</tr></thead><tbody>
                            <tr><td>Cantidad</td>@foreach ($d['agendamientos'] as $a)<td class="text-end">{{ $a['total'] }}</td>@endforeach</tr>
                        </tbody></table>
                        @break

                    @case('revisiones')
                        <div class="rep-mini">
                            <div><strong>{{ $n($d['total']) }}</strong><span>Revisiones en el periodo</span></div>
                            <div><strong>{{ $d['resueltas_pct'] }}%</strong><span>Resueltas</span></div>
                            <div><strong>{{ $n($d['abiertas']) }}</strong><span>Abiertas hoy</span></div>
                            <div><strong>{{ $d['horas_promedio'] }} h</strong><span>Estancia promedio</span></div>
                        </div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Por estatus</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'doughnut', 'labels' => $d['por_estado']->pluck('etiqueta'), 'data' => $d['por_estado']->pluck('total')]) }}"></canvas></div></div>
                            <div class="rep-card"><h3>Por dispositivo</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'horizontal' => true, 'color' => 'purple', 'labels' => $d['por_dispositivo']->pluck('etiqueta'), 'data' => $d['por_dispositivo']->pluck('total')]) }}"></canvas></div></div>
                        </div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Revisiones por mes</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'line', 'color' => 'blue', 'labels' => $d['por_mes']->pluck('etiqueta'), 'data' => $d['por_mes']->pluck('total')]) }}"></canvas></div></div>
                            <div class="rep-card"><h3>Unidades con mas revisiones</h3>
                                <table class="rep-tabla"><tbody>
                                    @foreach ($d['unidades_top'] as $u)<tr><td>Unidad {{ $u->numero_economico }}</td><td class="text-end">{{ $u->total }}</td></tr>@endforeach
                                </tbody></table></div>
                        </div>
                        @break

                    @case('rondines')
                        @if (! $d['total'])
                            <p class="rep-nota">No hay rondines registrados en el periodo.</p>
                        @else
                            <div class="rep-mini">
                                <div><strong>{{ $n($d['total']) }}</strong><span>Revisiones de unidad</span></div>
                                <div><strong>{{ $n($d['unidades']) }}</strong><span>Unidades distintas</span></div>
                                <div><strong>{{ $n($d['noches']) }}</strong><span>Noches con rondin</span></div>
                                <div><strong>{{ $n($d['sin_bateria']) }}</strong><span>Sin bateria</span></div>
                            </div>
                            <div class="rep-card"><h3>Estado de los equipos revisados</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'labels' => collect($d['equipos'])->pluck('equipo'), 'datasets' => [
                                    ['label' => $d['estados']['encendido'], 'data' => collect($d['equipos'])->pluck('encendido'), 'color' => 'green'],
                                    ['label' => $d['estados']['apagado'], 'data' => collect($d['equipos'])->pluck('apagado'), 'color' => 'red'],
                                    ['label' => $d['estados']['revision'], 'data' => collect($d['equipos'])->pluck('revision'), 'color' => 'gold'],
                                    ['label' => $d['estados']['no_instalado'], 'data' => collect($d['equipos'])->pluck('no_instalado'), 'color' => 'muted'],
                                ]]) }}"></canvas></div></div>
                        @endif
                        @break

                    @case('ajustes')
                        @php $k = $d['kpis']; @endphp
                        <div class="rep-mini">
                            <div><strong>{{ $n($k['total']) }}</strong><span>Ajustes</span></div>
                            <div><strong>{{ $dinero($k['monto']) }}</strong><span>Monto total</span></div>
                            <div><strong>{{ $dinero($k['promedio']) }}</strong><span>Promedio por ajuste</span></div>
                            <div><strong>{{ $n($k['operadores']) }}</strong><span>Operadores con ajuste</span></div>
                            <div><strong>{{ $k['dia_frecuente'] ?? '-' }}</strong><span>Dia mas frecuente</span></div>
                        </div>
                        <div class="rep-card"><h3>Ajustes y monto por mes</h3><div class="rep-chart">
                            <canvas data-chart="{{ $chart(['type' => 'bar', 'labels' => $d['por_mes']->pluck('etiqueta'), 'datasets' => [
                                ['label' => 'Ajustes', 'data' => $d['por_mes']->pluck('total'), 'color' => 'blue'],
                                ['label' => 'Monto ($)', 'data' => $d['por_mes']->pluck('monto'), 'type' => 'line', 'color' => 'gold', 'axis' => 'y2', 'money' => true],
                            ]]) }}"></canvas></div></div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Por zona</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'doughnut', 'labels' => $d['por_zona']->pluck('etiqueta'), 'data' => $d['por_zona']->pluck('total')]) }}"></canvas></div></div>
                            <div class="rep-card"><h3>Por dia de la semana</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'color' => 'purple', 'labels' => $d['por_dia']->pluck('etiqueta'), 'data' => $d['por_dia']->pluck('total')]) }}"></canvas></div></div>
                        </div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Operadores con mas ajustes</h3>
                                <table class="rep-tabla"><thead><tr><th>Operador</th><th class="text-end">Ajustes</th><th class="text-end">Monto</th></tr></thead><tbody>
                                    @foreach ($d['operadores'] as $o)<tr><td>{{ $o['clave_operador'] }} · {{ $o['etiqueta'] }}</td><td class="text-end">{{ $o['total'] }}</td><td class="text-end">{{ $dinero($o['monto']) }}</td></tr>@endforeach
                                </tbody></table></div>
                            <div class="rep-card"><h3>Unidades con mas ajustes</h3>
                                <table class="rep-tabla"><thead><tr><th>Unidad</th><th class="text-end">Ajustes</th><th class="text-end">Monto</th></tr></thead><tbody>
                                    @foreach ($d['unidades'] as $u)<tr><td>{{ $u['etiqueta'] }}</td><td class="text-end">{{ $u['total'] }}</td><td class="text-end">{{ $dinero($u['monto']) }}</td></tr>@endforeach
                                </tbody></table></div>
                        </div>
                        @break

                    @case('adeudos')
                        @if (! $d['total'])
                            <p class="rep-nota">No hay revisiones de adeudo en el periodo.</p>
                        @else
                            <div class="rep-mini">
                                <div><strong>{{ $n($d['total']) }}</strong><span>Revisiones</span></div>
                                <div><strong>{{ $dinero($d['monto']) }}</strong><span>Monto reclamado</span></div>
                                <div><strong>{{ $dinero($d['ajustado'] ?? 0) }}</strong><span>Total ajustado</span></div>
                                <div><strong>{{ $n($d['dejo_80']) }}</strong><span>Dejaron el 80% en efectivo</span></div>
                                @foreach ($d['dictamen'] as $x)<div><strong>{{ $x['total'] }}</strong><span>{{ $x['etiqueta'] }}</span></div>@endforeach
                            </div>
                        @endif
                        @break

                    @case('inventario')
                        <div class="rep-mini">
                            <div><strong>{{ $n($d['registros']) }}</strong><span>Articulos vigentes</span></div>
                            <div><strong>{{ $n($d['piezas']) }}</strong><span>Piezas</span></div>
                            <div><strong>{{ $n($d['stock']) }}</strong><span>En stock</span></div>
                            <div><strong>{{ $n($d['entregado']) }}</strong><span>Entregadas / colocadas</span></div>
                            <div><strong>{{ $n($d['entregas_periodo']) }}</strong><span>Entregas en el periodo</span></div>
                        </div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Articulos por categoria</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'horizontal' => true, 'color' => 'blue', 'labels' => $d['por_categoria']->pluck('etiqueta'), 'data' => $d['por_categoria']->pluck('registros')]) }}"></canvas></div></div>
                            <div class="rep-card"><h3>Por estado</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'doughnut', 'labels' => $d['por_estado']->pluck('etiqueta'), 'data' => $d['por_estado']->pluck('total'), 'colors' => ['#2e9e6a', '#3a8fd9', '#e8a814', '#c94a4a', '#7a8496']]) }}"></canvas></div></div>
                        </div>
                        <table class="rep-tabla"><thead><tr><th>Categoria</th><th class="text-end">Articulos</th><th class="text-end">Piezas</th><th class="text-end">Stock</th><th class="text-end">Entregado</th></tr></thead><tbody>
                            @foreach ($d['por_categoria'] as $c)<tr><td>{{ $c['etiqueta'] }}</td><td class="text-end">{{ $c['registros'] }}</td><td class="text-end">{{ $c['piezas'] }}</td><td class="text-end">{{ $c['stock'] }}</td><td class="text-end">{{ $c['entregado'] }}</td></tr>@endforeach
                        </tbody></table>
                        @break

                    @case('actividades')
                        <div class="rep-mini">
                            <div><strong>{{ $n($d['total']) }}</strong><span>Actividades en el periodo</span></div>
                            <div><strong>{{ $d['concluidas_pct'] }}%</strong><span>Concluidas</span></div>
                            @foreach ($d['por_estado'] as $e)<div><strong>{{ $e['total'] }}</strong><span>{{ $e['etiqueta'] }}</span></div>@endforeach
                        </div>
                        <div class="rep-grid">
                            <div class="rep-card"><h3>Actividades por mes</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'color' => 'green', 'labels' => $d['por_mes']->pluck('etiqueta'), 'data' => $d['por_mes']->pluck('total')]) }}"></canvas></div></div>
                            <div class="rep-card"><h3>Areas con mas actividades</h3><div class="rep-chart">
                                <canvas data-chart="{{ $chart(['type' => 'bar', 'horizontal' => true, 'color' => 'sky', 'labels' => $d['por_area']->keys()->map(fn ($a) => \Illuminate\Support\Str::limit($a, 28)), 'data' => $d['por_area']->values()]) }}"></canvas></div></div>
                        </div>
                        @break
                @endswitch
            </section>
        @endforeach

        <footer class="rep-firma" data-rep-elaboro>
            <img class="rep-firma-img d-none" alt="Firma" data-rep-firma-img>
            <div class="rep-firma-linea">{{ $elaboro }}</div>
            @if ($ingeniero)<div class="small">Clave {{ $ingeniero->clave }}</div>@endif
            <div class="small text-muted">Departamento de Sistemas · Transportes Lusa</div>
        </footer>
    </div>
</div>
@endsection
@push('scripts')<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>@endpush
