<?php

namespace Tests\Feature;

use App\Models\AsignacionOperadorUnidad;
use App\Models\Credencial;
use App\Models\Departamento;
use App\Models\Inventario;
use App\Models\Operador;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Models\Zona;
use App\Support\Boveda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GestorContrasenasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $sistemas;

    protected function setUp(): void
    {
        parent::setUp();
        config(['gestor.clave' => Boveda::generarClave()]);
        Boveda::reiniciar();
        $this->sistemas = Usuario::factory()->sistemas()->create(['password' => 'Secreta123']);
    }

    protected function tearDown(): void
    {
        Boveda::reiniciar();
        parent::tearDown();
    }

    private function datos(array $extra = []): array
    {
        return $extra + [
            'tipo' => 'equipo_computo', 'nombre_equipo' => 'PC Contabilidad', 'usuario' => 'admin', 'contrasena' => 'Clave-Muy-Secreta-9',
            'area' => 'contabilidad', 'pertenece_a' => 'Contabilidad', 'responsable_clave' => '1234', 'responsable_nombre' => 'Maria Lopez',
        ];
    }

    public function test_guarda_cifrado_y_solo_revela_tras_confirmar(): void
    {
        $this->actingAs($this->sistemas)->post(route('admin.credenciales.store'), $this->datos(['notas' => 'PIN 4455']))->assertSessionHasNoErrors();
        $credencial = Credencial::firstOrFail();

        // En la base no queda el texto plano
        $fila = DB::table('credenciales')->first();
        $this->assertStringNotContainsString('Clave-Muy-Secreta-9', $fila->contrasena_cifrada);
        $this->assertStringNotContainsString('4455', $fila->notas_cifradas);
        $this->assertSame('Clave-Muy-Secreta-9', $credencial->contrasena());

        // La lista y el detalle nunca muestran la contraseña
        $this->actingAs($this->sistemas)->get(route('admin.credenciales.index'))->assertOk()->assertDontSee('Clave-Muy-Secreta-9');
        $this->actingAs($this->sistemas)->get(route('admin.credenciales.show', $credencial))->assertOk()->assertDontSee('Clave-Muy-Secreta-9');

        // Sin confirmar: 423
        $this->actingAs($this->sistemas)->postJson(route('admin.credenciales.revelar', $credencial))->assertStatus(423);
        $this->actingAs($this->sistemas)->post(route('admin.credenciales.confirmar.guardar'), ['password' => 'incorrecta'])->assertSessionHasErrors('password');
        $this->actingAs($this->sistemas)->post(route('admin.credenciales.confirmar.guardar'), ['password' => 'Secreta123'])->assertRedirect();
        $this->actingAs($this->sistemas)->postJson(route('admin.credenciales.revelar', $credencial) . '?notas=1')
            ->assertOk()->assertJson(['contrasena' => 'Clave-Muy-Secreta-9', 'notas' => 'PIN 4455']);
        $this->assertDatabaseHas('bitacora', ['accion' => 'credencial.consultada', 'entidad_id' => $credencial->id]);

        // Editar sin escribir contraseña conserva la anterior
        $this->actingAs($this->sistemas)->put(route('admin.credenciales.update', $credencial), $this->datos(['contrasena' => '', 'usuario' => 'administrador']))->assertSessionHasNoErrors();
        $this->assertSame('Clave-Muy-Secreta-9', $credencial->fresh()->contrasena());
        $this->assertSame('PIN 4455', $credencial->fresh()->notas());
    }

    public function test_numero_de_serie_se_liga_o_da_de_alta_en_inventario(): void
    {
        $existente = Inventario::create(['nombre' => 'Laptop HP', 'categoria' => 'equipos_computo', 'estado' => 'activo', 'numero_serie' => 'ABC123', 'cantidad' => 1]);
        $this->actingAs($this->sistemas)->post(route('admin.credenciales.store'), $this->datos(['numero_serie' => ' abc123 ']))->assertSessionHasNoErrors();
        $this->assertSame($existente->id, Credencial::firstOrFail()->inventario_id);

        $this->actingAs($this->sistemas)->getJson(route('admin.credenciales.serie', ['numero' => 'ZZZ999']))->assertJson(['encontrado' => false]);
        $this->actingAs($this->sistemas)->post(route('admin.credenciales.store'), $this->datos(['nombre_equipo' => 'DVR Lavado', 'tipo' => 'dvr', 'numero_serie' => 'ZZZ999']))->assertSessionHasNoErrors();
        $nuevo = Inventario::where('numero_serie', 'ZZZ999')->firstOrFail();
        $this->assertSame('cctv', $nuevo->categoria->value);
        $this->assertSame('Maria Lopez', $nuevo->nombre_recibe);
        $this->assertStringStartsWith('GES-', $nuevo->clave_inventario);
    }

    public function test_permisos_y_sin_llave(): void
    {
        $departamento = Usuario::factory()->create(['departamento_id' => Departamento::create(['nombre' => 'diesel', 'activo' => true])->id]);
        $this->actingAs($departamento)->get(route('admin.credenciales.index'))->assertForbidden();

        $this->actingAs($this->sistemas)->post(route('admin.credenciales.store'), $this->datos())->assertSessionHasNoErrors();
        $this->actingAs($this->sistemas)->delete(route('admin.credenciales.destroy', Credencial::first()))->assertForbidden();

        // Sin GESTOR_CLAVE la pagina avisa y no permite guardar
        config(['gestor.clave' => null]);
        Boveda::reiniciar();
        $this->actingAs($this->sistemas)->get(route('admin.credenciales.index'))->assertOk()->assertSee('Falta la llave del gestor');
        $this->actingAs($this->sistemas)->post(route('admin.credenciales.store'), $this->datos(['nombre_equipo' => 'Otro']))->assertStatus(503);
    }

    public function test_importa_csv_de_accesos(): void
    {
        $csv = "tipo,nombre_equipo,usuario,contrasena,area,area_detalle,pertenece_a,direccion,numero_serie,responsable_clave,responsable_nombre,notas\n"
            . "red,BALANCEADOR,GTLusAdmin,Red-Clave-1,sistemas,,,192.168.88.1,,,,\n"
            . "correo,Ipad Taller,taller@x.com,,otra,Taller Tuzo,Taller,,,,,\n"
            . "mala,X,y,z,sistemas,,,,,,,\n";
        $archivo = UploadedFile::fake()->createWithContent('accesos.csv', $csv);
        $this->actingAs($this->sistemas)->post(route('admin.credenciales.importar'), ['archivo' => $archivo])->assertRedirect();
        $this->assertSame(2, Credencial::count());
        $this->assertSame('Red-Clave-1', Credencial::where('nombre_equipo', 'BALANCEADOR')->first()->contrasena());
        $this->assertFalse(Credencial::where('nombre_equipo', 'Ipad Taller')->first()->tiene_contrasena);

        // Volver a importar actualiza, no duplica
        $this->actingAs($this->sistemas)->post(route('admin.credenciales.importar'), ['archivo' => UploadedFile::fake()->createWithContent('accesos.csv', $csv)]);
        $this->assertSame(2, Credencial::count());
    }

    public function test_importa_asignaciones_solo_de_la_lista(): void
    {
        $zona = Zona::create(['nombre' => 'citrus', 'activo' => true]);
        $u1 = Unidad::create(['numero_economico' => '120', 'zona_id' => $zona->id, 'activo' => true]);
        $u2 = Unidad::create(['numero_economico' => '121', 'zona_id' => $zona->id, 'activo' => true]);
        $viejo = Operador::create(['clave_operador' => '11111', 'nombre_completo' => 'Viejo', 'activo' => true]);
        $otro = Operador::create(['clave_operador' => '22222', 'nombre_completo' => 'Otro', 'activo' => true]);
        AsignacionOperadorUnidad::create(['operador_id' => $viejo->id, 'unidad_id' => $u1->id, 'fecha_inicio' => today()->subMonth(), 'vigente' => true]);
        AsignacionOperadorUnidad::create(['operador_id' => $otro->id, 'unidad_id' => $u2->id, 'fecha_inicio' => today()->subMonth(), 'vigente' => true]);

        $csv = "clave_operador,nombre_completo,numero_economico\n14635,Enciso Lopez Andru Daniel,120\n14635,Enciso Lopez Andru Daniel,150\n";
        $this->actingAs($this->sistemas)->post(route('admin.importar.asignaciones'), ['archivo' => UploadedFile::fake()->createWithContent('a.csv', $csv)])->assertRedirect();

        $nuevo = Operador::where('clave_operador', '14635')->firstOrFail();
        $this->assertSame($nuevo->id, $u1->asignacionVigente()->first()->operador_id);
        // La unidad que no viene en la lista conserva su operador
        $this->assertSame($otro->id, $u2->asignacionVigente()->first()->operador_id);
    }
}
