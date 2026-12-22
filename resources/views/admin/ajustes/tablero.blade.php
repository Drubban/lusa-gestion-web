@extends('layouts.app')
@section('title', 'Tablero de ajustes')

@php
    // Enlace que agrega un filtro cruzado al hacer clic en una grafica (__VALOR__ se reemplaza en el navegador)
    $enlace = fn (string $campo) => route('admin.ajustes.tablero', array_merge($actual, [$campo => '__VALOR__']));
    $con = fn (array $extra) => route('admin.ajustes.tablero', array_merge($actual, $extra));
    $dinero = fn ($v) => '$' . number_format((float) $v, 2);
    $periodo = \Illuminate\Support\Carbon::parse($f['desde'])->format('d/m/Y') . ' al ' . \Illuminate\Support\Carbon::parse($f['hasta'])->format('d/m/Y');
    $variacion = $kpis['variacion_pct'];
@endphp

@section('content')
<x-page-header title="Tablero de ajustes" :subtitle="'Periodo: ' . $periodo . ' · Haz clic en las graficas para filtrar'">
    <x-slot:actions>
        <a href="{{ $con(['formato' => 'csv']) }}" class="btn btn-light"><i class="bi bi-filetype-csv me-1"></i>Exportar datos</a>
        <a href="{{ route('admin.ajustes.index', ['desde' => $f['desde'], 'hasta' => $f['hasta']]) }}" class="btn btn-light"><i class="bi bi-list-ul me-1"></i>Ver registros</a>
    </x-slot:actions>
</x-page-header>

{{-- Segmentadores --}}
<div class="card mb-3 slicer">
    <div class="card-body">
        <form class="filters" method="GET">
            <div><label class="form-label">Desde</label><input type="date" class="form-control" name="desde" value="{{ $f['desde'] }}"></div>
            <div><label class="form-label">Hasta</label><input type="date" class="form-control" name="hasta" value="{{ $f['hasta'] }}"></div>
            <x-form.select name="zona" label="Zona" :options="$zonas" :selected="$f['zona']" placeholder="Todas" wrapper="" />
            <div><label class="form-label">Unidad</label><input class="form-control" name="unidad" value="{{ $f['unidad'] }}" placeholder="Numero economico" maxlength="20"></div>
            <x-form.select name="operador" label="Operador" :options="\App\Support\Catalogos::operadores(false)" :selected="$f['operador']" placeholder="Todos" wrapper="grow" />
            @if (count($ingenieros) > 1)
                <x-form.select name="ingeniero" label="Ingeniero" :options="$ingenieros" :selected="$f['ingeniero']" placeholder="Todos" wrapper="" />
            @endif
            <x-form.select name="firmado" label="Firma" :options="['1' => 'Firmados', '0' => 'Sin firma']" :selected="$f['firmado'] === null ? null : ($f['firmado'] ? '1' : '0')" placeholder="Todos" wrapper="" />
            @foreach (['mes', 'dia', 'hora'] as $cruzado)
                @if (isset($actual[$cruzado]))<input type="hidden" name="{{ $cruzado }}" value="{{ $actual[$cruzado] }}">@endif
            @endforeach
            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Aplicar</button>
                <a href="{{ route('admin.ajustes.tablero') }}" class="btn btn-light" title="Quitar todos los filtros"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span class="small text-muted me-1">Rango rapido:</span>
            @foreach ($presets as $texto => $url)
                <a href="{{ $url }}" class="chip-link">{{ $texto }}</a>
            @endforeach
        </div>
        @if ($chips)
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <span class="small text-muted me-1">Filtros activos:</span>
                @foreach ($chips as [$texto, $url])
                    <a href="{{ $url }}" class="chip-filtro" title="Quitar filtro">{{ $texto }} <i class="bi bi-x-lg"></i></a>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Indicadores clave --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xxl-2"><x-stat label="Ajustes" :value="number_format($kpis['total'])" icon="bi-receipt" tone="primary"
        :hint="$variacion === null ? 'Sin periodo anterior' : (($variacion >= 0 ? '+' : '') . $variacion . '% vs periodo anterior (' . $kpis['anterior_total'] . ')')" /></div>
    <div class="col-6 col-md-4 col-xxl-2"><x-stat label="Monto total" :value="$dinero($kpis['monto'])" icon="bi-cash-stack" tone="accent" /></div>
    <div class="col-6 col-md-4 col-xxl-2"><x-stat label="Monto promedio" :value="$dinero($kpis['promedio'])" icon="bi-calculator" tone="purple" /></div>
    <div class="col-6 col-md-4 col-xxl-2"><x-stat label="Operadores con ajuste" :value="number_format($kpis['operadores'])" icon="bi-person-exclamation" tone="danger" :hint="$kpis['por_operador'] . ' ajustes por operador'" /></div>
    <div class="col-6 col-md-4 col-xxl-2"><x-stat label="Unidades" :value="number_format($kpis['unidades'])" icon="bi-bus-front" tone="success" :hint="$kpis['firmados_pct'] . '% firmados'" /></div>
    <div class="col-6 col-md-4 col-xxl-2"><x-stat label="Dia mas frecuente" :value="$kpis['dia_frecuente'] ?? '-'" icon="bi-calendar-week" tone="primary" :hint="$kpis['dia_frecuente'] ? $kpis['dia_frecuente_pct'] . '% de los ajustes' : null" /></div>
</div>

@if ($kpis['total'] === 0)
    <div class="card"><x-empty icon="bi-bar-chart" text="No hay ajustes con estos filtros. Prueba con otro rango de fechas o quita filtros." /></div>
@else
<div class="row g-3 mb-3">
    <div class="col-xl-8"><div class="card h-100">
        <div class="card-header">Ajustes y monto por mes <span class="small text-muted fw-normal">Clic en una barra para ver ese mes</span></div>
        <div class="card-body"><div class="chart-box chart-lg">
            <canvas data-chart="{{ json_encode([
                'type' => 'bar',
                'labels' => $porMes->pluck('etiqueta'),
                'keys' => $porMes->pluck('clave'),
                'link' => $enlace('mes'),
                'activo' => $f['mes'],
                'datasets' => [
                    ['label' => 'Ajustes', 'data' => $porMes->pluck('total'), 'color' => 'blue'],
                    ['label' => 'Monto ($)', 'data' => $porMes->pluck('monto'), 'type' => 'line', 'color' => 'gold', 'axis' => 'y2', 'money' => true],
                ],
            ]) }}"></canvas>
        </div></div>
    </div></div>
    <div class="col-xl-4"><div class="card h-100">
        <div class="card-header">Por zona</div>
        <div class="card-body"><div class="chart-box chart-lg">
            <canvas data-chart="{{ json_encode([
                'type' => 'doughnut',
                'labels' => $porZona->pluck('etiqueta'),
                'keys' => $porZona->pluck('clave'),
                'link' => $enlace('zona'),
                'data' => $porZona->pluck('total'),
            ]) }}"></canvas>
        </div></div>
    </div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-5"><div class="card h-100">
        <div class="card-header">Frecuencia por dia de la semana</div>
        <div class="card-body"><div class="chart-box">
            <canvas data-chart="{{ json_encode([
                'type' => 'bar',
                'labels' => $porDia->pluck('etiqueta'),
                'keys' => $porDia->pluck('clave'),
                'link' => $enlace('dia'),
                'activo' => $f['dia'],
                'color' => 'purple',
                'data' => $porDia->pluck('total'),
            ]) }}"></canvas>
        </div></div>
    </div></div>
    <div class="col-xl-7"><div class="card h-100">
        <div class="card-header">Mapa de calor: dia y hora <span class="small text-muted fw-normal">Mas oscuro = mas ajustes</span></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="heatmap">
                    <thead><tr><th></th>@foreach ($mapa['horas'] as $h)<th>{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach (\App\Services\AjusteIndicadoresService::DIAS as $dia => $nombre)
                        <tr>
                            <th>{{ mb_substr($nombre, 0, 3) }}</th>
                            @foreach ($mapa['horas'] as $h)
                                @php $v = $mapa['matriz'][$dia][$h]; @endphp
                                <td>
                                    @if ($v)
                                        <a href="{{ $con(['dia' => $dia, 'hora' => $h]) }}" style="--v: {{ round(0.15 + 0.85 * $v / $mapa['maximo'], 2) }}" title="{{ $nombre }} {{ $h }}:00 - {{ $v }} ajustes">{{ $v }}</a>
                                    @else
                                        <span></span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-6"><div class="card h-100">
        <div class="card-header">Operadores con mas ajustes <span class="small text-muted fw-normal">Clic para filtrar por operador</span></div>
        <div class="card-body"><div class="chart-box chart-lg">
            <canvas data-chart="{{ json_encode([
                'type' => 'bar',
                'horizontal' => true,
                'color' => 'red',
                'labels' => $masOperadores->map(fn ($o) => $o['clave_operador'] . ' ' . \Illuminate\Support\Str::limit($o['etiqueta'], 24)),
                'keys' => $masOperadores->pluck('clave'),
                'link' => $enlace('operador'),
                'data' => $masOperadores->pluck('total'),
            ]) }}"></canvas>
        </div></div>
    </div></div>
    <div class="col-xl-6"><div class="card h-100">
        <div class="card-header p-0 border-0">
            <ul class="nav nav-tabs w-100 px-3 pt-2" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#op-mas" type="button">Top: mas ajustes</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#op-menos" type="button">Top: menos ajustes</button></li>
            </ul>
        </div>
        <div class="tab-content">
            @foreach (['op-mas' => $masOperadores, 'op-menos' => $menosOperadores] as $id => $lista)
                <div class="tab-pane fade @if($loop->first) show active @endif" id="{{ $id }}">
                    <div class="table-responsive"><table class="table table-sm mb-0">
                        <thead><tr><th>#</th><th>Operador</th><th class="text-end">Ajustes</th><th class="text-end">Monto</th><th>Ultimo</th></tr></thead>
                        <tbody>
                        @foreach ($lista as $i => $o)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td><a href="{{ $con(['operador' => $o['clave']]) }}" class="fw-semibold">{{ $o['etiqueta'] }}</a><span class="sub">Clave {{ $o['clave_operador'] }} · {{ $o['unidades'] }} {{ $o['unidades'] === 1 ? 'unidad' : 'unidades' }}</span></td>
                                <td class="text-end tabular fw-semibold">{{ $o['total'] }}</td>
                                <td class="text-end tabular">{{ $dinero($o['monto']) }}</td>
                                <td class="small text-muted">{{ $o['ultimo']->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </div>
            @endforeach
        </div>
    </div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-6"><div class="card h-100">
        <div class="card-header">Unidades con mas ajustes</div>
        <div class="card-body"><div class="chart-box chart-lg">
            <canvas data-chart="{{ json_encode([
                'type' => 'bar',
                'horizontal' => true,
                'color' => 'blue',
                'labels' => $masUnidades->pluck('etiqueta'),
                'keys' => $masUnidades->pluck('clave'),
                'link' => $enlace('unidad'),
                'data' => $masUnidades->pluck('total'),
            ]) }}"></canvas>
        </div></div>
    </div></div>
    <div class="col-xl-6"><div class="card h-100">
        <div class="card-header">Distribucion por monto</div>
        <div class="card-body"><div class="chart-box chart-lg">
            <canvas data-chart="{{ json_encode([
                'type' => 'bar',
                'color' => 'green',
                'labels' => $histograma->pluck('etiqueta'),
                'data' => $histograma->pluck('total'),
            ]) }}"></canvas>
        </div></div>
    </div></div>
</div>

<div class="row g-3 mb-3">
    @foreach (['Ajustes de mayor monto' => $mayorMonto, 'Ajustes de menor monto' => $menorMonto] as $titulo => $lista)
        <div class="col-xl-6"><div class="card h-100">
            <div class="card-header">{{ $titulo }}</div>
            <div class="table-responsive"><table class="table table-sm table-hover mb-0">
                <thead><tr><th>Folio</th><th>Fecha</th><th>Unidad</th><th>Operador</th><th class="text-end">Monto</th></tr></thead>
                <tbody>
                @foreach ($lista as $a)
                    <tr>
                        <td><a href="{{ route('admin.ajustes.show', \App\Models\Ajuste::encodeHashid($a->id)) }}">{{ $a->folio ?: 'Sin folio' }}</a></td>
                        <td class="small tabular">{{ \Illuminate\Support\Carbon::parse($a->fecha)->format('d/m/Y') }} {{ substr($a->hora, 0, 5) }}</td>
                        <td class="fw-semibold">{{ $a->numero_economico }}</td>
                        <td class="small">{{ $a->nombre_completo }}</td>
                        <td class="text-end tabular fw-semibold">{{ $dinero($a->monto_total) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </div></div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-6"><div class="card h-100">
        <div class="card-header">Unidades con menos ajustes <span class="small text-muted fw-normal">Entre las que tuvieron al menos uno</span></div>
        <ul class="list-group list-group-flush">
            @foreach ($menosUnidades as $u)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <a href="{{ $con(['unidad' => $u['clave']]) }}" class="fw-semibold">{{ $u['etiqueta'] }}</a>
                    <span class="small text-muted">{{ $dinero($u['monto']) }} <x-badge tone="success">{{ $u['total'] }}</x-badge></span>
                </li>
            @endforeach
        </ul>
    </div></div>
    <div class="col-xl-6"><div class="card h-100">
        <div class="card-header">Ajustes por ingeniero</div>
        <div class="card-body"><div class="chart-box">
            <canvas data-chart="{{ json_encode(['type' => 'bar', 'horizontal' => true, 'color' => 'sky', 'labels' => $porIngeniero->keys(), 'data' => $porIngeniero->values()]) }}"></canvas>
        </div></div>
    </div></div>
</div>
@endif
@endsection
@push('scripts')<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>@endpush
