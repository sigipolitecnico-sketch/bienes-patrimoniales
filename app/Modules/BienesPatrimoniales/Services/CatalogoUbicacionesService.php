<?php

namespace App\Modules\BienesPatrimoniales\Services;

use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CatalogoUbicacionesService
{
    /**
     * Lista todas las ubicaciones con conteo de bienes.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(?string $buscar = null, string $estado = 'todas'): array
    {
        $query = Ubicacion::query()
            ->with('unificadaEn:id,nombre')
            ->withCount([
                'bienes as total_bienes',
                'bienes as bienes_activos_count' => fn ($q) => $q->where('en_baja', false),
                'bienes as bienes_baja_count' => fn ($q) => $q->where('en_baja', true),
            ])
            ->orderByDesc('activo')
            ->orderBy('nombre');

        if ($estado === 'activas') {
            $query->where('activo', true);
        } elseif ($estado === 'inactivas') {
            $query->where('activo', false);
        }

        $ubicaciones = $query->get();

        if ($buscar !== null && trim($buscar) !== '') {
            $aguja = $this->normalizarClave($buscar);
            $ubicaciones = $ubicaciones->filter(function (Ubicacion $u) use ($aguja) {
                if (str_contains($this->normalizarClave($u->nombre), $aguja)) {
                    return true;
                }
                foreach ($u->alias ?? [] as $al) {
                    if (str_contains($this->normalizarClave((string) $al), $aguja)) {
                        return true;
                    }
                }

                return false;
            })->values();
        }

        return $ubicaciones->map(function (Ubicacion $u) {
            return [
                'id' => (int) $u->id,
                'nombre' => (string) $u->nombre,
                'alias' => array_values(array_map('strval', $u->alias ?? [])),
                'unificada_en_id' => $u->unificada_en_id !== null ? (int) $u->unificada_en_id : null,
                'unificada_en_nombre' => $u->unificadaEn?->nombre,
                'activo' => (bool) $u->activo,
                'total_bienes' => (int) ($u->total_bienes ?? 0),
                'bienes_activos_count' => (int) ($u->bienes_activos_count ?? 0),
                'bienes_baja_count' => (int) ($u->bienes_baja_count ?? 0),
            ];
        })->values()->all();
    }

    /**
     * Opciones ligeras de ubicaciones activas para selectores en formularios y movil.
     *
     * @return list<array{id:int, nombre:string, alias:list<string>}>
     */
    public function opcionesActivas(): array
    {
        return Ubicacion::query()
            ->where('activo', true)
            ->whereNull('unificada_en_id')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'alias'])
            ->map(fn (Ubicacion $u) => [
                'id' => (int) $u->id,
                'nombre' => (string) $u->nombre,
                'alias' => array_values(array_map('strval', $u->alias ?? [])),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Ubicacion
    {
        $nombre = trim((string) $datos['nombre']);
        $alias = $this->limpiarListaAlias($datos['alias'] ?? [], $nombre);

        return Ubicacion::create([
            'nombre' => $nombre,
            'alias' => $alias,
            'activo' => array_key_exists('activo', $datos) ? (bool) $datos['activo'] : true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Ubicacion $ubicacion, array $datos): Ubicacion
    {
        if ($ubicacion->unificada_en_id !== null && (($datos['activo'] ?? false) === true)) {
            throw ValidationException::withMessages([
                'activo' => 'Esta ubicación fue unificada en otro ambiente principal y permanece desactivada por trazabilidad.',
            ]);
        }

        $nombre = trim((string) ($datos['nombre'] ?? $ubicacion->nombre));
        $listaAlias = array_key_exists('alias', $datos) ? $datos['alias'] : ($ubicacion->alias ?? []);
        if (mb_strtolower($nombre) !== mb_strtolower((string) $ubicacion->nombre)) {
            // Al renombrar, el nombre anterior queda como alias: los Excel antiguos lo siguen reconociendo.
            $listaAlias = is_array($listaAlias)
                ? [...$listaAlias, (string) $ubicacion->nombre]
                : trim((string) $listaAlias).','.$ubicacion->nombre;
        }
        $alias = $this->limpiarListaAlias($listaAlias, $nombre);

        $ubicacion->update([
            'nombre' => $nombre,
            'alias' => $alias,
            'activo' => array_key_exists('activo', $datos) ? (bool) $datos['activo'] : $ubicacion->activo,
        ]);

        return $ubicacion->refresh();
    }

    public function cambiarVigencia(Ubicacion $ubicacion, bool $activo): Ubicacion
    {
        if ($activo && $ubicacion->unificada_en_id !== null) {
            throw ValidationException::withMessages([
                'activo' => 'No se puede reactivar una ubicación que fue unificada en otra ubicación principal.',
            ]);
        }

        $ubicacion->update(['activo' => $activo]);

        return $ubicacion->refresh();
    }

    /**
     * Busca una ubicacion coincidente por nombre o alias (ignorando mayusculas y tildes).
     * Si la coincidencia estuvo unificada, devuelve automaticamente la ubicacion principal.
     */
    public function buscarPorNombreOAlias(?string $texto): ?Ubicacion
    {
        if ($texto === null || trim($texto) === '') {
            return null;
        }

        $claveBuscada = $this->normalizarClave($texto);
        $todas = Ubicacion::query()->get();

        foreach ($todas as $u) {
            if ($this->normalizarClave($u->nombre) === $claveBuscada) {
                return $this->seguirCadenaUnificacion($u, $todas->keyBy('id')->all());
            }
        }

        foreach ($todas as $u) {
            foreach ($u->alias ?? [] as $al) {
                if ($this->normalizarClave((string) $al) === $claveBuscada) {
                    return $this->seguirCadenaUnificacion($u, $todas->keyBy('id')->all());
                }
            }
        }

        return null;
    }

    /**
     * Resuelve por nombre/alias o crea el ambiente en el acto sin bloquear al usuario.
     */
    public function resolverOCrearPorNombreOAlias(string $texto): Ubicacion
    {
        $limpio = trim($texto);
        $existente = $this->buscarPorNombreOAlias($limpio);

        if ($existente !== null) {
            if (! $existente->activo && $existente->unificada_en_id === null) {
                $existente->update(['activo' => true]);
            }

            return $existente;
        }

        return Ubicacion::create([
            'nombre' => mb_substr($limpio, 0, 100),
            'alias' => [],
            'activo' => true,
        ]);
    }

    /**
     * Sugiere el ambiente activo mas parecido a un texto desconocido (ej. "D. CHATARRA" -> "Depósito de Chatarra")
     * para preseleccionarlo en la ventana emergente agrupada de carga masiva.
     *
     * @return array{id: int, nombre: string}|null
     */
    public function sugerirMejorCoincidencia(string $texto): ?array
    {
        $clave = $this->normalizarClave($texto);
        if ($clave === '') {
            return null;
        }

        $palabras = array_values(array_filter(
            explode(' ', $clave),
            fn (string $p) => strlen($p) >= 3 && ! in_array($p, ['del', 'las', 'los', 'para', 'con', 'por'], true),
        ));

        $candidatas = Ubicacion::query()
            ->where('activo', true)
            ->whereNull('unificada_en_id')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'alias']);

        $mejorPuntaje = 0.0;
        $mejor = null;

        foreach ($candidatas as $u) {
            $textosAmbiente = array_merge([$u->nombre], array_map('strval', $u->alias ?? []));
            foreach ($textosAmbiente as $ref) {
                $refClave = $this->normalizarClave($ref);
                if ($refClave === '') {
                    continue;
                }

                similar_text($clave, $refClave, $porcentaje);
                $puntaje = $porcentaje;

                foreach ($palabras as $palabra) {
                    if (str_contains($refClave, $palabra)) {
                        $puntaje += 25.0;
                    }
                }

                if ($puntaje > $mejorPuntaje && $puntaje >= 38.0) {
                    $mejorPuntaje = $puntaje;
                    $mejor = [
                        'id' => (int) $u->id,
                        'nombre' => (string) $u->nombre,
                    ];
                }
            }
        }

        return $mejor;
    }

    /**
     * Registra un alias equivalente en un ambiente existente para recordar emparejamientos de futuras cargas Excel.
     */
    public function agregarAlias(Ubicacion $ubicacion, string $nuevoAlias): Ubicacion
    {
        $actuales = is_array($ubicacion->alias) ? $ubicacion->alias : [];
        $actuales[] = $nuevoAlias;
        $limpios = $this->limpiarListaAlias($actuales, $ubicacion->nombre);

        if ($limpios !== ($ubicacion->alias ?? [])) {
            $ubicacion->update(['alias' => $limpios]);
        }

        return $ubicacion->refresh();
    }

    public function normalizarClave(string $texto): string
    {
        $sinTildes = mb_strtolower(Str::ascii(trim($texto)));
        $alfanum = preg_replace('/[^a-z0-9\s]/', ' ', $sinTildes) ?? $sinTildes;
        $compacto = preg_replace('/\s+/', ' ', $alfanum) ?? $alfanum;

        return trim($compacto);
    }

    /**
     * @return list<string>
     */
    public function limpiarListaAlias(mixed $entrada, string $nombrePrincipal): array
    {
        $crudos = [];
        if (is_string($entrada)) {
            $crudos = preg_split('/[,;\n|]+/', $entrada) ?: [];
        } elseif (is_array($entrada)) {
            $crudos = $entrada;
        }

        $clavePrincipal = $this->normalizarClave($nombrePrincipal);
        $vistos = [$clavePrincipal => true];
        $resultado = [];

        foreach ($crudos as $item) {
            $texto = trim((string) $item);
            if ($texto === '' || mb_strlen($texto) > 100) {
                continue;
            }
            $clave = $this->normalizarClave($texto);
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;
            $resultado[] = $texto;
        }

        return $resultado;
    }

    /**
     * @param  array<int, Ubicacion>  $mapaPorId
     */
    private function seguirCadenaUnificacion(Ubicacion $actual, array $mapaPorId): Ubicacion
    {
        $visitados = [];
        $cursor = $actual;

        while ($cursor->unificada_en_id !== null && ! isset($visitados[$cursor->id])) {
            $visitados[$cursor->id] = true;
            $siguiente = $mapaPorId[$cursor->unificada_en_id] ?? Ubicacion::query()->find($cursor->unificada_en_id);
            if ($siguiente === null) {
                break;
            }
            $cursor = $siguiente;
        }

        return $cursor;
    }
}
