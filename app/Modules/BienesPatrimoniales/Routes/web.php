<?php

use App\Modules\BienesPatrimoniales\Http\Controllers\BienController;
use App\Modules\BienesPatrimoniales\Http\Controllers\BienesImportExportController;
use App\Modules\BienesPatrimoniales\Http\Controllers\EscanerBienesController;
use App\Modules\BienesPatrimoniales\Http\Controllers\EstadoBienController;
use App\Modules\BienesPatrimoniales\Http\Controllers\EtiquetasCode128Controller;
use App\Modules\BienesPatrimoniales\Http\Controllers\GuiaEscanerController;
use App\Modules\BienesPatrimoniales\Http\Controllers\SesionInventarioController;
use App\Modules\BienesPatrimoniales\Http\Controllers\UbicacionController;
use Illuminate\Support\Facades\Route;

// Sistema local de un solo usuario: sin login (entra directo). Inventario acumulativo, sin años.
Route::prefix('bienes')->name('bienes.')->group(function () {
    Route::get('/', [BienController::class, 'index'])->name('index');
    Route::get('/catalogo', [BienController::class, 'catalogo'])->name('catalogo');
    Route::get('/sugerencias', [BienController::class, 'sugerencias'])->name('sugerencias');
    Route::get('/verificar-duplicado', [BienController::class, 'verificarDuplicado'])->name('verificar-duplicado');
    Route::post('/', [BienController::class, 'store'])->name('store');
    Route::post('/baja-lote', [EstadoBienController::class, 'bajaLote'])->name('baja-lote');

    // Ambientes institucionales
    Route::get('/ubicaciones', [UbicacionController::class, 'index'])->name('ubicaciones.index');
    Route::post('/ubicaciones', [UbicacionController::class, 'store'])->name('ubicaciones.store');
    Route::put('/ubicaciones/{ubicacion}', [UbicacionController::class, 'update'])->whereNumber('ubicacion')->name('ubicaciones.update');
    Route::post('/ubicaciones/{ubicacion}/vigencia', [UbicacionController::class, 'vigencia'])->whereNumber('ubicacion')->name('ubicaciones.vigencia');

    // Modo Escaner HBAPOS / D0580 (HID teclado + camara movil) y Guia Oficial del Escaner
    Route::get('/escaner', [EscanerBienesController::class, 'index'])->name('escaner.index');
    Route::get('/escaner/guia', [GuiaEscanerController::class, 'index'])->name('escaner.guia');
    Route::get('/escaner/guia/pdf', [GuiaEscanerController::class, 'descargarPdf'])->name('escaner.guia.pdf');
    Route::get('/escaner/consultar', [EscanerBienesController::class, 'consultarCodigo'])->name('escaner.consultar');
    Route::put('/escaner/{bien}/rapida', [EscanerBienesController::class, 'edicionRapida'])->name('escaner.rapida');
    Route::match(['get', 'post'], '/escaner/comparativo/excel', [EscanerBienesController::class, 'exportarComparativoExcel'])->name('escaner.comparativo.excel');
    Route::match(['get', 'post'], '/escaner/comparativo/pdf', [EscanerBienesController::class, 'exportarComparativoPdf'])->name('escaner.comparativo.pdf');

    // Etiquetas Code 128 formato unico fijo A4 5x10 (50 etiquetas de 38.5 x 25.5 mm por hoja)
    Route::get('/etiquetas', [EtiquetasCode128Controller::class, 'index'])->name('etiquetas.index');
    Route::match(['get', 'post'], '/etiquetas/imprimir', [EtiquetasCode128Controller::class, 'vistaImpresion'])->name('etiquetas.imprimir');
    Route::match(['get', 'post'], '/etiquetas/pdf', [EtiquetasCode128Controller::class, 'descargarPdf'])->name('etiquetas.pdf');

    // Tomas de inventario (acumulativas)
    Route::get('/inventario', [SesionInventarioController::class, 'index'])->name('inventario.index');
    Route::post('/inventario', [SesionInventarioController::class, 'store'])->name('inventario.store');
    Route::get('/inventario/{sesion}', [SesionInventarioController::class, 'show'])->name('inventario.show');
    Route::post('/inventario/{sesion}/escanear', [SesionInventarioController::class, 'escanear'])->name('inventario.escanear');
    Route::post('/inventario/{sesion}/cerrar', [SesionInventarioController::class, 'cerrar'])->name('inventario.cerrar');
    Route::get('/inventario/{sesion}/exportar/excel', [SesionInventarioController::class, 'exportarExcel'])->name('inventario.exportar.excel');
    Route::get('/inventario/{sesion}/exportar/pdf', [SesionInventarioController::class, 'exportarPdf'])->name('inventario.exportar.pdf');

    // Importacion Excel con vista previa, emparejamiento agrupado de ambientes y Exportacion general
    Route::get('/importar', [BienesImportExportController::class, 'importarIndex'])->name('importar.index');
    Route::get('/importar/plantilla', [BienesImportExportController::class, 'plantilla'])->name('importar.plantilla');
    Route::post('/importar/previsualizar', [BienesImportExportController::class, 'previsualizar'])->name('importar.previsualizar');
    Route::post('/importar/resolver-ubicaciones', [BienesImportExportController::class, 'resolverUbicaciones'])->name('importar.resolver-ubicaciones');
    Route::post('/importar/confirmar', [BienesImportExportController::class, 'confirmar'])->name('importar.confirmar');
    Route::get('/exportar/excel', [BienesImportExportController::class, 'exportarExcel'])->name('exportar.excel');
    Route::get('/exportar/pdf', [BienesImportExportController::class, 'exportarPdf'])->name('exportar.pdf');

    // Operaciones sobre un bien especifico
    Route::get('/{bien}', [BienController::class, 'show'])->whereNumber('bien')->name('show');
    Route::put('/{bien}', [BienController::class, 'update'])->whereNumber('bien')->name('update');
    Route::post('/{bien}/baja', [EstadoBienController::class, 'baja'])->whereNumber('bien')->name('baja');
    Route::post('/{bien}/reactivar', [EstadoBienController::class, 'reactivar'])->whereNumber('bien')->name('reactivar');
});
