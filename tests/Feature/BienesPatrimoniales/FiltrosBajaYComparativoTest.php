<?php

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\SesionInventario;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\BienesPatrimoniales\Reports\InventarioGeneralReport;
use App\Modules\BienesPatrimoniales\Reports\SesionInventarioReport;
use App\Modules\BienesPatrimoniales\Services\DirectorioBienesService;
use App\Modules\BienesPatrimoniales\Services\SesionesInventarioService;
use App\Modules\BienesPatrimoniales\Support\DisenoEtiqueta;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {

    $this->aula = Ubicacion::create(['nombre' => 'Aula 201', 'alias' => []]);
    $this->taller = Ubicacion::create(['nombre' => 'Taller de Carpintería', 'alias' => []]);

    $crear = fn (string $corr, array $extra = []) => Bien::create(array_merge([
        'codigo_patrimonial' => '74089950',
        'correlativo' => $corr,
        'codigo_unico' => '74089950'.$corr,
        'descripcion' => 'Bien '.$corr,
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
        'fecha_registro' => '2024-03-01',
    ], $extra));

    $this->activo = $crear('0001');
    $this->faltante = $crear('0002');
    $this->fueraDeLugar = $crear('0003', ['ubicacion_id' => $this->taller->id]);
    $this->bajaRaee = $crear('0004', ['estado' => 'X', 'en_baja' => true, 'doc_baja' => 'RD-01', 'fecha_baja' => '2025-06-15', 'motivo_baja' => 'X']);
    $this->bajaChatarra = $crear('0005', ['estado' => 'Y', 'en_baja' => true, 'doc_baja' => 'RD-02', 'fecha_baja' => '2023-02-01', 'motivo_baja' => 'Y']);
});

it('filtra los bienes de baja por motivo (causal SBN) y por fecha de baja', function () {
    $dir = app(DirectorioBienesService::class);

    $porMotivo = $dir->construirQueryFiltrada(['condicion' => 'baja', 'motivo_baja' => 'X'])->pluck('id')->all();
    expect($porMotivo)->toBe([$this->bajaRaee->id]);

    $porFechaBaja = $dir->construirQueryFiltrada([
        'condicion' => 'baja', 'campo_fecha' => 'fecha_baja', 'fecha_desde' => '2025-01-01', 'fecha_hasta' => '2025-12-31',
    ])->pluck('id')->all();
    expect($porFechaBaja)->toBe([$this->bajaRaee->id]);

    // Un motivo inventado se ignora en lugar de vaciar la lista
    expect($dir->construirQueryFiltrada(['condicion' => 'baja', 'motivo_baja' => 'Q'])->count())->toBe(2);
});

it('describe en la cabecera del Excel/PDF los filtros usados al exportar', function () {
    $datos = app(DirectorioBienesService::class)->datosParaExportacionGeneral([
        'condicion' => 'baja', 'motivo_baja' => 'X', 'campo_fecha' => 'fecha_baja', 'fecha_desde' => '2025-01-01', 'fecha_hasta' => '2025-12-31',
    ]);

    expect($datos['criterio_etiqueta'])->toContain('Solo dados de baja')
        ->toContain('Motivo de baja: X - Residuos de Aparatos')
        ->toContain('Fecha de baja: 01/01/2025 a 31/12/2025')
        ->and($datos['resumen']['total'])->toBe(1);
});

it('un bien dado de baja escaneado en la toma de inventario se reconoce y no figura como no registrado', function () {
    $sesion = SesionInventario::create([
        'ubicacion_id' => $this->aula->id,
        'nombre' => 'Toma Aula 201',
        'estado' => 'abierta',
        'iniciada_en' => now(),
    ]);

    $item = app(SesionesInventarioService::class)->registrarEscaneo($sesion, '740899500004');

    expect($item->resultado)->toBe('encontrado')
        ->and($item->bien_id)->toBe($this->bajaRaee->id)
        ->and($item->en_baja)->toBeTrue();
});

it('el comparativo de la lista acumulada ordena por prioridad y explica cada fila', function () {
    $svc = app(SesionesInventarioService::class);
    $detalle = $svc->prepararParaReporte(
        $svc->compararLoteEscaneado(['740899500001', '740899500003', '740899500004', '999999999999'], $this->aula->id)
    );

    $orden = collect($detalle['items'])->map(fn ($i) => $i['resultado'].($i['en_baja'] ? '+baja' : ''))->all();
    expect($orden)->toBe(['faltante', 'desubicado', 'no_registrado', 'encontrado+baja', 'encontrado'])
        ->and($detalle['items'][0]['observacion'])->toContain('No se escaneó')
        ->and($detalle['items'][1]['observacion'])->toContain('registrado en Taller de Carpintería')
        ->and($detalle['items'][3]['observacion'])->toContain('DADO DE BAJA')
        ->and($detalle['resumen']['escaneados_en_baja'])->toBe(1);
});

it('sin ambiente de referencia el comparativo no lista toda la institución como faltante', function () {
    $detalle = app(SesionesInventarioService::class)->compararLoteEscaneado(['740899500001']);

    expect($detalle['resumen']['faltantes'])->toBe(0)
        ->and($detalle['resumen']['total_evaluados'])->toBe(1);
});

it('la etiqueta nunca recorta texto: descripciones y ubicaciones largas se reparten en líneas que entran', function () {
    $diseno = new DisenoEtiqueta;
    $descripcion = mb_strtoupper(str_repeat('Cepilladora de regrosar superficies industriales ', 4));
    $ubicacion = 'TALLER DE CARPINTERÍA Y EBANISTERÍA — AMBIENTE PRINCIPAL DEL SEGUNDO PISO';

    $d = $diseno->calcular(trim($descripcion), $ubicacion, 'B', '01/02/2024');

    expect(implode(' ', $d['descripcion_lineas']))->toBe(trim(preg_replace('/\s+/', ' ', $descripcion)))
        ->and(implode(' ', $d['ubicacion_lineas']))->toBe($ubicacion)
        ->and($d['barras_mm'])->toBeGreaterThanOrEqual(5.0);

    $corta = $diseno->calcular('TELEFONO', 'AULA 1', 'B', '01/02/2024');
    expect($corta['descripcion_lineas'])->toBe(['TELEFONO'])
        ->and($corta['barras_mm'])->toBeGreaterThan(9.0);
});

it('los PDF de catálogo y de toma de inventario salen rápido aunque haya miles de filas', function () {
    $bienes = collect(range(1, 3000))->map(fn ($i) => [
        'codigo_patrimonial' => '74089950', 'correlativo' => str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'codigo_margesi' => null,
        'descripcion' => 'Silla de metal apilable con asiento de madera número '.$i, 'marca' => 'S/M', 'modelo' => null, 'color' => 'NEGRO',
        'serie' => null, 'estado' => 'B', 'fecha_registro_legible' => '01/03/2024', 'ubicacion_nombre' => 'Aula 201', 'en_baja' => false,
    ])->all();

    $inicio = microtime(true);
    $pdf = app(InventarioGeneralReport::class)->descargar([
        'criterio_etiqueta' => 'Todos', 'generado_en' => '01/01/2026', 'resumen' => ['total' => 3000, 'en_baja' => 0], 'bienes' => $bienes,
    ]);
    expect($pdf->headers->get('Content-Type'))->toBe('application/pdf')
        ->and(substr($pdf->getContent(), 0, 4))->toBe('%PDF')
        ->and(microtime(true) - $inicio)->toBeLessThan(20);

    $svc = app(SesionesInventarioService::class);
    $detalle = $svc->compararLoteEscaneado(['740899500001'], $this->aula->id);
    $pdfSesion = app(SesionInventarioReport::class)->descargar($detalle, 'x.pdf');
    expect(substr($pdfSesion->getContent(), 0, 4))->toBe('%PDF');
});
