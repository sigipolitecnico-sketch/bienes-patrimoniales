<?php

namespace App\Modules\BienesPatrimoniales\Services;

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BajaYReactivacionBienService
{
    public function __construct(
        private readonly HistorialBienService $historialBien,
        private readonly GuardarBienService $guardarBien,
    ) {}

    /**
     * Da de baja un bien individual exigiendo el bloque completo de 3 campos (DOC baja, Fecha de baja y Motivo de baja)
     * sin alterar ni bloquear su Estado fisico actual (ej. puede estar en B - Bueno si la baja es por robo o excedencia).
     */
    public function darDeBaja(
        Bien $bien,
        ?string $docBaja,
        ?string $fechaBaja,
        ?string $motivoBaja,
        ?string $notaAdicional = null,
    ): Bien {
        [, $docValidado, $fechaValidada, $motivoValidado] = $this->guardarBien->resolverBloqueBaja(
            docBajaRaw: $docBaja,
            fechaBajaRaw: $fechaBaja,
            motivoBajaRaw: $motivoBaja,
        );

        return DB::transaction(function () use ($bien, $docValidado, $fechaValidada, $motivoValidado, $notaAdicional) {
            $antes = $this->historialBien->instantanea($bien);

            $bien->update([
                'en_baja' => true,
                'doc_baja' => $docValidado,
                'fecha_baja' => $fechaValidada,
                'motivo_baja' => $motivoValidado,
            ]);
            $bien->refresh();

            $resumenHistorial = trim((string) ($notaAdicional ?? ''));
            $etiquetaCausal = CatalogosPatrimoniales::etiquetaCausalBaja($motivoValidado);
            $detalleResolucion = "DOC: {$docValidado} · Causal: {$etiquetaCausal}";

            $this->historialBien->registrar(
                bien: $bien,
                accion: 'baja',
                antes: $antes,
                despues: $this->historialBien->instantanea($bien),
                motivo: $resumenHistorial !== '' ? "{$detalleResolucion} — {$resumenHistorial}" : $detalleResolucion,
            );

            return $bien;
        });
    }

    /**
     * Baja en lote con la misma resolucion (DOC baja, Fecha de baja y Motivo de baja) para los bienes seleccionados.
     *
     * @param  list<int>  $bienIds
     */
    public function darDeBajaEnLote(
        array $bienIds,
        ?string $docBaja,
        ?string $fechaBaja,
        ?string $motivoBaja,
        ?string $notaAdicional = null,
    ): int {
        $idsUnicos = array_values(array_unique(array_filter(array_map('intval', $bienIds), fn (int $id) => $id > 0)));
        if ($idsUnicos === []) {
            throw ValidationException::withMessages([
                'bien_ids' => 'Seleccione al menos un bien para ejecutar la baja en lote.',
            ]);
        }

        return DB::transaction(function () use ($idsUnicos, $docBaja, $fechaBaja, $motivoBaja, $notaAdicional) {
            $bienes = Bien::query()->whereIn('id', $idsUnicos)->orderBy('id')->get();
            $procesados = 0;

            foreach ($bienes as $bien) {
                $this->darDeBaja($bien, $docBaja, $fechaBaja, $motivoBaja, $notaAdicional);
                $procesados++;
            }

            return $procesados;
        });
    }

    /**
     * Reactiva un bien limpiando en bloque los 3 campos de baja (DOC baja, Fecha de baja y Motivo de baja).
     */
    public function reactivar(
        Bien $bien,
        ?string $nuevoEstado = null,
        ?int $ubicacionId = null,
        ?string $motivo = null,
    ): Bien {
        $estadoValidado = $nuevoEstado !== null && trim($nuevoEstado) !== ''
            ? CatalogosPatrimoniales::normalizarEstado($nuevoEstado)
            : $bien->estado;

        if ($estadoValidado === null) {
            throw ValidationException::withMessages([
                'estado' => 'Seleccione un estado válido del catálogo (N, B, R, M, X, Y).',
            ]);
        }

        return DB::transaction(function () use ($bien, $estadoValidado, $ubicacionId, $motivo) {
            $antes = $this->historialBien->instantanea($bien);
            $motivoLimpio = ($motivo !== null && trim($motivo) !== '') ? trim($motivo) : null;

            $atributos = [
                'en_baja' => false,
                'doc_baja' => null,
                'fecha_baja' => null,
                'motivo_baja' => null,
                'estado' => $estadoValidado,
            ];

            if ($ubicacionId !== null && $ubicacionId > 0) {
                $atributos['ubicacion_id'] = $ubicacionId;
            }

            $bien->update($atributos);
            $bien->refresh();

            $this->historialBien->registrar(
                bien: $bien,
                accion: 'reactivacion',
                antes: $antes,
                despues: $this->historialBien->instantanea($bien),
                motivo: $motivoLimpio,
            );

            return $bien;
        });
    }
}
