<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cambios para cargar los nuevos registros de Sistemas:
 * - Inventario: clave por lista de origen (ALM-, HER-, LLA-, IPD-, TPV-, DES-),
 *   estado del equipo (activo, usado, danado, baja, desecho), unidad de medida,
 *   ubicacion fisica y MAC. Nueva categoria "equipo de unidades".
 * - Tecnologias: registro por equipo fisico (codigo T-01 / A-01, serie, modelo,
 *   fecha de instalacion, ubicacion y observaciones). La unidad pasa a ser
 *   opcional para equipos en almacen, devueltos o fuera de una unidad.
 * - Nuevo tipo de tecnologia: radio (Rabbit) con su tabla de detalle.
 */
return new class extends Migration
{
    private const CATEGORIAS = ['tarjetas', 'equipos_computo', 'telefonia', 'routers_switches', 'consumibles', 'perifericos', 'cctv', 'equipo_unidades', 'herramientas', 'otros'];

    private const ESTADOS_INVENTARIO = ['activo', 'usado', 'danado', 'baja', 'desecho'];

    private const TIPOS_TECNOLOGIA = ['barras', 'telpo', 'gps', 'mdvr', 'radio'];

    public function up(): void
    {
        Schema::table('inventario', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario', 'clave_inventario')) {
                $table->string('clave_inventario', 30)->nullable()->unique();
                $table->string('estado', 15)->default('activo');
                $table->string('unidad_medida', 15)->nullable();
                $table->string('ubicacion', 150)->nullable();
                $table->string('mac', 50)->nullable();
                $table->index('estado');
            }
        });
        $this->reemplazarCheck('inventario', 'categoria', self::CATEGORIAS);
        $this->reemplazarCheck('inventario', 'estado', self::ESTADOS_INVENTARIO);
        // Los renglones ya importados de la lista de almacen reciben su clave
        DB::statement("UPDATE inventario SET clave_inventario = 'ALM-' || LPAD(folio_inventario::text, 4, '0') WHERE folio_inventario IS NOT NULL AND clave_inventario IS NULL");

        // Tecnologias: el tipo era un enum de Laravel (CHECK tecnologias_tipo_check)
        $this->reemplazarCheck('tecnologias', 'tipo', self::TIPOS_TECNOLOGIA);
        DB::statement('ALTER TABLE tecnologias ALTER COLUMN unidad_id DROP NOT NULL');
        Schema::table('tecnologias', function (Blueprint $table) {
            if (! Schema::hasColumn('tecnologias', 'codigo')) {
                $table->string('codigo', 20)->nullable();
                $table->string('numero_serie', 100)->nullable();
                $table->string('modelo', 100)->nullable();
                $table->date('fecha_instalacion')->nullable();
                $table->string('ubicacion', 150)->nullable();
                $table->text('observaciones')->nullable();
                // Un codigo (T-01, A-01...) identifica un solo equipo de cada tipo
                $table->unique(['tipo', 'codigo']);
                $table->index('numero_serie');
            }
        });

        if (! Schema::hasTable('radios')) {
            Schema::create('radios', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tecnologia_id')->constrained('tecnologias')->cascadeOnDelete();
                $table->string('imei_radio', 100)->nullable()->unique();
                $table->string('telefono', 20)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radios');
        DB::table('tecnologias')->where('tipo', 'radio')->delete();
        Schema::table('tecnologias', function (Blueprint $table) {
            $table->dropUnique(['tipo', 'codigo']);
            $table->dropIndex(['numero_serie']);
            $table->dropColumn(['codigo', 'numero_serie', 'modelo', 'fecha_instalacion', 'ubicacion', 'observaciones']);
        });
        $this->reemplazarCheck('tecnologias', 'tipo', ['barras', 'telpo', 'gps', 'mdvr']);
        DB::statement("UPDATE inventario SET categoria = 'otros' WHERE categoria = 'equipo_unidades'");
        $this->reemplazarCheck('inventario', 'categoria', array_values(array_diff(self::CATEGORIAS, ['equipo_unidades'])));
        DB::statement('ALTER TABLE inventario DROP CONSTRAINT IF EXISTS inventario_estado_check');
        Schema::table('inventario', function (Blueprint $table) {
            $table->dropIndex(['estado']);
            $table->dropColumn(['clave_inventario', 'estado', 'unidad_medida', 'ubicacion', 'mac']);
        });
    }

    private function reemplazarCheck(string $tabla, string $columna, array $valores): void
    {
        $nombre = "{$tabla}_{$columna}_check";
        $lista = implode(', ', array_map(fn ($v) => "'{$v}'", $valores));
        DB::statement("ALTER TABLE {$tabla} DROP CONSTRAINT IF EXISTS {$nombre}");
        DB::statement("ALTER TABLE {$tabla} ADD CONSTRAINT {$nombre} CHECK ({$columna} IN ({$lista}))");
    }
};
