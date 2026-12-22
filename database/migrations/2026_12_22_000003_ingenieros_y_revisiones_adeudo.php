<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogo de ingenieros de sistemas (clave de trabajo de 4 digitos) y
 * revisiones de adeudo de operadores, con su documento y firmas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingenieros', function (Blueprint $table) {
            $table->id();
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->char('clave', 4)->unique();
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('revisiones_adeudo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operador_id')->constrained('operadores')->restrictOnDelete();
            $table->foreignId('unidad_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('ingeniero_id')->constrained('ingenieros')->restrictOnDelete();
            $table->date('fecha_adeudo');
            $table->date('fecha_revision');
            $table->time('hora_revision');
            $table->decimal('monto_reclamado', 12, 2);
            $table->boolean('dejo_80_efectivo');
            $table->boolean('tiene_tarea');
            $table->boolean('revision_opto')->default(false);
            $table->boolean('revision_videos')->default(false);
            $table->string('dictamen', 20)->default('pendiente')->index();
            $table->text('observaciones')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->index(['operador_id', 'fecha_revision']);
            $table->index('fecha_adeudo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisiones_adeudo');
        Schema::dropIfExists('ingenieros');
    }
};
