<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AreaCredencial;
use App\Enums\TipoCredencial;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ConfirmarGestor;
use App\Http\Requests\CredencialRequest;
use App\Http\Requests\ImportarCsvRequest;
use App\Models\Credencial;
use App\Services\BitacoraService;
use App\Services\GestorContrasenasService;
use App\Support\Boveda;
use App\Support\LectorCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

/**
 * Gestor de contraseñas de acceso (equipos, DVR, redes, correos y plataformas).
 * Las contraseñas se guardan cifradas y solo se muestran al confirmar la contraseña propia;
 * cada consulta queda en la bitacora.
 */
class CredencialController extends Controller
{
    public function __construct(private GestorContrasenasService $gestor)
    {
    }

    public function index(Request $request)
    {
        $filtros = $request->only(['search', 'area', 'tipo', 'estado']);
        $base = Credencial::filtrar($filtros);

        return view('admin.credenciales.index', [
            'credenciales' => (clone $base)->with('inventario')->orderBy('tipo')->orderBy('nombre_equipo')->orderBy('usuario')->paginate(30)->withQueryString(),
            'conteos' => Credencial::selectRaw('tipo, COUNT(*) as total')->groupBy('tipo')->pluck('total', 'tipo'),
            'total' => Credencial::count(),
            'sinContrasena' => Credencial::whereNull('contrasena_cifrada')->count(),
            'areas' => AreaCredencial::opciones(),
            'tipos' => TipoCredencial::opciones(),
            'bovedaLista' => Boveda::disponible(),
        ]);
    }

    public function create()
    {
        return view('admin.credenciales.form', $this->datosFormulario(new Credencial(['tipo' => TipoCredencial::EquipoComputo, 'area' => AreaCredencial::Sistemas])));
    }

    public function store(CredencialRequest $request)
    {
        abort_unless(Boveda::disponible(), 503, 'Falta configurar GESTOR_CLAVE en el servidor.');
        [$credencial, $aviso] = DB::transaction(fn () => $this->gestor->guardar(new Credencial(), $request->validated(), $request->user()->id));
        BitacoraService::registrar('credencial.creada', $credencial);

        return redirect()->route('admin.credenciales.show', $credencial)->with('success', trim('Acceso guardado. ' . $aviso));
    }

    public function show(Credencial $credencial)
    {
        return view('admin.credenciales.show', [
            'credencial' => $credencial->load(['inventario', 'editor']),
            'bovedaLista' => Boveda::disponible(),
            'segundos' => config('gestor.segundos_visible'),
        ]);
    }

    public function edit(Credencial $credencial)
    {
        return view('admin.credenciales.form', $this->datosFormulario($credencial->load('inventario')));
    }

    public function update(CredencialRequest $request, Credencial $credencial)
    {
        abort_unless(Boveda::disponible(), 503, 'Falta configurar GESTOR_CLAVE en el servidor.');
        $datos = $request->validated();
        // Las notas solo se reemplazan si se escribio algo o se pidio borrarlas
        $cambiarNotas = $request->filled('notas') || $request->boolean('borrar_notas');
        [$credencial, $aviso] = DB::transaction(fn () => $this->gestor->guardar($credencial, $datos, $request->user()->id, $cambiarNotas));
        BitacoraService::registrar('credencial.actualizada', $credencial, ['cambio_contrasena' => $request->filled('contrasena')]);

        return redirect()->route('admin.credenciales.show', $credencial)->with('success', trim('Acceso actualizado. ' . $aviso));
    }

    public function destroy(Credencial $credencial)
    {
        BitacoraService::registrar('credencial.eliminada', $credencial, ['nombre_equipo' => $credencial->nombre_equipo, 'usuario' => $credencial->usuario]);
        $credencial->delete();

        return redirect()->route('admin.credenciales.index')->with('success', 'Acceso eliminado.');
    }

    /** Devuelve la contraseña descifrada (requiere confirmacion reciente). */
    public function revelar(Request $request, Credencial $credencial)
    {
        if (! Boveda::disponible()) {
            return response()->json(['message' => 'Falta configurar GESTOR_CLAVE en el servidor.'], 503);
        }
        $contrasena = $credencial->contrasena();
        if ($credencial->tiene_contrasena && $contrasena === null) {
            return response()->json(['message' => 'No se pudo descifrar: la GESTOR_CLAVE no es la misma con la que se guardo.'], 409);
        }
        BitacoraService::registrar('credencial.consultada', $credencial);

        return response()->json([
            'contrasena' => $contrasena,
            'notas' => $request->boolean('notas') ? $credencial->notas() : null,
            'segundos' => config('gestor.segundos_visible'),
        ])->header('Cache-Control', 'no-store');
    }

    /** Consulta en vivo si el numero de serie ya esta en inventario. */
    public function serie(Request $request)
    {
        $item = $this->gestor->buscarSerie((string) $request->query('numero'));

        return response()->json($item ? [
            'encontrado' => true,
            'clave' => $item->clave_inventario ?: 'Folio ' . ($item->folio_inventario ?? $item->id),
            'nombre' => $item->nombre,
            'responsable' => $item->nombre_recibe,
            'url' => route('admin.inventario.show', $item),
        ] : ['encontrado' => false]);
    }

    public function confirmar(Request $request)
    {
        return view('admin.credenciales.confirmar', ['volver' => $this->volver($request)]);
    }

    public function confirmarGuardar(Request $request)
    {
        $llave = 'gestor-confirmar:' . $request->user()->id;
        if (RateLimiter::tooManyAttempts($llave, 5)) {
            return back()->withErrors(['password' => 'Demasiados intentos. Espera un minuto.']);
        }
        $request->validate(['password' => ['required', 'string']]);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            RateLimiter::hit($llave, 60);
            BitacoraService::registrar('credencial.confirmacion_fallida');

            return back()->withErrors(['password' => 'La contraseña no es correcta.']);
        }
        RateLimiter::clear($llave);
        $request->session()->put(ConfirmarGestor::SESION, now()->timestamp);

        return redirect($this->volver($request));
    }

    /** Importa accesos desde CSV (las contraseñas se cifran al guardarse). */
    public function importar(ImportarCsvRequest $request)
    {
        if (! Boveda::disponible()) {
            return back()->with('error', 'Antes de importar configura GESTOR_CLAVE en el archivo .env (php artisan lusa:gestor-clave).');
        }
        try {
            $lector = new LectorCsv($request->file('archivo')->getRealPath());
            $nuevos = $actualizados = 0;
            $errores = [];
            foreach ($lector->filas(['tipo', 'nombre_equipo', 'area']) as $linea => $fila) {
                $tipo = TipoCredencial::tryFrom($fila['tipo']);
                $area = AreaCredencial::tryFrom($fila['area']);
                if (! $tipo || ! $area || $fila['nombre_equipo'] === '') {
                    $errores[] = "Linea {$linea}: tipo, area o nombre del equipo no validos.";

                    continue;
                }
                $usuario = ($fila['usuario'] ?? '') !== '' ? $fila['usuario'] : null;
                $credencial = Credencial::where('tipo', $tipo->value)->where('nombre_equipo', $fila['nombre_equipo'])
                    ->where(fn ($q) => $usuario === null ? $q->whereNull('usuario') : $q->where('usuario', $usuario))->first();
                $existia = (bool) $credencial;
                $datos = [
                    'tipo' => $tipo->value, 'nombre_equipo' => mb_substr($fila['nombre_equipo'], 0, 150), 'usuario' => $usuario ? mb_substr($usuario, 0, 190) : null,
                    'area' => $area->value, 'area_detalle' => ($fila['area_detalle'] ?? '') ?: null,
                    'pertenece_a' => ($fila['pertenece_a'] ?? '') ?: null, 'direccion' => ($fila['direccion'] ?? '') ?: null,
                    'numero_serie' => ($fila['numero_serie'] ?? '') ?: null,
                    'responsable_clave' => ($fila['responsable_clave'] ?? '') ?: null, 'responsable_nombre' => ($fila['responsable_nombre'] ?? '') ?: null,
                    'contrasena' => ($fila['contrasena'] ?? '') ?: null,
                    'notas' => ($fila['notas'] ?? '') ?: null,
                ];
                DB::transaction(fn () => $this->gestor->guardar($credencial ?? new Credencial(), $datos, $request->user()->id, $datos['notas'] !== null || ! $existia));
                $existia ? $actualizados++ : $nuevos++;
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['archivo' => $e->getMessage()]);
        }
        BitacoraService::registrar('importacion.credenciales', null, ['nuevos' => $nuevos, 'actualizados' => $actualizados, 'errores' => count($errores)]);

        return redirect()->route('admin.credenciales.index')
            ->with('success', "Se guardaron {$nuevos} accesos nuevos y se actualizaron {$actualizados}." . ($errores ? ' ' . count($errores) . ' con error.' : '') . ' Borra el archivo CSV de tu computadora.')
            ->with('errores', $errores);
    }

    private function volver(Request $request): string
    {
        $volver = (string) $request->input('volver', '');
        // Solo se regresa a paginas del propio panel
        $base = url('/admin');

        return str_starts_with($volver, $base) ? $volver : route('admin.credenciales.index');
    }

    private function datosFormulario(Credencial $credencial): array
    {
        return [
            'credencial' => $credencial,
            'areas' => AreaCredencial::opciones(),
            'tipos' => TipoCredencial::opciones(),
            'bovedaLista' => Boveda::disponible(),
        ];
    }
}
