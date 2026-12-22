<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nuevos perfiles de acceso: admin, sistemas y departamento.
 * - "supervisor" pasa a "sistemas" si no tiene departamento o es de Sistemas;
 *   si pertenece a otro departamento (taller, lavado, diesel...) queda como "departamento".
 * - Un usuario "departamento" que pertenece a Sistemas pasa a "sistemas".
 * Las sesiones de la app se conservan: el servidor revisa el rol en cada peticion.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sistemas = DB::table('departamentos')->whereRaw("LOWER(nombre) = 'sistemas'")->pluck('id');

        DB::table('usuarios')->where('rol', 'supervisor')
            ->where(fn ($q) => $q->whereNull('departamento_id')->orWhereIn('departamento_id', $sistemas))
            ->update(['rol' => 'sistemas']);
        DB::table('usuarios')->where('rol', 'supervisor')->update(['rol' => 'departamento']);
        DB::table('usuarios')->where('rol', 'departamento')->whereIn('departamento_id', $sistemas)->update(['rol' => 'sistemas']);
    }

    public function down(): void
    {
        DB::table('usuarios')->where('rol', 'sistemas')->update(['rol' => 'supervisor']);
    }
};
