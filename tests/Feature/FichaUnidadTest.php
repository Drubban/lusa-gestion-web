<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Tecnologia;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FichaUnidadTest extends TestCase
{
    use RefreshDatabase;

    public function test_ficha_de_unidad_en_web_y_app(): void
    {
        config(['seguridad.firma_app_secreto' => null]);
        $zona = Zona::create(['nombre' => 'citrus', 'activo' => true]);
        $unidad = Unidad::create(['numero_economico' => '101', 'zona_id' => $zona->id, 'activo' => true]);
        $barras = Tecnologia::create(['tipo' => 'barras', 'unidad_id' => $unidad->id, 'activo' => true]);
        $barras->barras()->create(['id_barra' => '27794', 'telefono' => '5543424465']);
        $telpo = Tecnologia::create(['tipo' => 'telpo', 'unidad_id' => $unidad->id, 'activo' => true, 'codigo' => 'T-02']);
        $telpo->telpo()->create(['imei_telpo' => '9fe4431b6ba3970a', 'telpo' => 'T20']);

        $sistemas = Usuario::factory()->sistemas()->create();
        $html = $this->actingAs($sistemas)->get(route('admin.unidades.show', $unidad))->assertOk()
            ->assertSee('Tecnologia instalada')->assertSee('27794')->assertSee('9fe4431b6ba3970a')->assertSee('No instalado')->getContent();
        $this->actingAs($sistemas)->get(route('admin.unidades.index'))->assertOk()->assertSee('tech-ind', false);

        Sanctum::actingAs($sistemas, $sistemas->habilidadesApp());
        $json = $this->postJson('/api/unidades/consulta', ['token' => $unidad->token_qr])->assertOk()->json();
        $tipos = collect($json['tecnologias'])->keyBy('tipo');
        $this->assertTrue($tipos['barras']['instalado']);
        $this->assertSame('27794', $tipos['barras']['equipos'][0]['datos']['Id barra']);
        $this->assertFalse($tipos['gps']['instalado']);
        $this->postJson('/api/unidades/consulta', ['unidad_id' => $unidad->hashid])->assertOk()->assertJsonPath('unidad.numero_economico', '101');
        $this->postJson('/api/unidades/consulta', ['token' => 'no-existe'])->assertNotFound();

        $diesel = Usuario::factory()->create(['departamento_id' => Departamento::create(['nombre' => 'diesel', 'activo' => true])->id]);
        Sanctum::actingAs($diesel, $diesel->habilidadesApp());
        $this->postJson('/api/unidades/consulta', ['token' => $unidad->token_qr])->assertForbidden();
    }
}
