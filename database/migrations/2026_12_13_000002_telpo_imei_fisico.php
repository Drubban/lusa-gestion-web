<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La Telpo tiene dos identificadores distintos:
 * - imei_telpo: el ID que muestra la app (16 caracteres hex), el que se lleva en el control de Sistemas.
 * - imei_fisico: el IMEI de 15 digitos impreso en el equipo (registro de Telpos T-01, T-02...).
 * Los IMEI de 15 digitos que hubieran quedado en imei_telpo se pasan a imei_fisico y, si el ID
 * de la app se habia movido a imei_antes por ese cambio, se regresa a su lugar.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('telpos', 'imei_fisico')) {
            Schema::table('telpos', function (Blueprint $table) {
                $table->string('imei_fisico', 20)->nullable()->index();
            });
        }

        DB::statement(<<<'SQL'
            UPDATE telpos SET
                imei_fisico = COALESCE(imei_fisico, imei_telpo),
                imei_telpo = CASE WHEN imei_antes ~* '^[0-9a-f]{16}$' THEN imei_antes ELSE NULL END,
                imei_antes = CASE WHEN imei_antes ~* '^[0-9a-f]{16}$' THEN NULL ELSE imei_antes END
            WHERE imei_telpo ~ '^[0-9]{15}$'
        SQL);
    }

    public function down(): void
    {
        DB::statement("UPDATE telpos SET imei_antes = imei_telpo, imei_telpo = imei_fisico WHERE imei_fisico IS NOT NULL AND imei_telpo IS NOT NULL");
        DB::statement("UPDATE telpos SET imei_telpo = imei_fisico WHERE imei_fisico IS NOT NULL AND imei_telpo IS NULL");
        Schema::table('telpos', function (Blueprint $table) {
            $table->dropColumn('imei_fisico');
        });
    }
};
