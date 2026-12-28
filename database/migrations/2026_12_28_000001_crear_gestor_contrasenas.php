<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gestor de contraseñas de acceso. La contraseña y las notas se guardan cifradas
 * (AES-256 con GESTOR_CLAVE); el resto de campos queda en claro para buscar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credenciales', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20)->index();
            $table->string('nombre_equipo', 150);
            $table->string('usuario', 190)->nullable();
            $table->text('contrasena_cifrada')->nullable();
            $table->text('notas_cifradas')->nullable();
            $table->string('area', 30)->index();
            $table->string('area_detalle', 100)->nullable();
            $table->string('pertenece_a', 150)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('numero_serie', 100)->nullable()->index();
            $table->foreignId('inventario_id')->nullable()->constrained('inventario')->nullOnDelete();
            $table->string('responsable_clave', 20)->nullable();
            $table->string('responsable_nombre', 150)->nullable();
            $table->timestamp('contrasena_cambiada_en')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->index(['tipo', 'nombre_equipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credenciales');
    }
};
