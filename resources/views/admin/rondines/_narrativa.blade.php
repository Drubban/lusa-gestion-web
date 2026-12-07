{{-- Texto inicial del reporte, compartido por la vista y el PDF --}}
@php
    $fechaTexto = \Illuminate\Support\Carbon::parse($r['fecha'])->locale('es')->translatedFormat('l j \d\e F \d\e Y');
    $unidades = $r['total'] === 1 ? 'unidad' : 'unidades';
@endphp
<p class="narrativa">
    De las <strong>{{ $r['primera'] }}</strong> a las <strong>{{ $r['ultima'] }}</strong> horas del {{ $fechaTexto }}
    se revisó un total de <strong>{{ $r['total'] }} {{ $unidades }}</strong>@if($r['unidades_distintas'] !== $r['total']) ({{ $r['unidades_distintas'] }} unidades distintas)@endif,
    en las que se incluyen:
</p>
<table class="resumen-rondin">
    <thead><tr><th>Equipo</th>@foreach (\App\Enums\EstadoEquipoRondin::cases() as $estado)<th>{{ $estado->etiqueta() }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach ($r['resumen'] as $fila)
        <tr><td>{{ $fila['etiqueta'] }}</td>@foreach (\App\Enums\EstadoEquipoRondin::cases() as $estado)<td>{{ $fila[$estado->value] }}</td>@endforeach</tr>
    @endforeach
    <tr><td>Unidades sin batería</td><td colspan="4">{{ $r['sin_bateria'] }}</td></tr>
    </tbody>
</table>
