<?php

namespace Tests\Feature;

use App\Models\ChecklistRondin;
use App\Models\RevisionOptocontrol;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RondinesTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    private Unidad $unit;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['seguridad.firma_app_secreto' => null]);
        $zone = Zona::create(['nombre' => 'reyes', 'activo' => true]);
        $this->unit = Unidad::create(['numero_economico' => '1030', 'nombre_unidad' => 'Hector', 'zona_id' => $zone->id, 'activo' => true]);
        $this->admin = Usuario::factory()->admin()->create(['nombre_completo' => 'Yair Romero']);
    }

    private function jpeg(int $w = 2400, int $h = 1800): UploadedFile
    {
        return UploadedFile::fake()->image('unidad.jpg', $w, $h);
    }

    public function test_registro_web_con_foto_y_revision_automatica(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.rondines.store'), [
            'unidad_id' => $this->unit->hashid,
            'fecha' => today()->toDateString(),
            'hora' => '02:15',
            'sin_bateria' => '0',
            'barras' => 'encendido',
            'telpo' => 'revision',
            'mdvr' => 'apagado',
            'observaciones' => 'Pantalla del Telpo congelada',
            'foto' => $this->jpeg(),
            'accion' => 'siguiente',
        ]);

        $response->assertRedirect(route('admin.rondines.create'));
        $record = ChecklistRondin::firstOrFail();
        $this->assertSame('telpo', RevisionOptocontrol::firstOrFail()->disp->value);
        $this->assertSame(1, RevisionOptocontrol::count(), 'Solo el Telpo marcado a revision abre revision');
        Storage::disk('local')->assertExists($record->foto);
        Storage::disk('local')->assertExists($record->foto_miniatura);
        [$w] = getimagesizefromstring(Storage::disk('local')->get($record->foto));
        $this->assertLessThanOrEqual(1600, $w, 'La foto se reduce');

        // Volver a marcar revision del Telpo no duplica la revision abierta
        $this->actingAs($this->admin)->post(route('admin.rondines.store'), [
            'unidad_id' => $this->unit->hashid, 'fecha' => today()->toDateString(), 'hora' => '03:00',
            'barras' => 'encendido', 'telpo' => 'revision', 'mdvr' => 'encendido',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, RevisionOptocontrol::count());
    }

    public function test_sin_bateria_no_exige_equipos_y_con_bateria_si(): void
    {
        $this->actingAs($this->admin)->post(route('admin.rondines.store'), [
            'unidad_id' => $this->unit->hashid, 'fecha' => today()->toDateString(), 'hora' => '01:00',
            'sin_bateria' => '1', 'barras' => 'encendido',
        ])->assertSessionHasNoErrors();
        $record = ChecklistRondin::firstOrFail();
        $this->assertTrue($record->sin_bateria);
        $this->assertNull($record->barras, 'Sin bateria se descartan los estados');

        $this->actingAs($this->admin)->post(route('admin.rondines.store'), [
            'unidad_id' => $this->unit->hashid, 'fecha' => today()->toDateString(), 'hora' => '01:10', 'sin_bateria' => '0',
        ])->assertSessionHasErrors(['barras', 'telpo', 'mdvr']);
    }

    public function test_vistas_reporte_y_pdf(): void
    {
        $this->actingAs($this->admin)->post(route('admin.rondines.store'), [
            'unidad_id' => $this->unit->hashid, 'fecha' => today()->toDateString(), 'hora' => '01:12',
            'barras' => 'encendido', 'telpo' => 'encendido', 'mdvr' => 'no_instalado', 'foto' => $this->jpeg(800, 600),
        ]);
        $other = Unidad::create(['numero_economico' => '121', 'zona_id' => $this->unit->zona_id, 'activo' => true]);
        $this->actingAs($this->admin)->post(route('admin.rondines.store'), [
            'unidad_id' => $other->hashid, 'fecha' => today()->toDateString(), 'hora' => '04:48', 'sin_bateria' => '1',
        ]);
        $record = ChecklistRondin::firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.rondines.index'))->assertOk()->assertSee('1030')->assertSee('Sin batería');
        $this->actingAs($this->admin)->get(route('admin.rondines.create'))->assertOk()->assertSee('Guardar y siguiente unidad');
        $this->actingAs($this->admin)->get(route('admin.rondines.edit', $record))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rondines.show', $record))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rondines.foto', [$record, 'min' => 1]))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rondines.reporte'))->assertOk()
            ->assertSee('01:12')->assertSee('04:48')->assertSee('2 unidades')->assertSee('Ing. U. Yair Romero P.');

        $pdf = $this->actingAs($this->admin)->get(route('admin.rondines.pdf', ['fecha' => today()->toDateString()]));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        file_put_contents(storage_path('app/reporte_prueba.pdf'), $pdf->getContent());
    }

    public function test_api_registro_idempotente_por_qr_con_foto_base64(): void
    {
        Sanctum::actingAs($this->admin, $this->admin->habilidadesApp());
        $this->unit->forceFill(['token_qr' => Str::random(40)])->save();
        $file = $this->jpeg(1200, 900);
        $photo = base64_encode(file_get_contents($file->getPathname()));
        $payload = [
            'uuid' => (string) Str::uuid(),
            'token_qr' => $this->unit->token_qr,
            'fecha' => today()->toDateString(),
            'hora' => '03:20',
            'sin_bateria' => false,
            'barras' => 'apagado', 'telpo' => 'encendido', 'mdvr' => 'encendido',
            'foto_base64' => 'data:image/jpeg;base64,' . $photo,
        ];

        $this->postJson('/api/rondines', $payload)->assertCreated()
            ->assertJsonPath('data.unidad.numero_economico', '1030')
            ->assertJsonPath('data.barras', 'apagado')
            ->assertJsonPath('data.tiene_foto', true);
        $this->postJson('/api/rondines', $payload)->assertOk();
        $this->assertSame(1, ChecklistRondin::count());

        $this->getJson('/api/rondines')->assertOk()->assertJsonPath('resumen.total', 1)->assertJsonPath('resumen.equipos.barras.apagado', 1);
        $pdf = $this->get('/api/rondines/pdf?fecha=' . today()->toDateString() . '&fotos=1');
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->getJson('/api/rondines/pdf?fecha=2020-01-01')->assertNotFound();
        $this->getJson('/api/rondines/catalogos')->assertOk()->assertJsonPath('estados.revision', 'Programar revisión');

        $this->postJson('/api/rondines', ['uuid' => (string) Str::uuid(), 'token_qr' => 'no-existe', 'fecha' => today()->toDateString(), 'hora' => '03:30', 'sin_bateria' => true])
            ->assertStatus(422)->assertJsonValidationErrors('unidad_id');
        $this->postJson('/api/rondines', array_merge($payload, ['uuid' => (string) Str::uuid()]))->assertCreated();
        $bad = array_merge($payload, ['uuid' => (string) Str::uuid(), 'foto_base64' => base64_encode('no soy imagen')]);
        $this->postJson('/api/rondines', $bad)->assertStatus(422);
    }

    public function test_api_firma_hmac(): void
    {
        config(['seguridad.firma_app_secreto' => 'secreto']);
        $body = json_encode(['nombre_usuario' => 'nadie', 'password' => 'x']);
        $ts = (string) time();
        $nonce = (string) Str::uuid();
        $msg = implode("\n", ['POST', '/api/login', $ts, $nonce, hash('sha256', $body)]);
        $headers = ['X-App-Timestamp' => $ts, 'X-App-Nonce' => $nonce, 'X-App-Signature' => hash_hmac('sha256', $msg, 'secreto'), 'Content-Type' => 'application/json', 'Accept' => 'application/json'];

        // Firma valida llega al controlador (credenciales malas = 422, no 401)
        $this->call('POST', '/api/login', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertStatus(422);
        // Mismo nonce repetido se rechaza
        $this->call('POST', '/api/login', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertStatus(401);
    }

    public function test_usuario_sin_habilidad_no_registra(): void
    {
        Sanctum::actingAs($this->admin, ['catalogos:leer']);
        $this->postJson('/api/rondines', ['uuid' => (string) Str::uuid()])->assertForbidden();
    }
}
