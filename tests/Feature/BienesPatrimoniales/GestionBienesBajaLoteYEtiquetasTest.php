<?php

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\BienHistorial;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->aula = Ubicacion::create(['nombre' => 'Aula 101', 'alias' => ['1ro A Pabellón A']]);
    $this->almacen = Ubicacion::create(['nombre' => 'Almacén Central', 'alias' => ['Depósito']]);
});

it('registra con 14 campos, edita desde escaner, da de baja con bloque de 3 campos sin bloquear por estado fisico y reactiva limpiando baja con historial silencioso', function () {

    // 1. Alta manual con 14 campos y fecha DD/MM/AAAA
    $this->post(route('bienes.store'), [
        'codigo_patrimonial' => '74640001',
        'correlativo' => '1',
        'codigo_margesi' => '00112233',
        'descripcion' => 'Escritorio de melamina para docente',
        'marca' => 'Muebles Sur',
        'estado' => 'B',
        'fecha_registro' => '05/03/2026',
        'ubicacion_id' => $this->aula->id,
    ])
        ->assertRedirect();

    $this->post(route('bienes.store'), [
        'codigo_patrimonial' => '74640002',
        'correlativo' => '0001',
        'descripcion' => 'Pizarra acrílica mural 2.40m',
        'estado' => 'M', // Estado Malo pero ACTIVO (sin baja)
        'ubicacion_id' => $this->aula->id,
    ])
        ->assertRedirect();

    $bien1 = Bien::query()->where('codigo_unico', '746400010001')->firstOrFail();
    $bien2 = Bien::query()->where('codigo_unico', '746400020001')->firstOrFail();

    expect($bien2->estado)->toBe('M')
        ->and($bien2->en_baja)->toBeFalse();

    // 2. Consulta instantanea desde Modo Escaner HID + vista Verificar Escaner
    $this->get(route('bienes.escaner.index', ['modo' => 'verificar']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Escaner/Index')
            ->where('modoInicial', 'verificar')
            ->where('etiquetasPrueba.0.codigo_unico', 'SIGI-TEST-OK')
        );

    $this->getJson(route('bienes.escaner.consultar', ['codigo' => '746400010001']))
        ->assertOk()
        ->assertJsonPath('encontrado', true)
        ->assertJsonPath('bien.id', $bien1->id);

    $this->putJson(route('bienes.escaner.rapida', $bien1), [
        'estado' => 'B', // Sigue en estado B - Bueno
        'ubicacion_id' => $this->almacen->id,
    ])
        ->assertOk()
        ->assertJsonPath('bien.estado', 'B')
        ->assertJsonPath('bien.ubicacion_id', $this->almacen->id);

    // 3. Baja en lote con el bloque atomico obligatorio (DOC baja, Fecha de baja, Motivo de baja de 1 letra)
    // Estado y Baja NO se bloquean: bien1 esta en B - Bueno y se da de baja por causal 'E' (Estado de excedencia) conservando estado 'B'
    $this->post(route('bienes.baja-lote'), [
        'bien_ids' => [$bien1->id, $bien2->id],
        'doc_baja' => 'RD-0210-2026-UGEL',
        'fecha_baja' => '10/07/2026',
        'motivo_baja' => 'E',
    ])
        ->assertRedirect();

    $bien1->refresh();
    $bien2->refresh();

    expect($bien1->en_baja)->toBeTrue()
        ->and($bien1->estado)->toBe('B')
        ->and($bien1->doc_baja)->toBe('RD-0210-2026-UGEL')
        ->and($bien1->fecha_baja?->format('Y-m-d'))->toBe('2026-07-10')
        ->and($bien1->motivo_baja)->toBe('E')
        ->and($bien2->en_baja)->toBeTrue()
        ->and($bien2->estado)->toBe('M');

    // 4. Reactivacion directa limpia los 3 campos de baja
    $this->post(route('bienes.reactivar', $bien1), [
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ])
        ->assertRedirect();

    $bien1->refresh();
    expect($bien1->en_baja)->toBeFalse()
        ->and($bien1->estado)->toBe('B')
        ->and($bien1->doc_baja)->toBeNull()
        ->and($bien1->fecha_baja)->toBeNull()
        ->and($bien1->motivo_baja)->toBeNull()
        ->and($bien1->ubicacion_id)->toBe($this->aula->id);

    $acciones = BienHistorial::query()
        ->where('bien_id', $bien1->id)
        ->orderBy('id')
        ->pluck('accion')
        ->all();

    expect($acciones)->toBe(['creacion', 'cambio_ubicacion', 'baja', 'reactivacion']);
});

it('rechaza en validacion cuando se llena parcialmente el bloque de baja (12, 13 y 14 deben ir completos o vacios) o cuando fecha_baja trae textos como NO o REVISAR', function () {

    // Solo doc_baja sin fecha_baja ni motivo_baja -> 422 en fecha_baja y motivo_baja
    $this->postJson(route('bienes.store'), [
        'codigo_patrimonial' => '74640099',
        'correlativo' => '0001',
        'descripcion' => 'Monitor LED 24 pulgadas',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
        'doc_baja' => 'RD-001-2026',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['fecha_baja', 'motivo_baja']);

    // Fecha de baja con texto no valido "NO" -> 422
    $this->postJson(route('bienes.store'), [
        'codigo_patrimonial' => '74640099',
        'correlativo' => '0001',
        'descripcion' => 'Monitor LED 24 pulgadas',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
        'doc_baja' => 'RD-001-2026',
        'fecha_baja' => 'NO',
        'motivo_baja' => 'O',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['fecha_baja']);
});

it('bloquea a nivel de CHECK en PostgreSQL una baja con bloque incompleto de 3 campos', function () {
    expect(fn () => Bien::create([
        'codigo_patrimonial' => '74649901',
        'correlativo' => '0001',
        'codigo_unico' => '746499010001',
        'descripcion' => 'Baja incompleta prohibida',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
        'en_baja' => true,
        'doc_baja' => 'RD-100',
        'fecha_baja' => '2026-08-01',
        'motivo_baja' => null,
    ]))->toThrow(QueryException::class);
});

it('bloquea a nivel de CHECK en PostgreSQL un estado fisico fuera del catalogo N,B,R,M,X,Y', function () {
    expect(fn () => Bien::create([
        'codigo_patrimonial' => '74649902',
        'correlativo' => '0001',
        'codigo_unico' => '746499020001',
        'descripcion' => 'Estado invalido',
        'estado' => 'Z',
        'ubicacion_id' => $this->aula->id,
    ]))->toThrow(QueryException::class);
});

it('genera el unico formato oficial de etiquetas Code 128 A4 5x10 codificando 12 digitos sin guion y mostrando las 4 lineas obligatorias', function () {

    $b1 = Bien::create([
        'codigo_patrimonial' => '74089950',
        'correlativo' => '0001',
        'codigo_unico' => '740899500001',
        'descripcion' => 'Amoladora angular industrial de banco',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
        'fecha_registro' => '2024-11-12',
    ]);
    $b2 = Bien::create([
        'codigo_patrimonial' => '95227480',
        'correlativo' => '0003',
        'codigo_unico' => '952274800003',
        'descripcion' => 'Reproductor de disco digital versátil - DVD portátil multizona de laboratorio escolar',
        'estado' => 'R',
        'ubicacion_id' => $this->almacen->id,
    ]);

    $dataUriAntes = null;
    $etiquetasProps = [];

    $this->get(route('bienes.etiquetas.imprimir', ['ids' => "{$b1->id},{$b2->id}", 'copias' => 2]))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$dataUriAntes, &$etiquetasProps) {
            $page->component('BienesPatrimoniales/Etiquetas/Imprimir')
                ->has('etiquetas', 4)
                ->where('loteMeta.etiquetas_por_hoja', 50)
                ->where('etiquetas.0.codigo_unico', '740899500001')
                // Nunca se recorta: la descripción completa va partida en líneas que entran en la etiqueta
                ->where('etiquetas.0.descripcion_corta', 'AMOLADORA ANGULAR INDUSTRIAL DE BANCO')
                ->where('etiquetas.0.diseno.descripcion_lineas', fn ($l) => implode(' ', collect($l)->all()) === 'AMOLADORA ANGULAR INDUSTRIAL DE BANCO')
                ->where('etiquetas.0.codigo_visible', '74089950-0001')
                ->where('etiquetas.0.estado', 'B')
                ->where('etiquetas.0.ubicacion_etiqueta', 'AULA 101')
                ->where('etiquetas.0.fecha_registro', '12/11/2024');

            $etiquetasProps = $page->toArray()['props']['etiquetas'] ?? [];
            $dataUriAntes = $etiquetasProps[0]['barcode_data_uri'] ?? null;
        });

    expect($dataUriAntes)->toBeString()->toStartWith('data:image/svg+xml;base64,');

    // Verificar que la plantilla Blade del PDF renderiza la grilla fija 5x10 (50 casillas) con las 4 lineas oficiales
    $htmlPdf = view('bienes_patrimoniales::pdf.etiquetas', [
        'etiquetas' => $etiquetasProps,
    ])->render();

    expect($htmlPdf)->not->toContain('...')
        ->and($htmlPdf)->toContain('74089950-0001')
        ->and($htmlPdf)->toContain('AULA 101')
        ->and($htmlPdf)->toContain('<b>Estado:</b> B')
        ->and($htmlPdf)->toContain('12/11/2024')
        // Posiciones absolutas en mm: cada etiqueta ocupa su casilla exacta de la cuadrícula 5x10 (sin desbordes)
        ->and(substr_count($htmlPdf, 'class="celda-sticker"'))->toBe(4)
        ->and($htmlPdf)->toContain('left: 4.200mm; top: 12.000mm;')
        // La descripción larga del DVD (84 caracteres) sale completa, repartida en varias líneas
        ->and(implode(' ', $etiquetasProps[2]['diseno']['descripcion_lineas']))->toBe(mb_strtoupper('Reproductor de disco digital versátil - DVD portátil multizona de laboratorio escolar'))
        ->and($htmlPdf)->toContain('left: 44.975mm; top: 12.000mm;');

    // Si el bien cambia de ambiente y pasa a baja, el SVG Code 128 permanece identico (solo codifica los 12 digitos)
    $b1->update([
        'ubicacion_id' => $this->almacen->id,
        'en_baja' => true,
        'doc_baja' => 'RD-500-2026',
        'fecha_baja' => '2026-06-15',
        'motivo_baja' => 'P',
    ]);

    $dataUriDespues = null;
    $this->get(route('bienes.etiquetas.imprimir', ['ids' => (string) $b1->id, 'copias' => 1]))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$dataUriDespues) {
            $dataUriDespues = $page->toArray()['props']['etiquetas'][0]['barcode_data_uri'] ?? null;
        });

    expect($dataUriDespues)->toBe($dataUriAntes);

    $pdfResp = $this->get(route('bienes.etiquetas.pdf', ['ids' => "{$b1->id},{$b2->id}"]));

    $pdfResp->assertOk();
    expect((string) $pdfResp->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($pdfResp->getContent(), 0, 4))->toBe('%PDF');
});

it('funciona sin login ni roles: entra directo, registra bienes y la raiz lleva directo a la portada', function () {
    $this->assertGuest();

    $this->get('/')->assertRedirect('/bienes');

    $this->get(route('bienes.index'))->assertOk();

    $this->post(route('bienes.store'), [
        'codigo_patrimonial' => '74642024',
        'correlativo' => '0001',
        'descripcion' => 'Armario metálico dos puertas',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ])
        ->assertRedirect();

    expect(Bien::query()->where('codigo_unico', '746420240001')->exists())->toBeTrue();

    // Las rutas de login de SIGI no existen en este sistema.
    $this->get('/login')->assertNotFound();
});

it('habilita pg_trgm con indices GIN trigrama y responde sugerencias rapidas por codigo de 12 digitos, patrimonial, Margesi, descripcion, marca, modelo y serie', function () {
    $indices = DB::table('pg_indexes')
        ->where('tablename', 'bienes')
        ->pluck('indexname')
        ->all();

    expect($indices)->toContain(
        'idx_bienes_lower_codigo_unico',
        'uq_bienes_patrimonial_correlativo',
        'uq_bienes_codigo_margesi',
        'idx_bienes_trgm_margesi',
        'idx_bienes_trgm_codigo_unico',
        'idx_bienes_trgm_descripcion',
        'idx_bienes_trgm_marca',
        'idx_bienes_trgm_modelo',
        'idx_bienes_trgm_serie',
    );

    Bien::create([
        'codigo_patrimonial' => '67220099',
        'correlativo' => '0700',
        'codigo_unico' => '672200990700',
        'codigo_margesi' => 'UGEL-TRGM-700',
        'descripcion' => 'Osciloscopio digital de almacenamiento',
        'marca' => 'Tektronix',
        'modelo' => 'TBS1102C',
        'serie' => 'SN-TEK-2026X',
        'estado' => 'N',
        'ubicacion_id' => $this->aula->id,
    ]);

    foreach (['672200990700', '67220099', 'UGEL-TRGM', 'almacenamiento', 'Tektronix', 'TBS1102C', 'TEK-2026X'] as $termino) {
        $this->getJson(route('bienes.sugerencias', ['q' => $termino]))
            ->assertOk()
            ->assertJsonPath('sugerencias.0.codigo_unico', '672200990700');
    }
});

it('muestra la portada limpia de apartados en /bienes y el listado paginado en /bienes/catalogo', function () {
    Bien::create([
        'codigo_patrimonial' => '74640100',
        'correlativo' => '0001',
        'codigo_unico' => '746401000001',
        'descripcion' => 'Mesa metálica reforzada',
        'estado' => 'B',
        'ubicacion_id' => $this->aula->id,
    ]);

    $this->get(route('bienes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Index')
            ->where('metricas.total', 1)
        );

    $this->get(route('bienes.catalogo'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Catalogo/Index')
            ->where('bienes.total', 1)
            ->where('bienes.data.0.codigo_unico', '746401000001')
        );
});
