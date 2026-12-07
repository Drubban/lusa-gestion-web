{{-- Insignia del estado de un equipo en el rondin --}}
@if ($rondin->sin_bateria)
    <x-badge tone="dark">Sin batería</x-badge>
@elseif ($estado = $rondin->{$equipo})
    <x-badge :tone="$estado->tono()"><i class="bi {{ $estado->icono() }}"></i>{{ $estado->corto() }}</x-badge>
@else
    <span class="text-muted">-</span>
@endif
