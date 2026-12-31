<?php

namespace App\Services;

use App\Enums\AreaCredencial;
use App\Enums\CategoriaInventario;
use App\Enums\DispositivoRevision;
use App\Enums\EstadoActividad;
use App\Enums\EstadoEquipoRondin;
use App\Enums\EstadoInventario;
use App\Enums\EstadoRevision;
use App\Enums\TipoCredencial;
use App\Enums\TipoPersonaDocumento;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Listas completas para el "reporte detallado": cada lista es una tabla con titulo,
 * columnas y filas. Respeta el periodo y las zonas elegidas donde aplica.
 * Las contraseñas del gestor nunca se descifran: solo se indica que estan cifradas.
 */
class ReporteDetalladoService
{
    /** Listas disponibles (clave => titulo). */
    public const LISTAS = [
        'unidades' => 'Unidades y operador asignado',
        'inventario' => 'Inventario de sistemas',
        'ajustes' => 'Ajustes',
        'credenciales' => 'Gestor de contraseñas',
        'capacitaciones' => 'Capacitaciones',
        'mantenimientos' => 'Mantenimientos',
        'actividades' => 'Actividades generales',
        'revisiones' => 'Revisiones de optocontrol',
        'rondines' => 'Rondines nocturnos',
    ];

    /** Limite de filas por lista para que la hoja impresa no se vuelva inmanejable. */
    public const MAX_FILAS = 3000;

    public function __construct(
        private string $desde,
        private string $hasta,
        private array $zonaIds = [],
    ) {
    }

    /**
     * @param  array  $listas  claves de LISTAS a generar
     * @return array<string, array{titulo: string, columnas: array, filas: array, total: int, nota: ?string, error?: string}>
     */
    public function generar(array $listas): array
    {
        $salida = [];
        foreach ($listas as $clave) {
            if (! isset(self::LISTAS[$clave])) {
                continue;
            }
            try {
                $salida[$clave] = ['titulo' => self::LISTAS[$clave]] + $this->{$clave}();
            } catch (\Throwable $e) {
                // Una lista con error no tumba el reporte completo
                Log::warning("Reporte detallado: fallo la lista {$clave}", ['error' => $e->getMessage()]);
                $salida[$clave] = ['titulo' => self::LISTAS[$clave], 'columnas' => [], 'filas' => [], 'total' => 0, 'nota' => null,
                    'error' => 'No se pudo generar esta lista. Revisa el log del servidor.'];
            }
        }

        return $salida;
    }

    private function filtrado(): bool
    {
        return $this->zonaIds !== [];
    }

    private function fecha($valor, string $formato = 'd/m/Y'): string
    {
        return $valor ? Carbon::parse($valor)->format($formato) : '';
    }

    private function hora($valor): string
    {
        return $valor ? substr((string) $valor, 0, 5) : '';
    }

    private function dinero($valor): string
    {
        return $valor === null ? '' : '$' . number_format((float) $valor, 2);
    }

    private function etiqueta(?string $enum, $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        $caso = $enum::tryFrom((string) $valor);

        return $caso ? $caso->etiqueta() : ucfirst(str_replace('_', ' ', (string) $valor));
    }

    private function zona(?string $nombre): string
    {
        return $nombre ? ucwords($nombre) : '';
    }

    /** Arma el resultado y recorta a MAX_FILAS avisando cuantas hay en total. */
    private function tabla(array $columnas, $consulta, callable $fila): array
    {
        $total = (clone $consulta)->count();
        $filas = $consulta->limit(self::MAX_FILAS)->get()->map($fila)->all();

        return [
            'columnas' => $columnas,
            'filas' => $filas,
            'total' => $total,
            'nota' => $total > self::MAX_FILAS ? 'Se muestran los primeros ' . number_format(self::MAX_FILAS) . ' de ' . number_format($total) . ' registros. Reduce el periodo para ver el resto.' : null,
        ];
    }

    private function unidades(): array
    {
        $tecnologias = DB::table('tecnologias')->where('activo', true)
            ->selectRaw("unidad_id, STRING_AGG(DISTINCT tipo, ',') as tipos")->groupBy('unidad_id');
        $consulta = DB::table('unidades as u')
            ->leftJoin('zonas as z', 'z.id', '=', 'u.zona_id')
            ->leftJoin('asignacion_operador_unidad as a', fn ($j) => $j->on('a.unidad_id', '=', 'u.id')->where('a.vigente', true))
            ->leftJoin('operadores as o', 'o.id', '=', 'a.operador_id')
            ->leftJoinSub($tecnologias, 't', 't.unidad_id', '=', 'u.id')
            ->when($this->filtrado(), fn ($q) => $q->whereIn('u.zona_id', $this->zonaIds))
            ->select('u.numero_economico', 'u.nombre_unidad', 'u.activo', 'z.nombre as zona', 'o.clave_operador', 'o.nombre_completo', 'a.fecha_inicio', 't.tipos')
            ->orderByRaw("NULLIF(regexp_replace(u.numero_economico, '\\D', '', 'g'), '')::bigint NULLS LAST")->orderBy('u.numero_economico');

        $nombres = ['barras' => 'Barras', 'telpo' => 'Telpo', 'gps' => 'GPS', 'mdvr' => 'MDVR', 'radio' => 'Radio'];

        return $this->tabla(
            ['Unidad', 'Nombre', 'Zona', 'Clave', 'Operador asignado', 'Desde', 'Tecnologia', 'Estado'],
            $consulta,
            fn ($r) => [
                $r->numero_economico, $r->nombre_unidad, $this->zona($r->zona), $r->clave_operador ?? '', $r->nombre_completo ?? 'Sin asignar',
                $this->fecha($r->fecha_inicio),
                implode(', ', array_values(array_intersect_key($nombres, array_flip(array_filter(explode(',', (string) $r->tipos)))))),
                $r->activo ? 'Activa' : 'Inactiva',
            ],
        );
    }

    private function inventario(): array
    {
        $consulta = DB::table('inventario as i')
            ->leftJoin('departamentos as d', 'd.id', '=', 'i.departamento_id')
            ->select('i.clave_inventario', 'i.folio_inventario', 'i.categoria', 'i.nombre', 'i.marca', 'i.modelo', 'i.numero_serie', 'i.estado',
                'i.cantidad', 'i.stock', 'i.entregado', 'i.nombre_recibe', 'i.area', 'i.ubicacion', 'i.fecha_entrega', 'd.nombre as departamento')
            ->orderBy('i.categoria')->orderBy('i.nombre');

        return $this->tabla(
            ['Clave', 'Categoria', 'Articulo', 'Marca / modelo', 'Serie', 'Estado', 'Cant.', 'Stock', 'Entreg.', 'Recibe / area', 'Entrega'],
            $consulta,
            fn ($r) => [
                $r->clave_inventario ?: ($r->folio_inventario ? (string) $r->folio_inventario : ''),
                $this->etiqueta(CategoriaInventario::class, $r->categoria),
                $r->nombre,
                trim(($r->marca ?? '') . ' ' . ($r->modelo ?? '')),
                $r->numero_serie ?? '',
                $this->etiqueta(EstadoInventario::class, $r->estado),
                (string) ($r->cantidad ?? 0), (string) ($r->stock ?? 0), (string) ($r->entregado ?? 0),
                implode(' · ', array_filter([$r->nombre_recibe, $r->area ?: ($r->departamento ? ucfirst($r->departamento) : null), $r->ubicacion])),
                $this->fecha($r->fecha_entrega),
            ],
        );
    }

    private function ajustes(): array
    {
        $consulta = DB::table('ajustes as a')
            ->leftJoin('unidades as u', 'u.id', '=', 'a.unidad_id')
            ->leftJoin('operadores as o', 'o.id', '=', 'a.operador_id')
            ->leftJoin('zonas as z', 'z.id', '=', DB::raw('COALESCE(a.zona_id, u.zona_id)'))
            ->whereBetween('a.fecha', [$this->desde, $this->hasta])
            ->when($this->filtrado(), fn ($q) => $q->whereIn(DB::raw('COALESCE(a.zona_id, u.zona_id)'), $this->zonaIds))
            ->select('a.folio', 'a.fecha', 'a.hora', 'a.monto_total', 'a.firmado', 'a.ingeniero', 'u.numero_economico', 'o.clave_operador', 'o.nombre_completo', 'z.nombre as zona')
            ->orderByDesc('a.fecha')->orderByDesc('a.hora');

        return $this->tabla(
            ['Folio', 'Fecha', 'Hora', 'Unidad', 'Zona', 'Clave', 'Operador', 'Monto', 'Firmado', 'Ingeniero'],
            $consulta,
            fn ($r) => [
                $r->folio ?? '', $this->fecha($r->fecha), $this->hora($r->hora), $r->numero_economico ?? '', $this->zona($r->zona),
                $r->clave_operador ?? '', $r->nombre_completo ?? '', $this->dinero($r->monto_total), $r->firmado ? 'Si' : 'No', $r->ingeniero ?? '',
            ],
        );
    }

    private function credenciales(): array
    {
        if (! Schema::hasTable('credenciales')) {
            return ['columnas' => [], 'filas' => [], 'total' => 0, 'nota' => 'El gestor de contraseñas aun no esta instalado en este servidor.'];
        }
        // Solo se lee la existencia de la contraseña, nunca su valor ni se descifra
        $consulta = DB::table('credenciales as c')
            ->leftJoin('inventario as i', 'i.id', '=', 'c.inventario_id')
            ->select('c.tipo', 'c.nombre_equipo', 'c.usuario', DB::raw('(c.contrasena_cifrada IS NOT NULL AND c.contrasena_cifrada <> \'\') as tiene_contrasena'),
                'c.area', 'c.area_detalle', 'c.pertenece_a', 'c.numero_serie', 'c.responsable_clave', 'c.responsable_nombre', 'c.contrasena_cambiada_en', 'i.clave_inventario')
            ->orderBy('c.area')->orderBy('c.nombre_equipo');

        $resultado = $this->tabla(
            ['Tipo', 'Equipo / servicio', 'Usuario / correo', 'Contraseña', 'Area', 'Pertenece a', 'Serie / inventario', 'Responsable', 'Cambio'],
            $consulta,
            fn ($r) => [
                $this->etiqueta(TipoCredencial::class, $r->tipo),
                $r->nombre_equipo ?? '',
                $r->usuario ?? '',
                $r->tiene_contrasena ? '•••••••• (cifrada)' : 'Sin contraseña',
                trim($this->etiqueta(AreaCredencial::class, $r->area) . ($r->area_detalle ? ' · ' . $r->area_detalle : '')),
                $r->pertenece_a ?? '',
                implode(' · ', array_filter([$r->numero_serie, $r->clave_inventario])),
                trim(($r->responsable_clave ? $r->responsable_clave . ' ' : '') . ($r->responsable_nombre ?? '')),
                $this->fecha($r->contrasena_cambiada_en),
            ],
        );
        $resultado['nota'] = trim('Las contraseñas se guardan cifradas (AES-256) y no se muestran en el reporte. Para consultarlas usa el Gestor de contraseñas. ' . ($resultado['nota'] ?? ''));

        return $resultado;
    }

    /** Filtro comun de documentos por periodo y por zona de la unidad. */
    private function documentos(string $tabla)
    {
        return DB::table("{$tabla} as d")
            ->leftJoin('unidades as u', 'u.id', '=', 'd.unidad_id')
            ->leftJoin('zonas as z', 'z.id', '=', 'u.zona_id')
            ->leftJoin('operadores as o', 'o.id', '=', 'd.operador_id')
            ->leftJoin('usuarios as us', 'us.id', '=', 'd.usuario_id')
            ->whereBetween('d.fecha', [$this->desde, $this->hasta])
            ->when($this->filtrado(), fn ($q) => $q->whereIn('u.zona_id', $this->zonaIds))
            ->orderByDesc('d.fecha')->orderByDesc('d.hora');
    }

    /** Persona del documento: el operador ligado o la persona capturada (prospecto, posturero...). */
    private function persona($r): array
    {
        $tipo = $r->persona_tipo ? $this->etiqueta(TipoPersonaDocumento::class, $r->persona_tipo) : 'Operador';
        $nombre = $r->nombre_completo ?? $r->persona_nombre ?? '';
        $clave = $r->clave_operador ?? $r->persona_clave ?? '';

        return [$tipo, trim(($clave ? $clave . ' ' : '') . $nombre)];
    }

    private function capacitaciones(): array
    {
        $consulta = $this->documentos('documento_capacitacion')
            ->select('d.id', 'd.fecha', 'd.hora', 'd.tipo_capacitacion', 'd.instructor', 'd.duracion_horas', 'd.vigente', 'd.fecha_vencimiento',
                'd.persona_tipo', 'd.persona_nombre', 'd.persona_clave', 'u.numero_economico', 'z.nombre as zona', 'o.clave_operador', 'o.nombre_completo', 'us.nombre_completo as capturo');

        return $this->tabla(
            ['Folio', 'Fecha', 'Unidad', 'Zona', 'Tipo de persona', 'Persona', 'Capacitacion', 'Instructor', 'Horas', 'Vigente'],
            $consulta,
            fn ($r) => [
                'CAP-' . str_pad((string) $r->id, 6, '0', STR_PAD_LEFT), $this->fecha($r->fecha) . ' ' . $this->hora($r->hora),
                $r->numero_economico ?? '', $this->zona($r->zona), ...$this->persona($r),
                ucfirst(str_replace('_', ' ', (string) $r->tipo_capacitacion)), $r->instructor ?? $r->capturo ?? '',
                $r->duracion_horas !== null ? rtrim(rtrim(number_format((float) $r->duracion_horas, 1), '0'), '.') : '',
                $r->vigente ? ($r->fecha_vencimiento ? 'Hasta ' . $this->fecha($r->fecha_vencimiento) : 'Si') : 'No',
            ],
        );
    }

    private function mantenimientos(): array
    {
        $consulta = $this->documentos('documento_mantenimiento')
            ->select('d.id', 'd.fecha', 'd.hora', 'd.tecnologia_reportada', 'd.prueba_barras', 'd.estado_camaras', 'd.comentarios', 'd.vigente',
                'd.persona_tipo', 'd.persona_nombre', 'd.persona_clave', 'u.numero_economico', 'z.nombre as zona', 'o.clave_operador', 'o.nombre_completo', 'us.nombre_completo as capturo');

        return $this->tabla(
            ['Folio', 'Fecha', 'Unidad', 'Zona', 'Tipo de persona', 'Persona', 'Tecnologia reportada', 'Prueba barras', 'Camaras', 'Comentarios', 'Atendio'],
            $consulta,
            fn ($r) => [
                'MTO-' . str_pad((string) $r->id, 6, '0', STR_PAD_LEFT), $this->fecha($r->fecha) . ' ' . $this->hora($r->hora),
                $r->numero_economico ?? '', $this->zona($r->zona), ...$this->persona($r),
                ucfirst(str_replace([',', '_'], [', ', ' '], (string) $r->tecnologia_reportada)),
                ucfirst((string) $r->prueba_barras), ucfirst((string) $r->estado_camaras),
                \Illuminate\Support\Str::limit((string) $r->comentarios, 160), $r->capturo ?? '',
            ],
        );
    }

    private function actividades(): array
    {
        $consulta = DB::table('actividades_generales')
            ->whereBetween('fecha', [$this->desde, $this->hasta])
            ->select('id', 'fecha', 'area', 'problema', 'solucion', 'status', 'atendio')
            ->orderByDesc('fecha')->orderByDesc('id');

        return $this->tabla(
            ['Fecha', 'Area', 'Problema', 'Solucion', 'Estado', 'Atendio'],
            $consulta,
            fn ($r) => [
                $this->fecha($r->fecha), ucfirst((string) $r->area), \Illuminate\Support\Str::limit((string) $r->problema, 220),
                \Illuminate\Support\Str::limit((string) $r->solucion, 220), $this->etiqueta(EstadoActividad::class, $r->status), $r->atendio ?? '',
            ],
        );
    }

    private function revisiones(): array
    {
        $consulta = DB::table('revisiones_optocontrol as r')
            ->leftJoin('unidades as u', 'u.id', '=', 'r.unidad_id')
            ->leftJoin('zonas as z', 'z.id', '=', 'u.zona_id')
            ->whereBetween('r.fecha_reporte', [$this->desde, $this->hasta])
            ->when($this->filtrado(), fn ($q) => $q->whereIn('u.zona_id', $this->zonaIds))
            ->select('r.fecha_reporte', 'r.hora_entrada', 'r.hora_salida', 'r.disp', 'r.ruta', 'r.problema', 'r.solucion', 'r.status', 'r.responsable', 'u.numero_economico', 'z.nombre as zona')
            ->orderByDesc('r.fecha_reporte')->orderByDesc('r.hora_entrada');

        return $this->tabla(
            ['Fecha', 'Entrada / salida', 'Unidad', 'Zona', 'Dispositivo', 'Problema', 'Solucion', 'Estado', 'Responsable'],
            $consulta,
            fn ($r) => [
                $this->fecha($r->fecha_reporte), trim($this->hora($r->hora_entrada) . ' - ' . $this->hora($r->hora_salida), ' -'),
                $r->numero_economico ?? '', $this->zona($r->zona), $this->etiqueta(DispositivoRevision::class, $r->disp),
                \Illuminate\Support\Str::limit((string) $r->problema, 180), \Illuminate\Support\Str::limit((string) $r->solucion, 180),
                $this->etiqueta(EstadoRevision::class, $r->status), $r->responsable ?? '',
            ],
        );
    }

    private function rondines(): array
    {
        if (! Schema::hasTable('checklist_rondines')) {
            return ['columnas' => [], 'filas' => [], 'total' => 0, 'nota' => 'Los rondines aun no estan instalados en este servidor.'];
        }
        $consulta = DB::table('checklist_rondines as c')
            ->leftJoin('unidades as u', 'u.id', '=', 'c.unidad_id')
            ->leftJoin('zonas as z', 'z.id', '=', 'u.zona_id')
            ->leftJoin('usuarios as us', 'us.id', '=', 'c.created_by')
            ->whereBetween('c.fecha', [$this->desde, $this->hasta])
            ->when($this->filtrado(), fn ($q) => $q->whereIn('u.zona_id', $this->zonaIds))
            ->select('c.fecha', 'c.hora', 'c.sin_bateria', 'c.barras', 'c.telpo', 'c.mdvr', 'c.observaciones', 'u.numero_economico', 'z.nombre as zona', 'us.nombre_completo as capturo')
            ->orderByDesc('c.fecha')->orderBy('u.numero_economico');

        $estado = fn ($v) => $this->etiqueta(EstadoEquipoRondin::class, $v);

        return $this->tabla(
            ['Fecha', 'Unidad', 'Zona', 'Barras', 'Telpo', 'MDVR', 'Observaciones', 'Reviso'],
            $consulta,
            fn ($r) => [
                $this->fecha($r->fecha) . ' ' . $this->hora($r->hora), $r->numero_economico ?? '', $this->zona($r->zona),
                $r->sin_bateria ? 'Sin bateria' : $estado($r->barras), $r->sin_bateria ? '' : $estado($r->telpo), $r->sin_bateria ? '' : $estado($r->mdvr),
                \Illuminate\Support\Str::limit((string) $r->observaciones, 160), $r->capturo ?? '',
            ],
        );
    }
}
