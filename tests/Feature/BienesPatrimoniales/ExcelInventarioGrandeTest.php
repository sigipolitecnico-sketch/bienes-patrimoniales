<?php

use App\Modules\BienesPatrimoniales\Exports\InventarioGeneralExport;
use App\Modules\BienesPatrimoniales\Exports\SesionInventarioExport;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * El inventario es acumulativo: los Excel deben salir con decenas de miles de bienes.
 * Con PhpSpreadsheet, 60 000 bienes usaban más de 1 GB y minuto y medio; ahora se escriben
 * fila por fila con XlsxRapido. (Los textos se leen como RichText: por eso el (string).)
 */
function bienesFicticios(int $cantidad): array
{
    $bienes = [];
    for ($i = 1; $i <= $cantidad; $i++) {
        $bienes[] = [
            'codigo_patrimonial' => '74080000', 'correlativo' => sprintf('%04d', $i % 10000), 'codigo_margesi' => '',
            'descripcion' => "CARPETA UNIPERSONAL DE MADERA N.º {$i} & <accesorios>", 'marca' => 'ÑANDÚ', 'modelo' => 'M-'.$i,
            'color' => 'MARRÓN', 'serie' => '', 'estado' => 'B', 'fecha_registro_legible' => '01/03/2020',
            'ubicacion_nombre' => 'Aula Taller Mecánica', 'doc_baja' => '', 'fecha_baja_legible' => '', 'motivo_baja' => '',
        ];
    }

    return $bienes;
}

it('exporta 20 000 bienes a Excel en segundos y el archivo se puede volver a leer', function () {
    $inicio = microtime(true);
    $respuesta = (new InventarioGeneralExport([
        'criterio_etiqueta' => 'Todos', 'generado_en' => '13/12/2026', 'resumen' => ['total' => 20000], 'bienes' => bienesFicticios(20000),
    ]))->descargar('inventario.xlsx');
    $segundos = microtime(true) - $inicio;

    $archivo = $respuesta->getFile()->getPathname();
    $hoja = IOFactory::load($archivo)->getActiveSheet();
    @unlink($archivo);

    expect($segundos)->toBeLessThan(20)
        ->and($hoja->getHighestRow())->toBe(4 + 20000)
        ->and((string) $hoja->getCell('A4')->getValue())->toBe('Código patrimonial')
        ->and((string) $hoja->getCell('B5')->getValue())->toBe('0001')
        ->and((string) $hoja->getCell('D5')->getValue())->toBe('CARPETA UNIPERSONAL DE MADERA N.º 1 & <accesorios>')
        ->and((string) $hoja->getCell('E5')->getValue())->toBe('ÑANDÚ');
});

it('exporta una sesión de inventario de 20 000 items con colores por resultado', function () {
    $items = [];
    foreach (bienesFicticios(20000) as $i => $bien) {
        $items[] = $bien + ['resultado' => $i % 2 ? 'encontrado' : 'faltante', 'codigo_leido' => sprintf('74080000%04d', $i), 'en_baja' => false, 'estado_bien' => 'B'];
    }
    $detalle = ['sesion' => ['id' => 1, 'nombre' => 'Prueba', 'tipo_etiqueta' => 'Toma de inventario'], 'resumen' => [], 'items' => $items, 'filtros_reporte' => []];

    $respuesta = (new SesionInventarioExport($detalle))->descargar('sesion.xlsx');
    $archivo = $respuesta->getFile()->getPathname();
    $hoja = IOFactory::load($archivo)->getActiveSheet();
    @unlink($archivo);

    $colores = [];
    for ($fila = 10; $fila <= 13; $fila++) {
        $colores[(string) $hoja->getCell("A{$fila}")->getValue()] = $hoja->getStyle("A{$fila}")->getFill()->getStartColor()->getRGB();
    }

    expect($hoja->getHighestRow())->toBe(9 + 20000)
        ->and((string) $hoja->getCell('A9')->getValue())->toBe('Resultado')
        ->and($colores['Faltante'])->toBe('FDE2E2')
        ->and($hoja->getFreezePane())->toBe('A10');
});
