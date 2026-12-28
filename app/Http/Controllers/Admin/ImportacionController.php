<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoriaInventario;
use App\Enums\EstadoInventario;
use App\Enums\DispositivoRevision;
use App\Enums\EstadoActividad;
use App\Enums\EstadoRevision;
use App\Enums\TipoTecnologia;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportarCsvRequest;
use App\Models\ActividadGeneral;
use App\Models\Ajuste;
use App\Models\Departamento;
use App\Models\Inventario;
use App\Models\Operador;
use App\Models\RevisionOptocontrol;
use App\Models\Tecnologia;
use App\Models\Unidad;
use App\Models\Zona;
use App\Services\AsignacionService;
use App\Services\BitacoraService;
use App\Services\RegistroTecnologiaService;
use App\Services\ResolutorOperador;
use App\Support\LectorCsv;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportacionController extends Controller
{
    public function __construct(private readonly AsignacionService $asignaciones) {}

    public function index()
    {
        return view('admin.importacion.index', ['tipos' => TipoTecnologia::cases()]);
    }

    public function unidades(ImportarCsvRequest $request)
    {
        return $this->procesar($request, ['numero_economico', 'zona'], function (array $fila, int $linea) {
            if ($fila['numero_economico'] === '') {
                return "Linea {$linea}: numero economico vacio.";
            }
            $nombre = ($fila['nombre_unidad'] ?? '') ?: null;
            $existente = Unidad::where('numero_economico', $fila['numero_economico'])->first();
            if ($existente) {
                // Solo completa el apodo si estaba vacio
                if ($nombre && ! $existente->nombre_unidad) {
                    $existente->update(['nombre_unidad' => $nombre]);
                }

                return self::omitida("Linea {$linea}: la unidad {$fila['numero_economico']} ya existe.");
            }
            if ($fila['zona'] === '') {
                return "Linea {$linea}: la unidad {$fila['numero_economico']} no trae zona.";
            }
            Unidad::create([
                'numero_economico' => $fila['numero_economico'],
                'nombre_unidad' => $nombre,
                'zona_id' => $this->zona($fila['zona'])->id,
                'activo' => LectorCsv::booleano($fila['activo'] ?? null),
            ]);

            return null;
        }, 'unidades');
    }

    public function operadores(ImportarCsvRequest $request)
    {
        return $this->procesar($request, ['clave_operador', 'nombre_completo'], function (array $fila, int $linea) {
            if ($fila['clave_operador'] === '' || $fila['nombre_completo'] === '') {
                return "Linea {$linea}: clave o nombre vacio.";
            }
            if (Operador::where('clave_operador', $fila['clave_operador'])->exists()) {
                return self::omitida("Linea {$linea}: el operador {$fila['clave_operador']} ya existe.");
            }
            $operador = Operador::create([
                'clave_operador' => $fila['clave_operador'],
                'nombre_completo' => $fila['nombre_completo'],
                'activo' => LectorCsv::booleano($fila['activo'] ?? null),
            ]);
            $economico = $fila['numero_economico'] ?? '';
            if ($economico !== '') {
                $unidad = Unidad::where('numero_economico', $economico)->first();
                if (! $unidad) {
                    return "Linea {$linea}: operador creado, pero la unidad {$economico} no existe.";
                }
                $this->asignaciones->asignar($unidad, $operador);
            }

            return null;
        }, 'operadores');
    }

    /**
     * Actualiza que operador trae que unidad. Solo toca las unidades del archivo;
     * las demas asignaciones se quedan como estan. Si el operador no existe se da de alta.
     */
    public function asignaciones(ImportarCsvRequest $request)
    {
        $vistos = [];

        return $this->procesar($request, ['clave_operador', 'numero_economico'], function (array $fila, int $linea) use (&$vistos) {
            $clave = $fila['clave_operador'];
            $economico = $fila['numero_economico'];
            if ($clave === '' || $economico === '') {
                return "Linea {$linea}: falta la clave del operador o el numero economico.";
            }
            if (isset($vistos[$clave])) {
                return "Linea {$linea}: el operador {$clave} ya se asigno a la unidad {$vistos[$clave]} en este archivo; un operador solo puede traer una unidad.";
            }
            $unidad = Unidad::where('numero_economico', $economico)->first();
            if (! $unidad) {
                return "Linea {$linea}: la unidad {$economico} no existe.";
            }
            $operador = Operador::where('clave_operador', $clave)->first();
            $creado = false;
            if (! $operador) {
                if (($fila['nombre_completo'] ?? '') === '') {
                    return "Linea {$linea}: el operador {$clave} no existe y no trae nombre para darlo de alta.";
                }
                $operador = Operador::create(['clave_operador' => $clave, 'nombre_completo' => $fila['nombre_completo'], 'activo' => true]);
                $creado = true;
            } elseif (! $operador->activo) {
                $operador->update(['activo' => true]);
            }
            $vistos[$clave] = $economico;

            $anterior = $unidad->asignacionVigente()->with('operador')->first();
            if ($anterior && $anterior->operador_id === $operador->id) {
                return self::omitida("Linea {$linea}: {$economico} ya tenia a {$clave}.");
            }
            $this->asignaciones->asignar($unidad, $operador);

            $partes = ["Unidad {$economico}: ahora la trae {$clave}"];
            if ($anterior?->operador) {
                $partes[] = "antes {$anterior->operador->clave_operador}";
            }
            if ($creado) {
                $partes[] = 'operador dado de alta';
            }

            return self::aviso("Linea {$linea}: " . implode(', ', $partes) . '.');
        }, 'asignaciones');
    }

    /**
     * Registro de equipos (Telpos, GPS, radios...). Se actualiza por codigo o IMEI;
     * la unidad es opcional (equipo en almacen, devuelto o fuera de unidad).
     */
    public function tecnologias(ImportarCsvRequest $request)
    {
        $service = new RegistroTecnologiaService();

        return $this->procesar($request, ['tipo'], function (array $fila, int $linea) use ($request, $service) {
            $tipo = TipoTecnologia::tryFrom(mb_strtolower($fila['tipo']));
            if (! $tipo) {
                return "Linea {$linea}: tipo '{$fila['tipo']}' invalido.";
            }
            $unidad = null;
            if (($fila['numero_economico'] ?? '') !== '') {
                $unidad = Unidad::where('numero_economico', $fila['numero_economico'])->first();
                if (! $unidad) {
                    return "Linea {$linea}: la unidad '{$fila['numero_economico']}' no existe (importa primero las unidades).";
                }
            }
            $texto = fn (string $campo, int $max) => mb_substr($fila[$campo] ?? '', 0, $max) ?: null;
            $detalle = [];
            foreach (array_keys($tipo->campos()) as $campo) {
                $detalle[$campo] = $texto($campo, 100);
            }
            [$registro, $creado] = $service->registrar($tipo, $unidad, [
                'codigo' => $texto('codigo', 20),
                'numero_serie' => $texto('numero_serie', 100),
                'modelo' => $texto('modelo', 100),
                'fecha_instalacion' => self::fecha($fila['fecha_instalacion'] ?? ''),
                'ubicacion' => $texto('ubicacion', 150),
                'observaciones' => $texto('observaciones', 3000),
                'nombre' => $texto('nombre', 100),
                'activo' => LectorCsv::booleano($fila['activo'] ?? null),
            ], $detalle, $request->user()->id);

            $etiqueta = trim($tipo->etiqueta() . ' ' . ($registro->codigo ?? ''));
            if ($service->avisos) {
                return self::aviso("Linea {$linea} ({$etiqueta}): " . implode('; ', $service->avisos) . '.');
            }

            return $creado ? null : self::omitida("Linea {$linea}: {$etiqueta} ya existia, se actualizo.");
        }, 'tecnologias');
    }

    /**
     * Ajustes TELPO. Si el folio ya existe solo completa campos vacios;
     * sin folio se evita duplicar por unidad + fecha + hora + monto.
     */
    public function ajustes(ImportarCsvRequest $request)
    {
        $operadores = new ResolutorOperador();

        return $this->procesar($request, ['fecha', 'monto_total', 'numero_economico'], function (array $fila, int $linea) use ($request, $operadores) {
            $unidad = Unidad::where('numero_economico', $fila['numero_economico'])->first();
            if (! $unidad) {
                return "Linea {$linea}: la unidad {$fila['numero_economico']} no existe (importa primero las unidades).";
            }
            $fecha = self::fecha($fila['fecha']);
            $hora = self::hora($fila['hora'] ?? '') ?? '00:00';
            if (! $fecha || ! is_numeric($fila['monto_total'])) {
                return "Linea {$linea}: fecha o monto invalido.";
            }
            $folio = ($fila['folio'] ?? '') ?: null;
            $extras = array_filter([
                'observaciones' => $fila['observaciones'] ?? '',
                'ingeniero' => $fila['ingeniero'] ?? '',
                'archivo_origen' => mb_substr($fila['archivo_origen'] ?? '', 0, 255),
            ], fn ($v) => $v !== '');

            $existente = $folio
                ? Ajuste::where('folio', $folio)->first()
                : Ajuste::whereNull('folio')->where('unidad_id', $unidad->id)->whereDate('fecha', $fecha)
                    ->whereTime('hora', '=', "{$hora}:00")->where('monto_total', $fila['monto_total'])->first();
            if ($existente) {
                $faltantes = array_filter($extras, fn ($v, $k) => blank($existente->{$k}), ARRAY_FILTER_USE_BOTH);
                $faltantes && $existente->update($faltantes);

                return self::omitida("Linea {$linea}: el ajuste " . ($folio ?? 'sin folio') . ' ya estaba registrado' . ($faltantes ? ' (se completaron datos).' : '.'));
            }

            $operador = $operadores->resolver(($fila['clave_operador'] ?? '') ?: null, ($fila['operador'] ?? '') ?: null);
            if (! $operador) {
                return "Linea {$linea}: no se pudo identificar al operador (clave '{$fila['clave_operador']}', nombre '{$fila['operador']}').";
            }
            $ajuste = Ajuste::create([
                'folio' => $folio,
                'fecha' => $fecha,
                'hora' => $hora,
                'monto_total' => $fila['monto_total'],
                'operador_id' => $operador->id,
                'unidad_id' => $unidad->id,
                'zona_id' => $unidad->zona_id,
                'firmado' => LectorCsv::booleano($fila['firmado'] ?? null, false),
                'created_by' => $request->user()->id,
            ] + $extras);

            return $operadores->avisos
                ? self::aviso("Linea {$linea} (folio {$ajuste->folio_visible}): " . implode('; ', $operadores->avisos) . '.')
                : null;
        }, 'ajustes');
    }

    /** Bitacora de optocontrol (Hoja1 de Actividades). */
    public function revisiones(ImportarCsvRequest $request)
    {
        $unidades = Unidad::with('zona:id,nombre')->get(['id', 'numero_economico', 'nombre_unidad', 'zona_id'])->keyBy('numero_economico');

        return $this->procesar($request, ['disp', 'numero_economico', 'fecha_reporte', 'problema'], function (array $fila, int $linea) use ($request, $unidades) {
            $unidad = $unidades->get($fila['numero_economico']);
            if (! $unidad) {
                return "Linea {$linea}: la unidad {$fila['numero_economico']} no existe (importa primero las unidades).";
            }
            $disp = DispositivoRevision::tryFrom(mb_strtolower($fila['disp']));
            $fecha = self::fecha($fila['fecha_reporte']);
            if (! $disp || ! $fecha) {
                return "Linea {$linea}: dispositivo '{$fila['disp']}' o fecha invalidos.";
            }
            $entrada = self::hora($fila['hora_entrada'] ?? '');
            $salida = self::hora($fila['hora_salida'] ?? '');
            $problema = $fila['problema'] ?: '(sin descripcion)';

            $duplicada = RevisionOptocontrol::where('unidad_id', $unidad->id)->where('disp', $disp->value)
                ->whereDate('fecha_reporte', $fecha)->where('problema', $problema)
                ->when($entrada, fn ($q) => $q->whereTime('hora_entrada', '=', "{$entrada}:00"), fn ($q) => $q->whereNull('hora_entrada'))
                ->exists();
            if ($duplicada) {
                return self::omitida("Linea {$linea}: revision ya registrada.");
            }
            $horas = is_numeric($fila['tiempo_estancia'] ?? null) ? (float) $fila['tiempo_estancia'] : null;
            if ($horas === null && $entrada && $salida) {
                $horas = round(Carbon::createFromFormat('H:i', $entrada)->diffInMinutes(Carbon::createFromFormat('H:i', $salida)) / 60, 2);
            }
            // El apodo del Excel completa el catalogo si la unidad no lo tenia
            if (($fila['nombre_unidad'] ?? '') !== '' && ! $unidad->nombre_unidad) {
                $unidad->update(['nombre_unidad' => $fila['nombre_unidad']]);
            }
            RevisionOptocontrol::create([
                'disp' => $disp,
                'unidad_id' => $unidad->id,
                'fecha_reporte' => $fecha,
                'hora_entrada' => $entrada,
                'hora_salida' => $salida,
                'ruta' => ($fila['ruta'] ?? '') ?: ucfirst((string) $unidad->zona?->nombre),
                'problema' => $problema,
                'solucion' => ($fila['solucion'] ?? '') ?: null,
                'status' => EstadoRevision::tryFrom(mb_strtolower($fila['status'] ?? '')) ?? EstadoRevision::Pendiente,
                'tiempo_estancia' => $horas,
                'responsable' => ($fila['responsable'] ?? '') ?: null,
                'created_by' => $request->user()->id,
            ]);

            return null;
        }, 'revisiones');
    }

    /** Actividades generales del departamento (Hoja3 de Actividades). */
    public function actividades(ImportarCsvRequest $request)
    {
        return $this->procesar($request, ['fecha', 'area'], function (array $fila, int $linea) use ($request) {
            $fecha = self::fecha($fila['fecha']);
            if (! $fecha) {
                return "Linea {$linea}: fecha invalida.";
            }
            $datos = [
                'fecha' => $fecha,
                'area' => mb_substr($fila['area'] ?: 'Sin area', 0, 150),
                'problema' => ($fila['problema'] ?? '') ?: null,
                'solucion' => ($fila['solucion'] ?? '') ?: null,
            ];
            if (! $datos['problema'] && ! $datos['solucion']) {
                return "Linea {$linea}: sin problema ni solucion.";
            }
            $existe = ActividadGeneral::whereDate('fecha', $fecha)->where('area', $datos['area'])
                ->where(fn ($q) => $datos['problema'] ? $q->where('problema', $datos['problema']) : $q->whereNull('problema'))
                ->where(fn ($q) => $datos['solucion'] ? $q->where('solucion', $datos['solucion']) : $q->whereNull('solucion'))
                ->exists();
            if ($existe) {
                return self::omitida("Linea {$linea}: actividad ya registrada.");
            }
            ActividadGeneral::create($datos + [
                'status' => EstadoActividad::tryFrom(mb_strtolower($fila['status'] ?? '')) ?? EstadoActividad::Pendiente,
                'atendio' => mb_substr($fila['atendio'] ?? '', 0, 255) ?: null,
                'created_by' => $request->user()->id,
            ]);

            return null;
        }, 'actividades');
    }

    /** Inventario de almacen. El folio del Excel (columna No) identifica cada renglon. */
    public function inventario(ImportarCsvRequest $request)
    {
        $departamentos = Departamento::pluck('id', 'nombre')->mapWithKeys(fn ($id, $n) => [mb_strtolower($n) => $id]);

        return $this->procesar($request, ['nombre', 'categoria'], function (array $fila, int $linea) use ($request, $departamentos) {
            $categoria = CategoriaInventario::tryFrom(mb_strtolower($fila['categoria'])) ?? CategoriaInventario::Otros;
            $cantidad = max(1, (int) ($fila['cantidad'] ?? 1));
            $stock = max(0, (int) ($fila['stock'] ?? 0));
            $texto = fn (string $campo, int $max) => mb_substr($fila[$campo] ?? '', 0, $max) ?: null;
            $datos = [
                'nombre' => mb_substr($fila['nombre'], 0, 100),
                'descripcion' => $texto('descripcion', 2000),
                'categoria' => $categoria,
                'marca' => $texto('marca', 100),
                'modelo' => $texto('modelo', 100),
                'numero_serie' => $texto('numero_serie', 100),
                'imei' => $texto('imei', 100),
                'sim' => $texto('sim', 100),
                'telefono' => $texto('telefono', 50),
                'cantidad' => $cantidad,
                'stock' => $stock,
                'entregado' => ($fila['entregado'] ?? '') !== '' ? max(0, (int) $fila['entregado']) : max(0, $cantidad - $stock),
                'departamento_id' => $departamentos->get(mb_strtolower($fila['departamento'] ?? '')),
                'area' => $texto('area', 100),
                'nombre_recibe' => $texto('nombre_recibe', 100),
                'clave_empleado' => $texto('clave_empleado', 50),
                'fecha_entrega' => self::fecha($fila['fecha_entrega'] ?? ''),
                'puesto' => $texto('puesto', 100),
                'sede' => $texto('sede', 100),
                'observaciones' => $texto('observaciones', 3000),
                'estado' => EstadoInventario::tryFrom(mb_strtolower($fila['estado'] ?? '')) ?? EstadoInventario::Activo,
                'unidad_medida' => $texto('unidad_medida', 15),
                'ubicacion' => $texto('ubicacion', 150),
                'mac' => $texto('mac', 50),
            ];
            $folio = ctype_digit($fila['folio_inventario'] ?? '') ? (int) $fila['folio_inventario'] : null;
            $clave = $texto('clave_inventario', 30);
            // La clave (ALM-0001, TPV-14...) identifica el renglon; el folio queda para lo importado antes
            $existente = ($clave ? Inventario::where('clave_inventario', $clave)->first() : null)
                ?? ($folio ? Inventario::where('folio_inventario', $folio)->first() : null);
            if ($existente) {
                $existente->update($datos + ['clave_inventario' => $clave ?? $existente->clave_inventario]);

                return self::omitida("Linea {$linea}: " . ($clave ?? "folio {$folio}") . ' actualizado.');
            }
            Inventario::create($datos + ['folio_inventario' => $folio, 'clave_inventario' => $clave, 'created_by' => $request->user()->id]);

            return null;
        }, 'registros de inventario');
    }

    public function plantillaTecnologias()
    {
        $columnas = ['codigo', 'tipo', 'numero_economico', 'ubicacion', 'numero_serie', 'modelo', 'fecha_instalacion', 'activo', 'observaciones', 'nombre'];
        foreach (TipoTecnologia::cases() as $tipo) {
            $columnas = array_merge($columnas, array_keys($tipo->campos()));
        }
        $columnas = array_values(array_unique($columnas));

        return response()->streamDownload(function () use ($columnas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $columnas);
            fputcsv($out, array_map(fn ($c) => match ($c) {
                'codigo' => 'A-01', 'numero_economico' => '405', 'tipo' => 'gps', 'activo' => '1', 'imei_gps' => '860000000000000', 'fecha_instalacion' => '2026-12-01', default => '',
            }, $columnas));
            fclose($out);
        }, 'plantilla_tecnologias.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Recorre el CSV fila por fila; cada fila corre en su propia transaccion
     * para que un error no revierta las filas correctas.
     * El callback devuelve null (importada), un texto (error) o un resultado
     * de self::omitida() / self::aviso().
     */
    private function procesar(ImportarCsvRequest $request, array $requeridas, callable $porFila, string $entidad)
    {
        $lector = new LectorCsv($request->file('archivo')->getRealPath());
        $importadas = 0;
        $omitidas = 0;
        $errores = [];
        $avisos = [];

        try {
            foreach ($lector->filas($requeridas) as $linea => $fila) {
                try {
                    $resultado = DB::transaction(fn () => $porFila($fila, $linea));
                    if ($resultado === null) {
                        $importadas++;
                    } elseif (is_array($resultado)) {
                        $resultado['tipo'] === 'omitida' ? $omitidas++ : $importadas++;
                        $avisos[] = $resultado['mensaje'];
                    } else {
                        $errores[] = $resultado;
                    }
                } catch (\Throwable $e) {
                    report($e);
                    $errores[] = "Linea {$linea}: no se pudo guardar.";
                }
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['archivo' => $e->getMessage()]);
        }

        BitacoraService::registrar("importacion.{$entidad}", null, ['importadas' => $importadas, 'omitidas' => $omitidas, 'errores' => count($errores)]);

        $resumen = "Se importaron {$importadas} {$entidad}."
            . ($omitidas ? " {$omitidas} ya existian." : '')
            . ($errores ? ' ' . count($errores) . ' con error.' : '');

        return back()
            ->with($importadas || $omitidas ? 'success' : 'error', $resumen)
            ->with('errores', array_slice(array_merge($errores, $avisos), 0, 300));
    }

    private static function omitida(string $mensaje): array
    {
        return ['tipo' => 'omitida', 'mensaje' => $mensaje];
    }

    private static function aviso(string $mensaje): array
    {
        return ['tipo' => 'aviso', 'mensaje' => $mensaje];
    }

    /** Acepta 2026-07-15 o 15/07/2026. */
    private static function fecha(string $valor): ?string
    {
        $valor = trim($valor);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $formato) {
            $fecha = \DateTime::createFromFormat("!{$formato}", $valor);
            if ($fecha && $fecha->format($formato) === $valor) {
                return $fecha->format('Y-m-d');
            }
        }

        return null;
    }

    private static function hora(string $valor): ?string
    {
        return preg_match('/^(\d{1,2}):(\d{2})/', trim($valor), $m) && (int) $m[1] < 24 && (int) $m[2] < 60
            ? sprintf('%02d:%02d', $m[1], $m[2])
            : null;
    }

    /** Busca la zona sin importar mayusculas; si no existe la da de alta. */
    private function zona(string $nombre): Zona
    {
        $nombre = mb_strtolower(trim($nombre));

        return Zona::whereRaw('LOWER(nombre) = ?', [$nombre])->first()
            ?? Zona::create(['nombre' => $nombre, 'activo' => true]);
    }
}
