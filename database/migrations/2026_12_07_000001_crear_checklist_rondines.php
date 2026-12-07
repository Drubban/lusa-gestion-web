<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Checklist de rondines nocturnos: por unidad se registra si barras, Telpo y
 * MDVR/camaras estan encendidos, apagados o requieren revision. Las unidades
 * sin bateria se marcan sin pedir el estado de los equipos.
 */
return new class extends Migration
{
    private const ESTADOS = ['encendido', 'apagado', 'revision', 'no_instalado'];

    public function up(): void
    {
        Schema::create('checklist_rondines', function (Blueprint $table) {
            $table->id();
            // Identificador generado por la app para no duplicar al reintentar sin senal
            $table->uuid('uuid')->unique();
            $table->foreignId('unidad_id')->constrained('unidades')->restrictOnDelete();
            $table->date('fecha');
            $table->time('hora');
            $table->boolean('sin_bateria')->default(false);
            $table->string('barras', 20)->nullable();
            $table->string('telpo', 20)->nullable();
            $table->string('mdvr', 20)->nullable();
            $table->text('observaciones')->nullable();
            $table->string('foto', 255)->nullable();
            $table->string('foto_miniatura', 255)->nullable();
            $table->string('origen', 10)->default('web');
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->index(['fecha', 'hora']);
            $table->index(['unidad_id', 'fecha']);
        });

        $lista = "'" . implode("','", self::ESTADOS) . "'";
        foreach (['barras', 'telpo', 'mdvr'] as $columna) {
            DB::statement("ALTER TABLE checklist_rondines ADD CONSTRAINT checklist_rondines_{$columna}_check CHECK ({$columna} IS NULL OR {$columna} IN ({$lista}))");
        }
        // Con bateria los tres equipos son obligatorios
        DB::statement('ALTER TABLE checklist_rondines ADD CONSTRAINT checklist_rondines_equipos_check CHECK (sin_bateria OR (barras IS NOT NULL AND telpo IS NOT NULL AND mdvr IS NOT NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_rondines');
    }
};
