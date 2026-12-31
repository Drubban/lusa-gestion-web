<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReporteGeneralTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporte_general_se_genera_y_respeta_permisos(): void
    {
        $sistemas = Usuario::factory()->sistemas()->create();
        $this->actingAs($sistemas)->get(route('admin.reportes.general'))->assertOk()
            ->assertSee('Reporte general del Departamento de Sistemas')
            ->assertSee('Tecnologia instalada')
            ->assertDontSee('No se pudo calcular');
        $this->actingAs($sistemas)->get(route('admin.reportes.general', ['desde' => '2026-01-01', 'hasta' => '2026-06-30', 'secciones' => ['ajustes', 'inventario']]))
            ->assertOk()->assertSee('Inventario de sistemas')->assertDontSee('Rondines nocturnos</h2>', false);

        // Por defecto solo citrus, reyes, central norte y apaxco
        $citrus = \App\Models\Zona::create(['nombre' => 'citrus', 'activo' => true]);
        $odz = \App\Models\Zona::create(['nombre' => 'odz', 'activo' => true]);
        \App\Models\Unidad::create(['numero_economico' => '139', 'zona_id' => $citrus->id, 'activo' => true]);
        \App\Models\Unidad::create(['numero_economico' => '7000', 'zona_id' => $odz->id, 'activo' => true]);
        $html = $this->actingAs($sistemas)->get(route('admin.reportes.general'))->assertOk()->assertSee('Zonas: Citrus')->getContent();
        $this->assertMatchesRegularExpression('/<strong>1<\/strong><span>Unidades activas/', $html);
        $this->actingAs($sistemas)->get(route('admin.reportes.general', ['zonas' => [$odz->hashid]]))->assertOk()->assertSee('Zonas: Odz');

        // Ingeniero que firma
        $ing = \App\Models\Ingeniero::create(['nombres' => 'Yair', 'apellidos' => 'Romero P.', 'clave' => '1001', 'activo' => true]);
        $this->actingAs($sistemas)->get(route('admin.reportes.general', ['ingeniero' => $ing->hashid]))
            ->assertOk()->assertSee('Ing. Yair Romero P.')->assertSee('Clave 1001')->assertSee('Firma del ingeniero')->assertSee('Sin nombre ni firma');

        // Reporte detallado: listas completas; la contraseña nunca aparece, solo que esta cifrada
        config(['gestor.clave' => \App\Support\Boveda::generarClave()]);
        \App\Support\Boveda::reiniciar();
        $cred = new \App\Models\Credencial(['tipo' => 'equipo_computo', 'nombre_equipo' => 'PC Auditoria', 'usuario' => 'auditor', 'area' => 'auditoria']);
        $cred->asignarContrasena('Plano-Secreto-77');
        $cred->save();
        $op = \App\Models\Operador::create(['clave_operador' => '14058', 'nombre_completo' => 'Arenas Martinez Cristian', 'activo' => true]);
        \App\Models\AsignacionOperadorUnidad::create(['operador_id' => $op->id, 'unidad_id' => \App\Models\Unidad::where('numero_economico', '139')->value('id'), 'fecha_inicio' => today(), 'vigente' => true]);
        $html = $this->actingAs($sistemas)->get(route('admin.reportes.general', ['detallado' => 1]))->assertOk()
            ->assertSee('Reporte detallado del Departamento de Sistemas')
            ->assertSee('Unidades y operador asignado')->assertSee('Arenas Martinez Cristian')
            ->assertSee('Gestor de contraseñas')->assertSee('PC Auditoria')->assertSee('(cifrada)')
            ->assertSee('Rondines nocturnos')->assertDontSee('No se pudo generar')
            ->getContent();
        $this->assertStringNotContainsString('Plano-Secreto-77', $html);
        $this->assertStringNotContainsString($cred->contrasena_cifrada, $html);
        $this->assertStringNotContainsString('data-chart=', $html);
        // Solo algunas listas
        $this->actingAs($sistemas)->get(route('admin.reportes.general', ['detallado' => 1, 'listas' => ['ajustes']]))->assertOk()
            ->assertSee('Ajustes<small>', false)->assertDontSee('PC Auditoria');
        \App\Support\Boveda::reiniciar();

        $departamento = Usuario::factory()->create(['departamento_id' => Departamento::create(['nombre' => 'diesel', 'activo' => true])->id]);
        $this->actingAs($departamento)->get(route('admin.reportes.general'))->assertForbidden();
    }
}
