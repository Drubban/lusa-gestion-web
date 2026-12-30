{{-- Iconos de tecnologia: en color las instaladas y tenues las que no tiene la unidad --}}
@props(['tipos' => []])
@php $tipos = collect($tipos)->map(fn ($t) => $t instanceof \App\Enums\TipoTecnologia ? $t->value : $t)->unique()->all(); @endphp
<span class="tech-indicadores">
    @foreach (\App\Enums\TipoTecnologia::cases() as $tipo)
        @php $tiene = in_array($tipo->value, $tipos, true); @endphp
        <span class="tech-ind tech-{{ $tipo->value }} {{ $tiene ? 'is-on' : '' }}" title="{{ $tipo->etiqueta() }}: {{ $tiene ? 'instalado' : 'no instalado' }}"><i class="bi {{ $tipo->icono() }}"></i></span>
    @endforeach
</span>
