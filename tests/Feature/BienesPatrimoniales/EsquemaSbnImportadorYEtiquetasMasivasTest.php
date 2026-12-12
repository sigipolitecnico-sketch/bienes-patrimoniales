<?php

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\SesionInventario;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\BienesPatrimoniales\Services\SesionesInventarioService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->aula = Ubicacion::create([
        'nombre' => 'Aula 204',
        'alias' => ['Salón 204'],
        'activo' => true,
    ]);

    $this->ambTaller = Ubicacion::create([
        'nombre' => 'Taller Carpintería Nave 1',
        'alias' => ['Carpinteria N1'],
        'activo' => true,
    ]);
});

/**
 * Crea un Excel crudo (sin WithHeadings) para probar filas superiores vacias, titulos y encabezados multilinea.
 *
 * @param  list<list<mixed>>  $todasLasFilas
 */
function crearExcelCrudoBienes(array $todasLasFilas, string $nombre = 'sbn_real.xlsx'): UploadedFile
{
    $export = new class($todasLasFilas) implements FromArray
    {
        public function __construct(private readonly array $filas) {}

        public function array(): array
        {
            return $this->filas;
        }
    };

    $binario = Excel::raw($export, ExcelFormat::XLSX);

    return UploadedFile::fake()->createWithContent($nombre, $binario);
}

it('permite repetir codigo_patrimonial de 8 digitos con distinto correlativo de 4 digitos, autogenera codigo de barras de 12 digitos, preserva Margesi y detecta duplicados para modal', function () {
    // 1. Alta con SBN 74648119 + correlativo 41 (se rellena a 0041) -> codigo_unico 746481190041 + Margesi con ceros a la izquierda
    $this->post(route('bienes.store'), [
        'codigo_patrimonial' => '74648119',
        'correlativo' => '41',
        'codigo_margesi' => '009876543',
        'descripcion' => 'Silla escolar metálica apilable',
        'estado' => 'B',
        'fecha_registro' => '15/03/2025',
        'ubicacion_id' => $this->aula->id,
    ])
        ->assertRedirect();

    // 2. Segunda unidad de la misma familia SBN 74648119 con correlativo 2 (se rellena a 0002) sin Margesi
    $this->post(route('bienes.store'), [
        'codigo_patrimonial' => '74648119',
        'correlativo' => '2',
        'descripcion' => 'Silla escolar metálica apilable',
        'estado' => 'R',
        'ubicacion_id' => $this->aula->id,
    ])
        ->assertRedirect();

    $bien41 = Bien::query()->where('codigo_unico', '746481190041')->firstOrFail();
    $bien02 = Bien::query()->where('codigo_unico', '746481190002')->firstOrFail();

    expect($bien41->codigo_patrimonial)->toBe('74648119')
        ->and($bien41->correlativo)->toBe('0041')
        ->and($bien41->codigo_margesi)->toBe('009876543')
        ->and($bien41->fecha_registro?->format('Y-m-d'))->toBe('2025-03-15')
        ->and($bien02->codigo_patrimonial)->toBe('74648119')
        ->and($bien02->correlativo)->toBe('0002')
        ->and($bien02->codigo_margesi)->toBeNull();

    // 3. Endpoint de verificacion previa para ventana emergente de bien ya existente en alta manual
    $this->getJson(route('bienes.verificar-duplicado', [
        'codigo_patrimonial' => '74648119',
        'correlativo' => '41',
    ]))
        ->assertOk()
        ->assertJsonPath('existe', true)
        ->assertJsonPath('bien.id', $bien41->id)
        ->assertJsonPath('bien.codigo_unico', '746481190041');

    // 4. Intento de duplicar el mismo par (74648119, 0041) -> rechazado en validacion
    $this->postJson(route('bienes.store'), [
        'codigo_patrimonial' => '74648119',
        'correlativo' => '41',
        'descripcion' => 'Intento duplicado de par SBN+Correlativo',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['correlativo']);

    // 5. Intento de duplicar el mismo codigo_margesi en otro bien -> rechazado en validacion
    $this->postJson(route('bienes.store'), [
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0099',
        'codigo_margesi' => '009876543',
        'descripcion' => 'Intento duplicado de Margesí',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo_margesi']);
});

it('bloquea a nivel de indice unico en PostgreSQL el par duplicado (codigo_patrimonial, correlativo)', function () {
    Bien::create([
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0041',
        'codigo_unico' => '746481190041',
        'descripcion' => 'Silla 41',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ]);

    expect(fn () => Bien::create([
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0041',
        'codigo_unico' => 'OTRO-UNICO-41',
        'descripcion' => 'Silla duplicada',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ]))->toThrow(QueryException::class);
});

it('bloquea a nivel de indice unico parcial en PostgreSQL un codigo_margesi duplicado', function () {
    Bien::create([
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0001',
        'codigo_unico' => '746481190001',
        'codigo_margesi' => 'UGEL-00450',
        'descripcion' => 'Mesa 1',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ]);

    expect(fn () => Bien::create([
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0002',
        'codigo_unico' => '746481190002',
        'codigo_margesi' => 'ugel-00450',
        'descripcion' => 'Mesa 2 con mismo Margesí',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ]))->toThrow(QueryException::class);
});

it('reconoce codigos de 12 digitos sin guion (746481190041), con guion legado (74648119-0041) y por Margesi en busqueda, escaner y tomas de inventario', function () {
    $bien = Bien::create([
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0041',
        'codigo_unico' => '746481190041',
        'codigo_margesi' => 'MRG-004199',
        'descripcion' => 'Banco de carpintería profesional',
        'estado' => 'B',
        'ubicacion_id' => $this->ambTaller->id,
    ]);

    // 1. Consulta en Modo Escaner con 12 digitos, con guion legado, con apostrofe HID y por Margesi
    foreach (['746481190041', '74648119-0041', "74648119'0041", 'MRG-004199'] as $codigo) {
        $this->getJson(route('bienes.escaner.consultar', ['codigo' => $codigo]))
            ->assertOk()
            ->assertJsonPath('encontrado', true)
            ->assertJsonPath('bien.id', $bien->id)
            ->assertJsonPath('bien.codigo_unico', '746481190041');
    }

    // 2. Sugerencias rapidas del catalogo buscando con guion o sin guion
    $this->getJson(route('bienes.sugerencias', ['q' => '74648119-0041']))
        ->assertOk()
        ->assertJsonPath('sugerencias.0.codigo_unico', '746481190041');

    // 3. Escaneo en Sesion de Inventario
    $sesionInv = SesionInventario::create([
        'ubicacion_id' => $this->ambTaller->id,
        'nombre' => 'Toma Taller SBN',
        'estado' => 'abierta',
        'iniciada_en' => now(),
    ]);

    /** @var SesionesInventarioService $sesionesService */
    $sesionesService = app(SesionesInventarioService::class);
    $item = $sesionesService->registrarEscaneo($sesionInv, '74648119-0041');

    expect($item->bien_id)->toBe($bien->id)
        ->and($item->resultado)->toBe('encontrado')
        ->and($item->codigo_leido)->toBe('746481190041');
});

it('importa Excel SBN de 14 campos con encabezados multilinea, estados de 1 letra N/B/R/M/X/Y, bloque de baja de 3 campos y rechaza fechas invalidas como NO o REVISAR', function () {
    $archivoSbn = crearExcelCrudoBienes([
        ['', '', '', '', '', '', '', '', '', '', '', '', '', ''],
        ['INVENTARIO PATRIMONIAL SBN - I.E. POLITÉCNICO', '', '', '', '', '', '', '', '', '', '', '', '', ''],
        [
            "CÓDIGO\nPATRIMONIAL",
            'CORRELATIVO',
            'CÓDIGO MARGESÍ',
            'DESCRIPCIÓN',
            'MARCA',
            'MODELO',
            'COLOR',
            'SERIE',
            'ESTADO',
            "FECHA DE\nREGISTRO",
            'UBICACIÓN',
            'DOC BAJA',
            'FECHA DE BAJA',
            'MOTIVO DE BAJA',
        ],
        // Fila 4: Bien B - Bueno activo con correlativo numerico 26 -> 0026 y fecha DD/MM/AAAA
        ['67500105', 26, '004501', 'Torno paralelo de precisión', 'Bavaria', 'TP-1000', 'Gris', 'SN-0026', 'B', '15/03/2018', 'Carpinteria N1', '', '', ''],
        // Fila 5: Bien M - Malo ACTIVO (sin baja: estado y baja no se bloquean entre si)
        ['67500105', 27, '', 'Torno paralelo por reparar', 'Bavaria', 'TP-1000', 'Gris', 'SN-0027', 'M', '10/04/2019', '', '', '', ''],
        // Fila 6: Bien B - Bueno DADO DE BAJA con bloque completo de 3 campos (ej. causal B - Robo)
        ['67500105', 28, '004503', 'Taladro percutor industrial', 'Bosch', 'GSB-20', 'Azul', 'SN-0028', 'B', '05/08/2020', 'Aula 204', 'RD-0145-2025', '22/11/2025', 'B'],
        // Fila 7: Error -> Fecha de baja invalida "REVISAR"
        ['67500105', 29, '', 'Esmeril de banco', 'Bosch', 'EB-1', 'Azul', '', 'Y', '05/08/2020', 'Aula 204', 'RD-0145-2025', 'REVISAR', 'Y'],
    ], 'inventario_sbn_14.xlsx');

    $prevSbn = $this->post(route('bienes.importar.previsualizar'), [
        'archivo' => $archivoSbn,
        'ubicacion_defecto_id' => $this->ambTaller->id,
    ]);

    $prevSbn->assertRedirect();

    $loteSbn = null;
    $this->get((string) $prevSbn->headers->get('Location'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$loteSbn) {
            $page->component('BienesPatrimoniales/Importar/Index')
                ->where('previsualizacion.fila_encabezados', 3)
                ->where('previsualizacion.total_filas', 4)
                ->where('previsualizacion.validas', 3)
                ->where('previsualizacion.con_errores', 1)
                ->where('previsualizacion.filas.0.datos.codigo_unico', '675001050026')
                ->where('previsualizacion.filas.0.datos.codigo_patrimonial', '67500105')
                ->where('previsualizacion.filas.0.datos.correlativo', '0026')
                ->where('previsualizacion.filas.0.datos.codigo_margesi', '004501')
                ->where('previsualizacion.filas.0.datos.estado', 'B')
                ->where('previsualizacion.filas.0.datos.fecha_registro', '2018-03-15')
                ->where('previsualizacion.filas.0.origen_ubicacion', 'existente')
                ->where('previsualizacion.filas.1.datos.estado', 'M')
                ->where('previsualizacion.filas.1.datos.en_baja', false)
                ->where('previsualizacion.filas.1.origen_ubicacion', 'defecto')
                ->where('previsualizacion.filas.2.datos.estado', 'B')
                ->where('previsualizacion.filas.2.datos.en_baja', true)
                ->where('previsualizacion.filas.2.datos.doc_baja', 'RD-0145-2025')
                ->where('previsualizacion.filas.2.datos.fecha_baja', '2025-11-22')
                ->where('previsualizacion.filas.2.datos.motivo_baja', 'B')
                ->where('previsualizacion.filas.3.valido', false);

            $loteSbn = $page->toArray()['props']['previsualizacion']['lote_id'] ?? null;
        });

    $this->post(route('bienes.importar.confirmar'), [
        'lote_id' => $loteSbn,
        'omitir_errores' => true,
    ])
        ->assertRedirect(route('bienes.index'))
        ->assertSessionHas('importacion_etiquetas.total_operativos', 2);

    $torno26 = Bien::query()->where('codigo_unico', '675001050026')->firstOrFail();
    $torno27 = Bien::query()->where('codigo_unico', '675001050027')->firstOrFail();
    $taladro28 = Bien::query()->where('codigo_unico', '675001050028')->firstOrFail();

    expect($torno26->ubicacion_id)->toBe($this->ambTaller->id)
        ->and($torno26->codigo_margesi)->toBe('004501')
        ->and($torno26->fecha_registro?->format('Y-m-d'))->toBe('2018-03-15')
        ->and($torno27->estado)->toBe('M')
        ->and($torno27->en_baja)->toBeFalse()
        ->and($taladro28->estado)->toBe('B')
        ->and($taladro28->en_baja)->toBeTrue()
        ->and($taladro28->doc_baja)->toBe('RD-0145-2025')
        ->and($taladro28->motivo_baja)->toBe('B');
});

it('filtra por defecto solo activos sin baja en Etiquetas Code 128, usa el formato unico A4 5x10 (50 por hoja) y divide lotes mayores a 200 etiquetas en bloques PDF', function () {
    $buenoTaller = Bien::create([
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0001',
        'codigo_unico' => '746481190001',
        'descripcion' => 'Mesa de trabajo de carpintería',
        'estado' => 'B',
        'fecha_registro' => '2025-03-10',
        'ubicacion_id' => $this->ambTaller->id,
    ]);
    $regularAula = Bien::create([
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0002',
        'codigo_unico' => '746481190002',
        'descripcion' => 'Estante metálico aula',
        'estado' => 'R',
        'ubicacion_id' => $this->aula->id,
    ]);
    Bien::create([
        'codigo_patrimonial' => '74648119',
        'correlativo' => '0003',
        'codigo_unico' => '746481190003',
        'descripcion' => 'Silla rota dada de baja',
        'estado' => 'M',
        'en_baja' => true,
        'doc_baja' => 'RD-090-2025',
        'fecha_baja' => '2025-11-01',
        'motivo_baja' => 'Y',
        'ubicacion_id' => $this->ambTaller->id,
    ]);

    // 1. Por defecto muestra solo operativos sin baja (2), excluyendo el de baja
    $this->get(route('bienes.etiquetas.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Etiquetas/Index')
            ->where('filtros.criterio', 'operativos')
            ->where('bienes.total', 2)
        );

    // 2. Filtro por ambiente: solo trae bienes de ese ambiente (1 operativo)
    $this->get(route('bienes.etiquetas.index', ['ubicacion_id' => $this->ambTaller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('bienes.total', 1)
            ->where('bienes.data.0.codigo_unico', $buenoTaller->codigo_unico)
        );

    // 3. Crear 40 bienes mas en el aula para probar lote > 200 etiquetas (42 operativos x 6 copias = 252 etiquetas -> Bloque 1: 33 bienes = 198, Bloque 2: 9 bienes = 54)
    for ($i = 10; $i < 50; $i++) {
        $corr = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
        Bien::create([
            'codigo_patrimonial' => '67500105',
            'correlativo' => $corr,
            'codigo_unico' => "67500105{$corr}",
            'descripcion' => "Equipo de taller {$corr}",
            'estado' => 'B',
            'ubicacion_id' => $this->aula->id,
        ]);
    }

    $this->post(route('bienes.etiquetas.imprimir'), [
        'modo_seleccion' => 'filtros',
        'criterio' => 'operativos',
        'copias' => 6,
        'bloque' => 2,
    ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Etiquetas/Imprimir')
            ->where('loteMeta.total_bienes', 42)
            ->where('loteMeta.total_etiquetas', 252)
            ->where('loteMeta.etiquetas_por_hoja', 50)
            ->where('loteMeta.requiere_bloques', true)
            ->where('loteMeta.total_bloques', 2)
            ->where('loteMeta.bloque_actual', 2)
            ->where('loteMeta.bienes_en_bloque', 9)
            ->has('etiquetas', 54)
        );

    // 4. Descarga de PDF por POST usando el unico formato oficial A4 5x10
    $pdf = $this->post(route('bienes.etiquetas.pdf'), [
        'modo_seleccion' => 'filtros',
        'criterio' => 'operativos',
        'ubicacion_id' => $this->aula->id,
        'ids_excluidos' => (string) $regularAula->id,
        'copias' => 1,
        'bloque' => 1,
    ]);

    $pdf->assertOk();
    expect((string) $pdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
});
