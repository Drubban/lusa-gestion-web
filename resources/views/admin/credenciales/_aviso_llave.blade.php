@unless ($bovedaLista)
    <div class="alert alert-warning d-flex gap-2">
        <i class="bi bi-shield-exclamation fs-5"></i>
        <div>
            <strong>Falta la llave del gestor.</strong> Sin ella no se pueden guardar ni ver contraseñas.
            En el servidor ejecuta <code>php artisan lusa:gestor-clave</code>, pega la linea <code>GESTOR_CLAVE=...</code> en el archivo <code>.env</code>,
            despues <code>php artisan config:clear</code>. Guarda una copia de esa llave fuera del servidor: si se pierde, las contraseñas no se recuperan.
        </div>
    </div>
@endunless
