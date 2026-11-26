<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ajustes al esquema para recibir los datos historicos en Excel/PDF:
 * - ajustes: algunos formatos no traen folio; se guardan observaciones, ingeniero
 *   a cargo, el archivo de origen y el PDF firmado.
 * - revisiones_optocontrol: hay reportes sin hora de entrada y con estado
 *   "No asignada a sistemas".
 * - inventario: la lista de almacen trae existencias, piezas entregadas, IMEI, SIM,
 *   telefono, puesto y sede; muchas filas no tienen responsable ni fecha de entrega.
 * - actividades_generales: bitacora de actividades del area de sistemas que no
 *   estan ligadas a una unidad.
 */
return new class extends Migration
{
    private const CATEGORIAS = ['tarjetas', 'equipos_computo', 'telefonia', 'routers_switches', 'consumibles', 'perifericos', 'cctv', 'herramientas', 'otros'];

    private const ESTADOS_REVISION = ['pendiente', 'en_proceso', 'resuelto', 'cancelado', 'no_asignada'];

    public function up(): void
    {
        // Ajustes
        DB::statement('ALTER TABLE ajustes ALTER COLUMN folio DROP NOT NULL');
        Schema::table('ajustes', function (Blueprint $table) {
            if (! Schema::hasColumn('ajustes', 'observaciones')) {
                $table->text('observaciones')->nullable();
            }
            if (! Schema::hasColumn('ajustes', 'ingeniero')) {
                $table->string('ingeniero', 150)->nullable();
            }
            if (! Schema::hasColumn('ajustes', 'archivo_origen')) {
                // Nombre del Excel/PDF del que salio el registro (trazabilidad y para adjuntar el PDF)
                $table->string('archivo_origen', 255)->nullable()->index();
            }
            if (! Schema::hasColumn('ajustes', 'documento')) {
                // Ruta del PDF firmado dentro de storage/app/private
                $table->string('documento', 255)->nullable();
            }
        });

        // Revisiones optocontrol
        DB::statement('ALTER TABLE revisiones_optocontrol ALTER COLUMN hora_entrada DROP NOT NULL');
        $this->reemplazarCheck('revisiones_optocontrol', 'status', self::ESTADOS_REVISION);

        // Inventario
        foreach (['fecha_entrega', 'departamento_id', 'nombre_recibe', 'clave_empleado'] as $columna) {
            DB::statement("ALTER TABLE inventario ALTER COLUMN {$columna} DROP NOT NULL");
        }
        Schema::table('inventario', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario', 'folio_inventario')) {
                // Numero de renglon de la lista de almacen: permite reimportar sin duplicar
                $table->unsignedInteger('folio_inventario')->nullable()->unique();
                $table->string('imei', 100)->nullable();
                $table->string('sim', 100)->nullable();
                $table->string('telefono', 50)->nullable();
                $table->unsignedInteger('stock')->default(0);
                $table->unsignedInteger('entregado')->default(0);
                $table->string('puesto', 100)->nullable();
                $table->string('sede', 100)->nullable();
                $table->text('observaciones')->nullable();
            }
        });
        $this->reemplazarCheck('inventario', 'categoria', self::CATEGORIAS);

        // Actividades generales
        if (! Schema::hasTable('actividades_generales')) {
            Schema::create('actividades_generales', function (Blueprint $table) {
                $table->id();
                $table->date('fecha');
                $table->string('area', 150);
                $table->text('problema')->nullable();
                $table->text('solucion')->nullable();
                $table->string('status', 20)->default('pendiente');
                $table->string('atendio', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();
                $table->index('fecha');
                $table->index('area');
            });
        }
    }

    /** Laravel crea los enum de PostgreSQL como CHECK; se reemplaza la lista permitida. */
    private function reemplazarCheck(string $tabla, string $columna, array $valores): void
    {
        $nombre = "{$tabla}_{$columna}_check";
        $lista = implode(', ', array_map(fn ($v) => "'{$v}'", $valores));
        DB::statement("ALTER TABLE {$tabla} DROP CONSTRAINT IF EXISTS {$nombre}");
        DB::statement("ALTER TABLE {$tabla} ADD CONSTRAINT {$nombre} CHECK ({$columna} IN ({$lista}))");
    }

    public function down(): void
    {
        Schema::dropIfExists('actividades_generales');
        Schema::table('inventario', function (Blueprint $table) {
            $table->dropColumn(['folio_inventario', 'imei', 'sim', 'telefono', 'stock', 'entregado', 'puesto', 'sede', 'observaciones']);
        });
        Schema::table('ajustes', function (Blueprint $table) {
            $table->dropColumn(['observaciones', 'ingeniero', 'archivo_origen', 'documento']);
        });
    }
};
