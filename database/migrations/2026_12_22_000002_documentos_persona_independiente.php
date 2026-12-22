<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * En mantenimiento y capacitacion la unidad y la persona se eligen por separado.
 * La persona puede ser un operador del catalogo, un operador de nuevo ingreso,
 * un posturero o un prospecto (estos ultimos con nombre y clave opcional).
 */
return new class extends Migration
{
    private const TABLAS = ['documento_mantenimiento', 'documento_capacitacion'];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                if (! Schema::hasColumn($tabla, 'persona_tipo')) {
                    $table->string('persona_tipo', 20)->default('operador');
                    $table->string('persona_nombre', 150)->nullable();
                    $table->string('persona_clave', 20)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropColumn(['persona_tipo', 'persona_nombre', 'persona_clave']));
        }
    }
};
