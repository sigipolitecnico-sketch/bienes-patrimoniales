<?php

use App\Modules\BienesPatrimoniales\Exports\InventarioGeneralExport;
use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\BienHistorial;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\BienesPatrimoniales\Services\DirectorioBienesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

beforeEach(function () {

    $this->aip = Ubicacion::create([
        'nombre' => 'AIP 1',
        'alias' => ['Sala de Cómputo', 'Laboratorio de Cómputo 1'],
        'activo' => true,
    ]);

    $this->topico = Ubicacion::create([
        'nombre' => 'Tópico Institucional',
        'alias' => [],
        'activo' => true,
    ]);
});

/**
 * @param  list<string>  $cabeceras
 * @param  list<list<mixed>>  $filas
 */
function crearExcelBienesPrueba(array $cabeceras, array $filas, string $nombre = 'inventario_bienes.xlsx'): UploadedFile
{
    $export = new class($cabeceras, $filas) implements FromArray, WithHeadings
    {
        public function __construct(
            private readonly array $cabeceras,
            private readonly array $filas,
        ) {}

        public function headings(): array
        {
            return $this->cabeceras;
        }

        public function array(): array
        {
            return $this->filas;
        }
    };

    $binario = Excel::raw($export, ExcelFormat::XLSX);

    return UploadedFile::fake()->createWithContent($nombre, $binario);
}

it('previsualiza los 14 campos separando Nuevos y Existentes con diferencias campo por campo, resuelve ambientes desconocidos en grupo y exporta inventario general en Excel y PDF', function () {
    // 1. Descarga de plantilla oficial de 14 columnas
    $plantilla = $this->get(route('bienes.importar.plantilla'));
    $plantilla->assertOk();
    expect((string) $plantilla->headers->get('content-disposition'))
        ->toContain('plantilla_bienes_patrimoniales_sigi.xlsx');

    // Bien preexistente que sera actualizado por (codigo_patrimonial, correlativo)
    $existente = Bien::create([
        'codigo_patrimonial' => '74089950',
        'correlativo' => '0001',
        'codigo_unico' => '740899500001',
        'codigo_margesi' => '001100',
        'descripcion' => 'Impresora láser antigua',
        'marca' => 'HP',
        'estado' => 'B',
        'ubicacion_id' => $this->aip->id,
    ]);

    $cabeceras = [
        'Código patrimonial', 'Correlativo', 'Código Margesí', 'Descripción',
        'Marca', 'Modelo', 'Color', 'Serie',
        'Estado', 'Fecha de registro', 'Ubicación', 'DOC baja', 'Fecha de baja', 'Motivo de baja',
    ];

    $archivo = crearExcelBienesPrueba($cabeceras, [
        // Fila 2: Nuevo bien usando alias sin tilde "sala de  computo" -> normaliza en silencio a "AIP 1"
        ['74081122', '1', '002200', 'Laptop Educativa 15.6"', 'Lenovo', 'ThinkBook 15', 'Gris', 'LNV001', 'N', '15/03/2026', 'sala de  computo', '', '', ''],
        // Fila 3: Existente a actualizar (74089950 + 0001) cambiando estado a R, modelo y Margesi -> debe listar cambios_detectados
        ['74089950', '0001', '001199', 'Impresora láser multifuncional', 'HP', 'LaserJet Pro', 'Blanco', 'HPLJ99', 'R', '01/04/2024', 'AIP 1', '', '', ''],
        // Fila 4: Nuevo bien con ambiente desconocido "Topico Escolar" (se resolvera por grupo a Tópico Institucional)
        ['74083344', '5', '', 'Camilla clínica plegable', 'Medik', 'CM-10', 'Blanco', '', 'B', '20/08/2025', 'Topico Escolar', '', '', ''],
        // Fila 5: Nuevo bien con ambiente totalmente nuevo "Almacén de Banda" (se creara al confirmar)
        ['74085566', '12', '', 'Bombo de concierto 24"', 'Pearl', 'PB-24', 'Negro', '', 'B', '10/09/2025', 'Almacén de Banda', '', '', ''],
    ]);

    // 2. Previsualizacion (aun no persiste en BD)
    $prevResp = $this->post(route('bienes.importar.previsualizar'), ['archivo' => $archivo]);

    $prevResp->assertRedirect();
    expect(Bien::query()->count())->toBe(1);

    $loteId = null;
    $claveTopico = null;
    $this->get((string) $prevResp->headers->get('Location'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$loteId, &$claveTopico) {
            $page->component('BienesPatrimoniales/Importar/Index')
                ->where('previsualizacion.total_filas', 4)
                ->where('previsualizacion.validas', 4)
                ->where('previsualizacion.con_errores', 0)
                ->where('previsualizacion.nuevos', 3)
                ->where('previsualizacion.actualizaciones', 1)
                ->where('previsualizacion.ubicaciones_por_alias', 2)
                ->has('previsualizacion.ubicaciones_nuevas', 2)
                ->where('previsualizacion.filas.0.ubicacion_resuelta_nombre', 'AIP 1')
                ->where('previsualizacion.filas.0.origen_ubicacion', 'existente')
                ->where('previsualizacion.filas.1.accion', 'actualizar')
                ->has('previsualizacion.ubicaciones_pendientes_emparejar', 2);

            $props = $page->toArray()['props']['previsualizacion'];
            $loteId = $props['lote_id'] ?? null;
            $cambios = collect($props['filas'][1]['cambios_detectados'] ?? [])->pluck('campo')->all();
            expect($cambios)->toContain('Código Margesí', 'Descripción', 'Modelo', 'Estado');

            $grupoTopico = collect($props['ubicaciones_pendientes_emparejar'] ?? [])
                ->firstWhere('texto_original', 'Topico Escolar');
            $claveTopico = $grupoTopico['clave'] ?? null;
        });

    expect($loteId)->toBeString()->not->toBeEmpty()
        ->and($claveTopico)->toBeString()->not->toBeEmpty();

    // 3. Emparejamiento inteligente en grupo: vincular "Topico Escolar" -> "Tópico Institucional" recordando alias
    $this->post(route('bienes.importar.resolver-ubicaciones'), [
        'lote_id' => $loteId,
        'decisiones' => [
            [
                'clave' => $claveTopico,
                'modo' => 'vincular',
                'ubicacion_id' => $this->topico->id,
                'guardar_alias' => true,
            ],
        ],
    ])
        ->assertRedirect();

    expect($this->topico->fresh()->alias)->toContain('Topico Escolar');

    // 4. Confirmar lote
    $this->post(route('bienes.importar.confirmar'), ['lote_id' => $loteId])
        ->assertRedirect(route('bienes.index'));

    expect(Bien::query()->count())->toBe(4);

    $nuevoAip = Bien::query()->where('codigo_unico', '740811220001')->firstOrFail();
    expect($nuevoAip->ubicacion_id)->toBe($this->aip->id)
        ->and($nuevoAip->estado)->toBe('N');

    $camilla = Bien::query()->where('codigo_unico', '740833440005')->firstOrFail();
    expect($camilla->ubicacion_id)->toBe($this->topico->id);

    $almacenBanda = Ubicacion::query()->where('nombre', 'Almacén de Banda')->firstOrFail();
    $bombo = Bien::query()->where('codigo_unico', '740855660012')->firstOrFail();
    expect($bombo->ubicacion_id)->toBe($almacenBanda->id);

    $existente->refresh();
    expect($existente->estado)->toBe('R')
        ->and($existente->codigo_margesi)->toBe('001199')
        ->and($existente->modelo)->toBe('LaserJet Pro')
        ->and(BienHistorial::query()->where('accion', 'importacion')->count())->toBe(4);

    // 5. Exportacion general del inventario en Excel y PDF
    $excelGeneral = $this->get(route('bienes.exportar.excel', ['condicion' => 'todos']));
    $excelGeneral->assertOk();
    expect((string) $excelGeneral->headers->get('content-disposition'))->toContain('.xlsx');

    $pdfGeneral = $this->get(route('bienes.exportar.pdf', ['ubicacion_id' => $this->aip->id]));
    $pdfGeneral->assertOk();
    expect((string) $pdfGeneral->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($pdfGeneral->getContent(), 0, 4))->toBe('%PDF');

    // 6. Exportacion filtrada por estados de 1 letra y dados de baja
    $bajaItem = Bien::create([
        'codigo_patrimonial' => '74089999',
        'correlativo' => '0009',
        'codigo_unico' => '740899990009',
        'descripcion' => 'Teclado averiado en baja',
        'estado' => 'X',
        'en_baja' => true,
        'doc_baja' => 'RD-088-2026',
        'fecha_baja' => '2026-10-01',
        'motivo_baja' => 'X',
        'ubicacion_id' => $this->aip->id,
    ]);

    /** @var DirectorioBienesService $directorio */
    $directorio = app(DirectorioBienesService::class);

    $datosNuevos = $directorio->datosParaExportacionGeneral([
        'criterio' => 'N',
        'ubicacion_id' => (string) $this->aip->id,
    ]);
    expect($datosNuevos['criterio_etiqueta'])->toContain('N - Nuevo')
        ->and(collect($datosNuevos['bienes'])->pluck('codigo_unico')->all())->toBe(['740811220001']);

    $datosRegulares = $directorio->datosParaExportacionGeneral(['criterio' => 'R']);
    expect($datosRegulares['criterio_etiqueta'])->toContain('R - Regular')
        ->and(collect($datosRegulares['bienes'])->pluck('codigo_unico')->all())->toBe(['740899500001']);

    $datosSoloBaja = $directorio->datosParaExportacionGeneral(['criterio' => 'baja']);
    expect($datosSoloBaja['criterio_etiqueta'])->toContain('Solo Dados de baja')
        ->and(collect($datosSoloBaja['bienes'])->pluck('codigo_unico')->all())->toBe([$bajaItem->codigo_unico]);

    $exportArray = (new InventarioGeneralExport($datosSoloBaja))->array();
    expect(implode(' ', array_map('strval', $exportArray[1])))->toContain('Solo Dados de baja');
});

it('detecta duplicados dentro del mismo Excel (mismo Patrimonial+Correlativo o mismo Margesi) marcando todas las filas en conflicto sin sobrescribir', function () {
    $cabeceras = [
        'Código patrimonial', 'Correlativo', 'Código Margesí', 'Descripción', 'Estado', 'Ubicación',
    ];

    $archivo = crearExcelBienesPrueba($cabeceras, [
        // Filas 2 y 3 chocan por el mismo par (74080001 + 0001)
        ['74080001', '1', '', 'Mesa A', 'B', 'AIP 1'],
        ['74080001', '0001', '', 'Mesa B duplicada en mismo archivo', 'R', 'AIP 1'],
        // Filas 4 y 5 tienen distinto par SBN pero chocan por el mismo Codigo Margesi
        ['74080002', '1', 'MRG-900', 'Silla 1', 'B', 'AIP 1'],
        ['74080002', '2', 'mrg-900', 'Silla 2 con Margesi repetido', 'B', 'AIP 1'],
        // Fila 6 limpia
        ['74080003', '1', 'MRG-901', 'Estante limpio', 'B', 'AIP 1'],
    ]);

    $prevResp = $this->post(route('bienes.importar.previsualizar'), ['archivo' => $archivo]);

    $urlPrevia = (string) $prevResp->headers->get('Location');
    $loteId = null;

    $this->get($urlPrevia)
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$loteId) {
            $page->where('previsualizacion.total_filas', 5)
                ->where('previsualizacion.validas', 1)
                ->where('previsualizacion.con_errores', 4)
                ->where('previsualizacion.filas.0.es_conflicto', true)
                ->where('previsualizacion.filas.1.es_conflicto', true)
                ->where('previsualizacion.filas.2.es_conflicto', true)
                ->where('previsualizacion.filas.3.es_conflicto', true)
                ->where('previsualizacion.filas.4.valido', true);

            $loteId = $page->toArray()['props']['previsualizacion']['lote_id'] ?? null;
        });

    // Sin omitir_errores bloquea la confirmacion
    $this->from($urlPrevia)
        ->post(route('bienes.importar.confirmar'), [
            'lote_id' => $loteId,
            'omitir_errores' => false,
        ])
        ->assertRedirect($urlPrevia)
        ->assertSessionHasErrors('lote_id');

    expect(Bien::query()->count())->toBe(0);

    // Con omitir_errores solo persiste la fila 6 limpia, sin sobrescribir ninguna de las filas en conflicto
    $this->post(route('bienes.importar.confirmar'), [
        'lote_id' => $loteId,
        'omitir_errores' => true,
    ])
        ->assertRedirect(route('bienes.index'));

    expect(Bien::query()->count())->toBe(1)
        ->and(Bien::query()->where('codigo_unico', '740800030001')->exists())->toBeTrue();
});
