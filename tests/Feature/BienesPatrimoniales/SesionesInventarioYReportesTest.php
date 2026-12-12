<?php

use App\Modules\BienesPatrimoniales\Exports\SesionInventarioExport;
use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\SesionInventario;
use App\Modules\BienesPatrimoniales\Models\SesionInventarioItem;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\BienesPatrimoniales\Services\SesionesInventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->lab = Ubicacion::create(['nombre' => 'Laboratorio de Ciencias', 'alias' => ['Lab CTA']]);
    $this->biblioteca = Ubicacion::create(['nombre' => 'Biblioteca Central', 'alias' => []]);

    // Bienes del Laboratorio: 2 encontrados (1 B, 1 R), 1 faltante activo (R) y 1 ya dado de baja (no debe inflar faltantes)
    $this->bienEnc1 = Bien::create([
        'codigo_patrimonial' => '74641001',
        'correlativo' => '0001',
        'codigo_unico' => '746410010001',
        'descripcion' => 'Microscopio binocular óptico',
        'estado' => 'B',
        'ubicacion_id' => $this->lab->id,
    ]);
    $this->bienEnc2 = Bien::create([
        'codigo_patrimonial' => '74641001',
        'correlativo' => '0002',
        'codigo_unico' => '746410010002',
        'descripcion' => 'Balanza analítica digital',
        'estado' => 'R',
        'ubicacion_id' => $this->lab->id,
    ]);
    $this->bienFaltante = Bien::create([
        'codigo_patrimonial' => '74641001',
        'correlativo' => '0003',
        'codigo_unico' => '746410010003',
        'descripcion' => 'Mechero Bunsen con trípode',
        'estado' => 'R',
        'ubicacion_id' => $this->lab->id,
    ]);
    $this->bienEnBajaNoEscaneado = Bien::create([
        'codigo_patrimonial' => '74641001',
        'correlativo' => '0004',
        'codigo_unico' => '746410010004',
        'descripcion' => 'Centrífuga antigua dada de baja',
        'estado' => 'M',
        'ubicacion_id' => $this->lab->id,
        'en_baja' => true,
        'doc_baja' => 'RD-055-2025',
        'fecha_baja' => '2025-11-10',
        'motivo_baja' => 'O',
    ]);

    // Bien de otro ambiente que aparecera fisicamente en el Laboratorio -> Desubicado
    $this->bienDesubicado = Bien::create([
        'codigo_patrimonial' => '74642002',
        'correlativo' => '0099',
        'codigo_unico' => '746420020099',
        'descripcion' => 'Silla de lectura tapizada',
        'estado' => 'B',
        'ubicacion_id' => $this->biblioteca->id,
    ]);
});

it('calcula exactamente encontrados, faltantes, desubicados y no registrados con desglose de estados al cerrar sesion y exporta PDF y Excel', function () {
    // 1. Abrir sesion por ambiente
    $respCrear = $this->post(route('bienes.inventario.store'), [
        'ubicacion_id' => $this->lab->id,
        'nombre' => 'Toma Anual Laboratorio 2026',
    ]);

    $sesionInv = SesionInventario::query()->firstOrFail();
    $respCrear->assertRedirect(route('bienes.inventario.show', $sesionInv));

    // 2. Escaneo en vivo: 2 encontrados, 1 desubicado y 1 codigo desconocido (no_registrado)
    foreach (['746410010001', '746410010002', '746420020099', '746499990077'] as $codigo) {
        $this->post(route('bienes.inventario.escanear', $sesionInv), ['codigo' => $codigo])
            ->assertRedirect(route('bienes.inventario.show', $sesionInv));
    }

    // Vista en vivo antes de cerrar ya proyecta 1 faltante (746410010003), ignorando el de baja
    $this->get(route('bienes.inventario.show', $sesionInv))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Inventario/Show')
            ->where('detalle.resumen.encontrados', 2)
            ->where('detalle.resumen.faltantes', 1)
            ->where('detalle.resumen.desubicados', 1)
            ->where('detalle.resumen.no_registrados', 1)
            ->where('detalle.resumen.estado_bueno', 2)
            ->where('detalle.resumen.estado_regular', 2)
            ->where('detalle.resumen.estado_malo', 0)
            ->where('detalle.resumen.en_baja', 0)
        );

    // 3. Cerrar sesion congelando faltantes en base de datos
    $this->post(route('bienes.inventario.cerrar', $sesionInv), [
        'observacion' => 'Verificación concluida con conformidad.',
    ])
        ->assertRedirect(route('bienes.inventario.show', $sesionInv));

    $sesionInv->refresh();
    expect($sesionInv->estado)->toBe('cerrada')
        ->and($sesionInv->cerrada_en)->not->toBeNull();

    // Aunque el bien faltante cambie de estado despues del cierre, la foto de la sesion queda congelada en 'R'
    $this->bienFaltante->update(['estado' => 'B']);

    $itemsCongelados = SesionInventarioItem::query()->where('sesion_id', $sesionInv->id)->get();
    expect($itemsCongelados)->toHaveCount(5)
        ->and($itemsCongelados->where('resultado', 'encontrado')->count())->toBe(2)
        ->and($itemsCongelados->where('resultado', 'faltante')->count())->toBe(1)
        ->and($itemsCongelados->where('resultado', 'desubicado')->count())->toBe(1)
        ->and($itemsCongelados->where('resultado', 'no_registrado')->count())->toBe(1)
        ->and($itemsCongelados->firstWhere('resultado', 'no_registrado')?->bien_id)->toBeNull()
        ->and($itemsCongelados->firstWhere('resultado', 'faltante')?->estado_bien)->toBe('R');

    // No admite nuevos escaneos una vez cerrada
    $this->from(route('bienes.inventario.show', $sesionInv))
        ->post(route('bienes.inventario.escanear', $sesionInv), ['codigo' => '746410010003'])
        ->assertRedirect(route('bienes.inventario.show', $sesionInv))
        ->assertSessionHasErrors('codigo');

    // 4. Descarga directa del Reporte completo de la sesion en PDF y en Excel
    $pdfResp = $this->get(route('bienes.inventario.exportar.pdf', $sesionInv));
    $pdfResp->assertOk();
    expect((string) $pdfResp->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($pdfResp->getContent(), 0, 4))->toBe('%PDF');

    $excelResp = $this->get(route('bienes.inventario.exportar.excel', $sesionInv));
    $excelResp->assertOk();
    expect((string) $excelResp->headers->get('content-disposition'))->toContain('.xlsx');

    // 5. Reporte comparativo rapido desde lista acumulada del Modo Escaner en PDF y Excel
    $compPdf = $this->get(route('bienes.escaner.comparativo.pdf', [
        'codigos' => '746410010001,746420020099,746499990001',
        'ubicacion_id' => $this->lab->id,
    ]));
    $compPdf->assertOk();
    expect(substr($compPdf->getContent(), 0, 4))->toBe('%PDF');

    $compExcel = $this->get(route('bienes.escaner.comparativo.excel', [
        'codigos' => '746410010001,746420020099,746499990001',
        'ubicacion_id' => $this->lab->id,
    ]));
    $compExcel->assertOk();
    expect((string) $compExcel->headers->get('content-disposition'))->toContain('.xlsx');

    // 6. Filtrado del reporte PDF y Excel de la sesion por resultado y por estado de conservacion
    /** @var SesionesInventarioService $sesionesSrv */
    $sesionesSrv = app(SesionesInventarioService::class);
    $detalleCompleto = $sesionesSrv->obtenerDetalleCompleto($sesionInv);

    $soloFaltantes = $sesionesSrv->filtrarDetalleParaReporte($detalleCompleto, [
        'resultado' => 'faltante',
        'conservacion' => 'todos',
    ]);
    expect($soloFaltantes['filtros_reporte']['resultado_etiqueta'])->toBe('Solo Faltantes')
        ->and(collect($soloFaltantes['items'])->pluck('codigo_leido')->all())->toBe(['746410010003']);

    $soloEncontradosBuenos = $sesionesSrv->filtrarDetalleParaReporte($detalleCompleto, [
        'resultado' => 'encontrado',
        'conservacion' => 'B',
    ]);
    expect($soloEncontradosBuenos['filtros_reporte']['conservacion_etiqueta'])->toBe('B - Bueno')
        ->and(collect($soloEncontradosBuenos['items'])->pluck('codigo_leido')->all())->toBe(['746410010001']);

    $filasExcelSesion = (new SesionInventarioExport($soloFaltantes))->array();
    expect($filasExcelSesion[2][1])->toContain('Solo Faltantes');

    $this->get(route('bienes.inventario.exportar.pdf', [
        'sesion' => $sesionInv->id,
        'resultado' => 'faltante',
        'conservacion' => 'R',
    ]))
        ->assertOk();

    $this->get(route('bienes.inventario.exportar.excel', [
        'sesion' => $sesionInv->id,
        'resultado' => 'no_registrado',
    ]))
        ->assertOk();

    $this->get(route('bienes.inventario.index', ['buscar' => 'Laboratorio']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Inventario/Index')
            ->has('sesiones', 1)
            ->where('filtros.buscar', 'Laboratorio')
        );
});

it('los inventarios son acumulativos: no dependen de ningun anio y se listan todos juntos', function () {
    $this->post(route('bienes.inventario.store'), ['nombre' => 'Toma 2025', 'ubicacion_id' => $this->lab->id])->assertRedirect();
    $this->post(route('bienes.inventario.store'), ['nombre' => 'Toma 2026', 'ubicacion_id' => ''])->assertRedirect();

    expect(Schema::hasColumn('sesiones_inventario', 'anio_escolar_id'))->toBeFalse()
        ->and(Schema::hasColumn('sesiones_inventario', 'tipo'))->toBeFalse();

    $this->get(route('bienes.inventario.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Inventario/Index')
            ->has('sesiones', 2)
            ->missing('aniosEscolares')
        );
});
