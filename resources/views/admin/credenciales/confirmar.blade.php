@extends('layouts.app')
@section('title', 'Confirmar contraseña')

@section('content')
<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <form method="POST" action="{{ route('admin.credenciales.confirmar.guardar') }}" class="card mt-4">
        @csrf
        <input type="hidden" name="volver" value="{{ $volver }}">
        <div class="card-body">
            <span class="stat-icon tone-primary mb-3"><i class="bi bi-shield-lock"></i></span>
            <h1 class="h5">Confirma que eres tu</h1>
            <p class="small text-muted">Para ver contraseñas guardadas escribe la contraseña con la que entras al panel. La confirmacion dura {{ config('gestor.confirmacion_minutos') }} minutos.</p>
            <x-form.input type="password" name="password" label="Tu contraseña" required autocomplete="current-password" autofocus />
            <button class="btn btn-primary w-100">Confirmar</button>
        </div>
    </form>
</div></div>
@endsection
