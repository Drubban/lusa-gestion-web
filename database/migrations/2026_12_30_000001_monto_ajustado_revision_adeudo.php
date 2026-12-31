<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Monto que realmente se le ajusto al operador (no siempre es lo que reclama).
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('revisiones_adeudo', 'monto_ajustado')) {
            Schema::table('revisiones_adeudo', function (Blueprint $table) {
                $table->decimal('monto_ajustado', 10, 2)->nullable()->after('monto_reclamado');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('revisiones_adeudo', 'monto_ajustado')) {
            Schema::table('revisiones_adeudo', fn (Blueprint $table) => $table->dropColumn('monto_ajustado'));
        }
    }
};
