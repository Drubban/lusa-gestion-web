<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 26px 30px 40px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1b2333; }
    .head { border-bottom: 3px solid #1d5fad; padding-bottom: 8px; margin-bottom: 12px; }
    .marca { font-size: 22px; font-weight: bold; font-style: italic; color: #1d5fad; }
    .franja { height: 4px; background: #e8a814; width: 90px; margin-top: 2px; }
    .titulo { font-size: 14px; font-weight: bold; margin: 4px 0 0; }
    .fecha { float: right; text-align: right; color: #4a5468; font-size: 11px; }
    .narrativa { font-size: 11px; line-height: 1.5; margin: 0 0 8px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #e3e7ee; padding: 4px 6px; text-align: left; vertical-align: middle; }
    th { background: #eaf1fa; color: #164a87; font-weight: bold; }
    .resumen-rondin { width: 60%; margin-bottom: 12px; }
    .resumen-rondin td, .resumen-rondin th { text-align: center; }
    .resumen-rondin td:first-child, .resumen-rondin th:first-child { text-align: left; }
    .registros tr { page-break-inside: avoid; }
    .e { font-weight: bold; }
    .e-encendido { color: #237a52; }
    .e-apagado { color: #c94a4a; }
    .e-revision { color: #a87808; }
    .e-no_instalado { color: #7a8496; }
    .sinbat { background: #1b2333; color: #fff; text-align: center; font-weight: bold; }
    .foto { width: 110px; text-align: center; }
    .foto img { max-width: 90px; max-height: 64px; }
    .obs { width: 26%; }
    .firma { margin-top: 18px; font-size: 11px; font-weight: bold; }
    .pie { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #7a8496; text-align: center; }
    .pagina:after { content: counter(page); }
</style>
</head>
<body>
@php
    $estadoTexto = fn ($estado) => $estado?->corto() ?? '-';
@endphp
<div class="pie">Lusa Gestion &middot; Reporte de rondín {{ \Illuminate\Support\Carbon::parse($r['fecha'])->format('d/m/Y') }} &middot; Página <span class="pagina"></span></div>
<div class="head">
    <div class="fecha">{{ \Illuminate\Support\Carbon::parse($r['fecha'])->format('d/m/Y') }}<br>{{ $r['primera'] }} - {{ $r['ultima'] }}</div>
    <div class="marca">LUSA</div><div class="franja"></div>
    <p class="titulo">Reporte de rondín nocturno - Departamento de Sistemas</p>
</div>

@include('admin.rondines._narrativa')

<table class="registros">
    <thead><tr>
        <th style="width:22px">#</th><th style="width:40px">Hora</th><th style="width:70px">Unidad</th><th style="width:70px">Zona</th>
        @foreach (\App\Models\ChecklistRondin::EQUIPOS as $etiqueta)<th style="width:72px">{{ $etiqueta }}</th>@endforeach
        <th class="obs">Observaciones</th>
        @if ($conFotos)<th class="foto">Foto</th>@endif
    </tr></thead>
    <tbody>
    @foreach ($r['registros'] as $i => $reg)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $reg->hora_corta }}</td>
            <td><strong>{{ $reg->unidad?->numero_economico }}</strong></td>
            <td>{{ ucfirst($reg->unidad?->zona?->nombre ?? '-') }}</td>
            @if ($reg->sin_bateria)
                <td colspan="3" class="sinbat">Sin batería</td>
            @else
                @foreach (array_keys(\App\Models\ChecklistRondin::EQUIPOS) as $equipo)
                    <td class="e e-{{ $reg->{$equipo}?->value }}">{{ $estadoTexto($reg->{$equipo}) }}</td>
                @endforeach
            @endif
            <td>{{ $reg->observaciones ?: '-' }}</td>
            @if ($conFotos)<td class="foto">@if ($fotos[$reg->id] ?? null)<img src="{{ $fotos[$reg->id] }}" alt="">@else - @endif</td>@endif
        </tr>
    @endforeach
    </tbody>
</table>

<p class="firma">Esta revisión fue hecha por el {{ $r['responsable'] }}</p>
</body>
</html>
