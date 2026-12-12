<?php

namespace App\Modules\BienesPatrimoniales\Services;

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Support\CodigoPatrimonialHelper;
use App\Modules\BienesPatrimoniales\Support\DisenoEtiqueta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Picqer\Barcode\BarcodeGeneratorSVG;

final class EtiquetasCode128Service
{
    public function __construct(private readonly DisenoEtiqueta $diseno = new DisenoEtiqueta) {}

    public const ETIQUETAS_POR_HOJA = 50; // 5 columnas x 10 filas fijas en A4 vertical

    public const MAX_ETIQUETAS_POR_BLOQUE = 200; // 4 hojas A4 de 50 etiquetas por bloque PDF

    /**
     * Genera etiquetas Code 128 individuales o en lote a partir de IDs explicitos.
     * El Code 128 Auto recibe el codigo numerico de 12 digitos (Codigo patrimonial + Correlativo),
     * activando automaticamente la codificacion compacta Code 128C.
     *
     * @param  list<int>  $bienIds
     * @return list<array<string, mixed>>
     */
    public function generarParaBienes(array $bienIds, int $copiasPorBien = 1): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $bienIds), fn (int $id) => $id > 0)));
        if ($ids === []) {
            throw ValidationException::withMessages([
                'bien_ids' => 'Seleccione al menos un bien para generar etiquetas Code 128.',
            ]);
        }

        $copias = max(1, min(20, $copiasPorBien));
        $bienes = Bien::query()
            ->with('ubicacion:id,nombre')
            ->whereIn('id', $ids)
            ->orderBy('codigo_patrimonial')
            ->orderBy('correlativo')
            ->orderBy('id')
            ->get();

        if ($bienes->isEmpty()) {
            throw ValidationException::withMessages([
                'bien_ids' => 'No se encontraron bienes válidos para generar etiquetas.',
            ]);
        }

        return $this->construirEtiquetas($bienes, $copias);
    }

    /**
     * Resuelve la seleccion libre de etiquetas (por casillas individuales o seleccion de todos los filtrados con exclusiones).
     *
     * @param  list<int>  $bienIds
     * @param  list<int>  $idsExcluidos
     * @return array{
     *   etiquetas: list<array<string, mixed>>,
     *   total_bienes: int,
     *   total_etiquetas: int,
     *   bienes_en_bloque: int,
     *   bloque_actual: int,
     *   total_bloques: int,
     *   bienes_por_bloque: int,
     *   max_etiquetas_bloque: int,
     *   etiqueta_desde: int,
     *   etiqueta_hasta: int,
     *   requiere_bloques: bool
     * }
     */
    public function generarLote(
        Builder $queryBaseFiltrada,
        string $modoSeleccion,
        array $bienIds,
        array $idsExcluidos,
        int $copiasPorBien = 1,
        ?int $bloqueSolicitado = null,
    ): array {
        $copias = max(1, min(20, $copiasPorBien));
        $modo = $modoSeleccion === 'filtros' ? 'filtros' : 'manual';

        if ($modo === 'filtros') {
            $query = clone $queryBaseFiltrada;
            $excluidos = array_values(array_unique(array_filter(array_map('intval', $idsExcluidos), fn (int $id) => $id > 0)));
            if ($excluidos !== []) {
                $query->whereNotIn('id', $excluidos);
            }
        } else {
            $ids = array_values(array_unique(array_filter(array_map('intval', $bienIds), fn (int $id) => $id > 0)));
            if ($ids === []) {
                return $this->respuestaVacia($copias);
            }
            $query = Bien::query()->whereIn('id', $ids);
        }

        $totalBienes = (clone $query)->count();
        if ($totalBienes === 0) {
            return $this->respuestaVacia($copias);
        }

        $totalEtiquetas = $totalBienes * $copias;
        $bienesPorBloque = max(1, intdiv(self::MAX_ETIQUETAS_POR_BLOQUE, $copias));
        $requiereBloques = $totalEtiquetas > self::MAX_ETIQUETAS_POR_BLOQUE;
        $totalBloques = $requiereBloques ? (int) ceil($totalBienes / $bienesPorBloque) : 1;
        $bloqueActual = $requiereBloques
            ? max(1, min($totalBloques, (int) ($bloqueSolicitado ?? 1)))
            : 1;

        $offsetBienes = ($bloqueActual - 1) * $bienesPorBloque;

        $bienes = $query
            ->with('ubicacion:id,nombre')
            ->orderBy('codigo_patrimonial')
            ->orderBy('correlativo')
            ->orderBy('id')
            ->when($requiereBloques, fn (Builder $q) => $q->skip($offsetBienes)->take($bienesPorBloque))
            ->get();

        $etiquetas = $this->construirEtiquetas($bienes, $copias);
        $etiquetaDesde = ($offsetBienes * $copias) + 1;
        $etiquetaHasta = $etiquetaDesde + count($etiquetas) - 1;

        return [
            'etiquetas' => $etiquetas,
            'total_bienes' => $totalBienes,
            'total_etiquetas' => $totalEtiquetas,
            'etiquetas_por_hoja' => self::ETIQUETAS_POR_HOJA,
            'bienes_en_bloque' => $bienes->count(),
            'bloque_actual' => $bloqueActual,
            'total_bloques' => $totalBloques,
            'bienes_por_bloque' => $bienesPorBloque,
            'max_etiquetas_bloque' => self::MAX_ETIQUETAS_POR_BLOQUE,
            'etiqueta_desde' => $etiquetaDesde,
            'etiqueta_hasta' => $etiquetaHasta,
            'requiere_bloques' => $requiereBloques,
        ];
    }

    /**
     * Genera el data URI SVG de un codigo de barras Code 128 Auto.
     */
    public function generarDataUriIndividual(string $codigoBarras12): string
    {
        $generador = new BarcodeGeneratorSVG;
        $svg = $generador->getBarcode(
            $codigoBarras12,
            BarcodeGeneratorSVG::TYPE_CODE_128,
            1.8,
            44,
            '#000000',
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * @param  Collection<int, Bien>  $bienes
     * @return list<array<string, mixed>>
     */
    private function construirEtiquetas(Collection $bienes, int $copias): array
    {
        $generador = new BarcodeGeneratorSVG;
        $etiquetas = [];

        foreach ($bienes as $bien) {
            $codigo12 = CodigoPatrimonialHelper::componerCodigoBarras($bien->codigo_patrimonial, $bien->correlativo)
                ?? (string) $bien->codigo_unico;

            // Code 128 Auto sobre 12 digitos numericos -> genera Code 128C compacto automaticamente
            $svg = $generador->getBarcode(
                $codigo12,
                BarcodeGeneratorSVG::TYPE_CODE_128,
                1.6,
                42,
                '#000000',
            );
            $dataUri = 'data:image/svg+xml;base64,'.base64_encode($svg);

            $descripcion = trim((string) $bien->descripcion);
            $descripcionMayus = mb_strtoupper(preg_replace('/\s+/u', ' ', $descripcion) ?? $descripcion, 'UTF-8');
            $ubicacionNombre = trim((string) ($bien->ubicacion?->nombre ?? 'Sin ubicación'));
            $ubicacionMayus = mb_strtoupper($ubicacionNombre, 'UTF-8');

            $fechaRegistro = $bien->fecha_registro !== null
                ? $bien->fecha_registro->format('d/m/Y')
                : '—';
            $estadoLetra = mb_strtoupper(trim((string) $bien->estado)) ?: '—';
            // Texto bajo las barras como en las etiquetas impresas: patrimonial-correlativo.
            $codigoVisible = trim((string) $bien->codigo_patrimonial).'-'.trim((string) $bien->correlativo);

            // Todo el texto completo, partido en líneas que sí entran (nunca se recorta).
            $diseno = $this->diseno->calcular($descripcionMayus, $ubicacionMayus, $estadoLetra, $fechaRegistro);

            for ($i = 0; $i < $copias; $i++) {
                $etiquetas[] = [
                    'bien_id' => (int) $bien->id,
                    'copia_indice' => $i + 1,
                    'codigo_barras' => $codigo12,
                    'codigo_unico' => $codigo12,
                    'codigo_patrimonial' => (string) $bien->codigo_patrimonial,
                    'correlativo' => (string) $bien->correlativo,
                    'descripcion' => $descripcion,
                    'descripcion_corta' => $descripcionMayus,
                    'ubicacion_nombre' => $ubicacionNombre,
                    'ubicacion_etiqueta' => $ubicacionMayus,
                    'estado' => $estadoLetra,
                    'estado_etiqueta' => $estadoLetra,
                    'codigo_visible' => $codigoVisible,
                    'diseno' => $diseno,
                    'en_baja' => (bool) $bien->en_baja,
                    'fecha_registro' => $fechaRegistro,
                    'barcode_data_uri' => $dataUri,
                ];
            }
        }

        return $etiquetas;
    }

    /**
     * @return array<string, mixed>
     */
    private function respuestaVacia(int $copias): array
    {
        return [
            'etiquetas' => [],
            'total_bienes' => 0,
            'total_etiquetas' => 0,
            'etiquetas_por_hoja' => self::ETIQUETAS_POR_HOJA,
            'bienes_en_bloque' => 0,
            'bloque_actual' => 1,
            'total_bloques' => 1,
            'bienes_por_bloque' => max(1, intdiv(self::MAX_ETIQUETAS_POR_BLOQUE, $copias)),
            'max_etiquetas_bloque' => self::MAX_ETIQUETAS_POR_BLOQUE,
            'etiqueta_desde' => 0,
            'etiqueta_hasta' => 0,
            'requiere_bloques' => false,
        ];
    }
}
