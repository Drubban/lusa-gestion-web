<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 28px 32px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1b2333; }
    .head { border-bottom: 3px solid #1d5fad; padding-bottom: 8px; margin-bottom: 14px; }
    .marca { font-size: 22px; font-weight: bold; font-style: italic; color: #1d5fad; }
    .franja { height: 4px; background: #e8a814; width: 90px; margin-top: 2px; }
    .titulo { font-size: 14px; font-weight: bold; margin: 0; }
    .folio { float: right; text-align: right; color: #4a5468; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    th, td { border: 1px solid #e3e7ee; padding: 6px 8px; text-align: left; vertical-align: top; }
    th { background: #eaf1fa; color: #164a87; width: 34%; font-weight: bold; }
    .casilla { display: inline-block; width: 10px; height: 10px; border: 1px solid #1b2333; margin-right: 4px; text-align: center; line-height: 10px; font-size: 9px; }
    .texto { margin: 14px 0; line-height: 1.5; text-align: justify; white-space: pre-line; }
    .dictamen { font-weight: bold; }
    .firmas td { text-align: center; height: 120px; vertical-align: bottom; border: 0; width: 50%; }
    .firmas img { max-height: 70px; max-width: 170px; }
    .linea { border-top: 1px solid #1b2333; padding-top: 4px; font-size: 10px; }
    .nombre { font-size: 10px; color: #4a5468; }
    .pie { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 9px; color: #7a8496; text-align: center; }
</style>
</head>
<body>
@php $marca = fn (bool $v) => '<span class="casilla">' . ($v ? 'X' : '&nbsp;') . '</span>'; @endphp
<div class="head">
    <div class="folio">Folio <strong>{{ $revision->folio }}</strong><br>{{ $revision->fecha_revision->format('d/m/Y') }} {{ substr((string) $revision->hora_revision, 0, 5) }}</div>
    <div class="marca">LUSA</div><div class="franja"></div>
    <p class="titulo">Revision de adeudo de operador</p>
</div>
<table>
    <tr><th>Operador</th><td>{{ $revision->operador?->nombre_completo }} (clave {{ $revision->operador?->clave_operador }})</td></tr>
    <tr><th>Unidad que traia en el adeudo</th><td>{{ $revision->unidad?->etiqueta }} · Zona {{ ucfirst($revision->unidad?->zona?->nombre ?? '-') }}</td></tr>
    <tr><th>Fecha del adeudo</th><td>{{ $revision->fecha_adeudo->format('d/m/Y') }}</td></tr>
    <tr><th>Monto que reclama el operador</th><td>${{ number_format($revision->monto_reclamado, 2) }}</td></tr>
    <tr><th>Total ajustado</th><td>{{ $revision->monto_ajustado === null ? 'Pendiente' : '$' . number_format($revision->monto_ajustado, 2) }}</td></tr>
    <tr><th>Dejo el {{ $porcentaje }}% en efectivo</th><td>{!! $marca($revision->dejo_80_efectivo) !!} Si &nbsp;&nbsp; {!! $marca(! $revision->dejo_80_efectivo) !!} No</td></tr>
    <tr><th>Tiene tarea</th><td>{!! $marca($revision->tiene_tarea) !!} Si &nbsp;&nbsp; {!! $marca(! $revision->tiene_tarea) !!} No</td></tr>
    <tr><th>Tipo de revision</th><td>{!! $marca($revision->revision_opto) !!} Optocontrol &nbsp;&nbsp; {!! $marca($revision->revision_videos) !!} Videos</td></tr>
    <tr><th>Ingeniero a cargo</th><td>{{ $revision->ingeniero?->nombre_completo }} (clave {{ $revision->ingeniero?->clave }})</td></tr>
    <tr><th>Dictamen</th><td class="dictamen">{{ $revision->dictamen->etiqueta() }}</td></tr>
    @if ($revision->observaciones)<tr><th>Observaciones</th><td>{{ $revision->observaciones }}</td></tr>@endif
</table>
@if ($texto)
    <div class="texto">{{ $texto }}</div>
@endif
<table class="firmas"><tr>
    <td>@if($f = $revision->firma('operador'))<img src="{{ $f->data_uri }}" alt=""><br>@endif<div class="linea">Firma del operador</div><div class="nombre">{{ $revision->operador?->nombre_completo }}</div></td>
    <td>@if($f = $revision->firma('ingeniero'))<img src="{{ $f->data_uri }}" alt=""><br>@endif<div class="linea">Firma del ingeniero a cargo</div><div class="nombre">{{ $revision->ingeniero?->nombre_completo }} · {{ $revision->ingeniero?->clave }}</div></td>
</tr></table>
<div class="pie">Documento generado por Lusa Gestion el {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
