<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Departamento;
use App\Models\DocumentoCapacitacion;
use App\Models\DocumentoMantenimiento;
use App\Models\Ingeniero;
use App\Models\MovimientoDepartamento;
use App\Models\Operador;
use App\Models\RevisionAdeudo;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PermisosDocumentosAdeudosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    private Usuario $sistemas;

    private Usuario $diesel;

    private Departamento $depDiesel;

    private Departamento $depTaller;

    private Unidad $unit;

    private Operador $op;

    protected function setUp(): void
    {
        parent::setUp();
        config(['seguridad.firma_app_secreto' => null]);
        $zone = Zona::create(['nombre' => 'citrus', 'activo' => true]);
        $this->unit = Unidad::create(['numero_economico' => '139', 'zona_id' => $zone->id, 'activo' => true]);
        $this->op = Operador::create(['clave_operador' => '13284', 'nombre_completo' => 'Antonio Maldonado', 'activo' => true]);
        $this->depDiesel = Departamento::create(['nombre' => 'diesel', 'activo' => true]);
        $this->depTaller = Departamento::create(['nombre' => 'taller', 'activo' => true]);
        $this->admin = Usuario::factory()->admin()->create();
        $this->sistemas = Usuario::factory()->sistemas()->create();
        $this->diesel = Usuario::factory()->create(['departamento_id' => $this->depDiesel->id]);
    }

    public function test_departamento_solo_ve_entradas_y_salidas_de_su_departamento(): void
    {
        $this->actingAs($this->diesel)->get(route('admin.dashboard'))->assertRedirect(route('admin.movimientos.index'));
        $menu = $this->actingAs($this->diesel)->get(route('admin.movimientos.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('Tablero de ajustes', $menu);
        $this->assertStringNotContainsString('Usuarios', $menu);
        foreach (['admin.ajustes.index', 'admin.unidades.index', 'admin.documentos-mantenimiento.index', 'admin.inventario.index', 'admin.ajustes.tablero', 'admin.importar.index'] as $ruta) {
            $this->actingAs($this->diesel)->get(route($ruta))->assertForbidden();
        }

        // Solo puede registrar en su propio departamento
        $this->actingAs($this->diesel)->post(route('admin.movimientos.store'), [
            'unidad_id' => $this->unit->hashid, 'departamento_id' => $this->depTaller->hashid, 'tipo' => 'entrada', 'fecha_hora' => now()->subMinute()->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('departamento_id');
        $this->actingAs($this->diesel)->post(route('admin.movimientos.store'), [
            'unidad_id' => $this->unit->hashid, 'departamento_id' => $this->depDiesel->hashid, 'tipo' => 'entrada', 'fecha_hora' => now()->subMinute()->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, MovimientoDepartamento::where('departamento_id', $this->depDiesel->id)->count());
    }

    public function test_sistemas_todo_menos_borrar_y_usuarios(): void
    {
        $this->actingAs($this->sistemas)->get(route('admin.ajustes.tablero'))->assertOk();
        $this->actingAs($this->sistemas)->get(route('admin.importar.index'))->assertOk();
        $this->actingAs($this->sistemas)->get(route('admin.usuarios-app.index'))->assertForbidden();
        $html = $this->actingAs($this->sistemas)->get(route('admin.operadores.index'))->getContent();
        $this->assertStringNotContainsString('bi-trash3', $html, 'Sistemas no ve botones de borrar');
        $this->actingAs($this->sistemas)->delete(route('admin.operadores.destroy', $this->op))->assertForbidden();
        $this->assertTrue(Operador::whereKey($this->op->id)->exists());

        $this->assertStringContainsString('bi-trash3', $this->actingAs($this->admin)->get(route('admin.operadores.index'))->getContent());
    }

    public function test_app_limita_por_rol_actual(): void
    {
        Sanctum::actingAs($this->diesel, $this->diesel->habilidadesApp());
        $this->getJson('/api/inventario')->assertForbidden();
        $this->getJson('/api/rondines')->assertForbidden();
        $this->getJson('/api/movimientos')->assertOk();
        $perfil = $this->getJson('/api/perfil');
        $this->assertEqualsCanonicalizing(['catalogos:leer', 'movimientos:escribir'], $perfil->json('data.habilidades'));

        // Un token viejo con todos los permisos deja de servir si el rol ya no los tiene
        Sanctum::actingAs($this->diesel, ['*']);
        $this->getJson('/api/inventario')->assertForbidden();

        Sanctum::actingAs($this->sistemas, $this->sistemas->habilidadesApp());
        $this->getJson('/api/inventario')->assertOk();
    }

    public function test_mantenimiento_unidad_y_persona_independientes(): void
    {
        $base = ['unidad_id' => $this->unit->hashid, 'tecnologias' => ['telpo'], 'fecha' => today()->toDateString(), 'hora' => '10:00', 'vigente' => '1'];

        $this->actingAs($this->sistemas)->post(route('admin.documentos-mantenimiento.store'), $base + ['persona_tipo' => 'operador'])
            ->assertSessionHasErrors('operador_id');

        $this->actingAs($this->sistemas)->post(route('admin.documentos-mantenimiento.store'), $base + ['persona_tipo' => 'operador', 'operador_id' => $this->op->hashid])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->op->id, DocumentoMantenimiento::latest('id')->first()->operador_id);

        $this->actingAs($this->sistemas)->post(route('admin.documentos-mantenimiento.store'), $base + ['persona_tipo' => 'posturero', 'persona_nombre' => 'Luis Perez'])
            ->assertSessionHasNoErrors();
        $doc = DocumentoMantenimiento::latest('id')->first();
        $this->assertNull($doc->operador_id);
        $this->assertSame('Luis Perez', $doc->persona_visible);
        $this->actingAs($this->sistemas)->get(route('admin.documentos-mantenimiento.pdf', $doc))->assertOk();
    }

    public function test_capacitacion_nuevo_ingreso_se_da_de_alta(): void
    {
        $this->actingAs($this->sistemas)->post(route('admin.documentos-capacitacion.store'), [
            'unidad_id' => $this->unit->hashid, 'persona_tipo' => 'nuevo_ingreso', 'persona_nombre' => 'Mario Lopez',
            'fecha' => today()->toDateString(), 'hora' => '09:00', 'vigente' => '1',
        ])->assertSessionHasErrors('persona_clave');

        $this->actingAs($this->sistemas)->post(route('admin.documentos-capacitacion.store'), [
            'unidad_id' => $this->unit->hashid, 'persona_tipo' => 'nuevo_ingreso', 'persona_nombre' => 'Mario Lopez', 'persona_clave' => '14999',
            'fecha' => today()->toDateString(), 'hora' => '09:00', 'vigente' => '1',
        ])->assertSessionHasNoErrors();
        $nuevo = Operador::where('clave_operador', '14999')->firstOrFail();
        $this->assertSame($nuevo->id, DocumentoCapacitacion::firstOrFail()->operador_id);
    }

    public function test_app_anterior_sin_persona_usa_el_operador_asignado(): void
    {
        \App\Models\AsignacionOperadorUnidad::create(['operador_id' => $this->op->id, 'unidad_id' => $this->unit->id, 'fecha_inicio' => today()->subMonth(), 'vigente' => true]);
        Sanctum::actingAs($this->sistemas, $this->sistemas->habilidadesApp());
        $this->postJson('/api/documentos/mantenimiento', [
            'unidad_id' => $this->unit->hashid, 'tecnologias' => ['gps'], 'fecha' => today()->toDateString(), 'hora' => '11:00',
        ])->assertCreated();
        $this->assertSame($this->op->id, DocumentoMantenimiento::firstOrFail()->operador_id);
    }

    public function test_revision_de_adeudo_e_historial(): void
    {
        $this->actingAs($this->sistemas)->post(route('admin.ingenieros.store'), ['nombres' => 'Yair', 'apellidos' => 'Romero', 'clave' => '12A4', 'activo' => '1'])
            ->assertSessionHasErrors('clave');
        $this->actingAs($this->sistemas)->post(route('admin.ingenieros.store'), ['nombres' => 'Yair', 'apellidos' => 'Romero P.', 'clave' => '1234', 'activo' => '1'])
            ->assertSessionHasNoErrors();
        $ing = Ingeniero::firstOrFail();

        Ajuste::create(['fecha' => today()->subDays(3), 'hora' => '10:00', 'monto_total' => 250, 'operador_id' => $this->op->id, 'unidad_id' => $this->unit->id, 'firmado' => true]);

        $datos = [
            'operador_id' => $this->op->hashid, 'unidad_id' => $this->unit->hashid, 'ingeniero_id' => $ing->hashid,
            'fecha_adeudo' => today()->subDays(2)->toDateString(), 'fecha_revision' => today()->toDateString(), 'hora_revision' => '12:30',
            'monto_reclamado' => '450.50', 'dejo_80_efectivo' => '1', 'tiene_tarea' => '0', 'revision_opto' => '0', 'revision_videos' => '0',
            'dictamen' => 'pendiente',
        ];
        $this->actingAs($this->sistemas)->post(route('admin.revisiones-adeudo.store'), $datos)->assertSessionHasErrors('revision_videos');
        $this->actingAs($this->sistemas)->post(route('admin.revisiones-adeudo.store'), ['revision_videos' => '1'] + $datos)->assertSessionHasNoErrors();

        $revision = RevisionAdeudo::firstOrFail();
        $this->assertNull($revision->monto_ajustado);
        // El total ajustado no puede superar lo que reclama
        $this->actingAs($this->sistemas)->put(route('admin.revisiones-adeudo.update', $revision), ['revision_videos' => '1', 'monto_ajustado' => '500'] + $datos)
            ->assertSessionHasErrors('monto_ajustado');
        $this->actingAs($this->sistemas)->put(route('admin.revisiones-adeudo.update', $revision), ['revision_videos' => '1', 'monto_ajustado' => '300'] + $datos)
            ->assertSessionHasNoErrors();
        $revision->refresh();
        $this->assertSame('300.00', (string) $revision->monto_ajustado);
        $this->assertSame(150.5, $revision->monto_no_ajustado);
        $this->actingAs($this->sistemas)->get(route('admin.revisiones-adeudo.index'))->assertOk()->assertSee('$300.00');
        $this->assertTrue($revision->dejo_80_efectivo);
        $this->assertFalse($revision->tiene_tarea);
        $this->actingAs($this->sistemas)->get(route('admin.revisiones-adeudo.show', $revision))->assertOk()->assertSee('RAD-');
        $this->actingAs($this->sistemas)->get(route('admin.revisiones-adeudo.pdf', $revision))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->sistemas)->get(route('admin.revisiones-adeudo.index'))->assertOk();

        $this->actingAs($this->sistemas)->getJson(route('admin.operadores.historial', $this->op))
            ->assertOk()->assertJson(['ajustes' => 1, 'revisiones_adeudo' => 1]);

        // Ingeniero con revisiones: el admin lo desactiva en lugar de borrarlo
        $this->actingAs($this->admin)->delete(route('admin.ingenieros.destroy', $ing))->assertRedirect();
        $this->assertFalse($ing->fresh()->activo);
    }
}
