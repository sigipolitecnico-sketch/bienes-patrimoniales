<?php

namespace App\Modules\Shared\Support;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Generador rápido de Excel (.xlsx) para listas largas.
 *
 * Escribe las filas directamente a un archivo temporal, una por una, sin armar la hoja en memoria.
 * El generador anterior (PhpSpreadsheet) guardaba cada celda como objeto: con 60 000 bienes usaba
 * más de 1 GB de memoria y tardaba minuto y medio. Con este, la memoria queda casi fija.
 *
 * Uso: configurar (anchos, congelar, filtro) ANTES de la primera fila; luego fila(...) por cada fila
 * y al final descargar(). Opciones de fila: negrita, cursiva, tamano, color (texto RRGGBB),
 * fondo (RRGGBB) y ajustar (lista de columnas, desde 0, con texto en varias líneas).
 */
final class XlsxRapido
{
    /** @var resource */
    private $hoja;

    private string $archivoHoja;

    private int $filas = 0;

    private int $maxColumnas = 0;

    private bool $iniciada = false;

    /** @var list<float> */
    private array $anchos = [];

    private ?int $congelarFila = null;

    /** @var array{0:int,1:int}|null fila del encabezado y número de columnas */
    private ?array $filtro = null;

    /** @var list<string> */
    private array $fuentes = ['<font><sz val="11"/><name val="Calibri"/></font>'];

    /** @var list<string> */
    private array $rellenos = ['<fill><patternFill patternType="none"/></fill>', '<fill><patternFill patternType="gray125"/></fill>'];

    /** @var list<string> */
    private array $estilos = ['<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'];

    /** @var array<string, int> */
    private array $indiceEstilos = [];

    public function __construct(private readonly string $nombreHoja = 'Hoja1')
    {
        $this->archivoHoja = (string) tempnam(sys_get_temp_dir(), 'xlsx');
        $hoja = fopen($this->archivoHoja, 'wb');
        if ($hoja === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal del Excel.');
        }
        $this->hoja = $hoja;
    }

    /** @param  list<float|int>  $anchos  ancho de cada columna (en caracteres) */
    public function anchos(array $anchos): self
    {
        $this->anchos = array_map('floatval', $anchos);

        return $this;
    }

    /** Deja fijas (al bajar con la rueda) las filas anteriores a $fila (numeración de Excel, desde 1). */
    public function congelarHasta(int $fila): self
    {
        $this->congelarFila = $fila;

        return $this;
    }

    /** Activa los filtros de Excel en la fila de encabezado indicada. */
    public function filtro(int $filaEncabezado, int $columnas): self
    {
        $this->filtro = [$filaEncabezado, $columnas];

        return $this;
    }

    /**
     * @param  list<mixed>  $celdas
     * @param  array{negrita?:bool,cursiva?:bool,tamano?:int,color?:string,fondo?:string|null,ajustar?:list<int>}  $opciones
     */
    public function fila(array $celdas, array $opciones = []): self
    {
        if (! $this->iniciada) {
            $this->iniciarHoja();
        }

        $this->filas++;
        $numero = $this->filas;
        $this->maxColumnas = max($this->maxColumnas, count($celdas));

        $xml = '<row r="'.$numero.'">';
        foreach (array_values($celdas) as $i => $valor) {
            $estilo = $this->estilo($opciones, in_array($i, $opciones['ajustar'] ?? [], true));
            $ref = self::columna($i).$numero;
            $s = $estilo > 0 ? ' s="'.$estilo.'"' : '';

            if ($valor === null || $valor === '') {
                if ($estilo > 0) {
                    $xml .= '<c r="'.$ref.'"'.$s.'/>';
                }

                continue;
            }
            if (is_int($valor) || is_float($valor)) {
                $xml .= '<c r="'.$ref.'"'.$s.'><v>'.$valor.'</v></c>';

                continue;
            }
            $xml .= '<c r="'.$ref.'"'.$s.' t="inlineStr"><is><t xml:space="preserve">'.self::texto((string) $valor).'</t></is></c>';
        }
        // Las filas pintadas llevan el color en todas las columnas aunque estén vacías.
        if (! empty($opciones['fondo'])) {
            $estilo = $this->estilo($opciones, false);
            for ($i = count($celdas); $i < $this->maxColumnas; $i++) {
                $xml .= '<c r="'.self::columna($i).$numero.'" s="'.$estilo.'"/>';
            }
        }
        fwrite($this->hoja, $xml.'</row>');

        return $this;
    }

    /** Número de la última fila escrita (numeración de Excel). */
    public function filaActual(): int
    {
        return $this->filas;
    }

    public function descargar(string $nombreArchivo): BinaryFileResponse
    {
        $archivo = $this->guardar();

        return response()->download($archivo, $nombreArchivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** Cierra el libro y devuelve la ruta del .xlsx temporal. */
    public function guardar(): string
    {
        if (! $this->iniciada) {
            $this->iniciarHoja();
        }

        $cierre = '</sheetData>';
        if ($this->filtro !== null) {
            [$filaFiltro, $columnas] = $this->filtro;
            $cierre .= '<autoFilter ref="'.$this->rangoFiltro().'"/>';
        }
        fwrite($this->hoja, $cierre.'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/></worksheet>');
        fclose($this->hoja);

        $destino = (string) tempnam(sys_get_temp_dir(), 'xls');
        $zip = new ZipArchive;
        if ($zip->open($destino, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo armar el archivo Excel.');
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $nombreDefinido = $this->filtro !== null
            ? '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\''.self::texto(str_replace("'", "''", $this->nombreHojaSeguro())).'\'!'.$this->rangoFiltro(true).'</definedName></definedNames>'
            : '';
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::texto($this->nombreHojaSeguro()).'" sheetId="1" r:id="rId1"/></sheets>'.$nombreDefinido.'</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="'.count($this->fuentes).'">'.implode('', $this->fuentes).'</fonts>'
            .'<fills count="'.count($this->rellenos).'">'.implode('', $this->rellenos).'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.count($this->estilos).'">'.implode('', $this->estilos).'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>');
        $zip->addFile($this->archivoHoja, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($this->archivoHoja);

        return $destino;
    }

    private function iniciarHoja(): void
    {
        $this->iniciada = true;
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        if ($this->congelarFila !== null && $this->congelarFila > 1) {
            $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.($this->congelarFila - 1).'" topLeftCell="A'.$this->congelarFila.'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        }
        if ($this->anchos !== []) {
            $xml .= '<cols>';
            foreach ($this->anchos as $i => $ancho) {
                $xml .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$ancho.'" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }
        fwrite($this->hoja, $xml.'<sheetData>');
    }

    /** @param  array<string, mixed>  $o */
    private function estilo(array $o, bool $ajustar): int
    {
        $negrita = ! empty($o['negrita']);
        $cursiva = ! empty($o['cursiva']);
        $tamano = (int) ($o['tamano'] ?? 11);
        $color = strtoupper((string) ($o['color'] ?? ''));
        $fondo = strtoupper((string) ($o['fondo'] ?? ''));
        $clave = implode('|', [$negrita, $cursiva, $tamano, $color, $fondo, $ajustar]);
        if ($clave === '||11|||') {
            return 0;
        }
        if (isset($this->indiceEstilos[$clave])) {
            return $this->indiceEstilos[$clave];
        }

        $this->fuentes[] = '<font>'.($negrita ? '<b/>' : '').($cursiva ? '<i/>' : '').'<sz val="'.$tamano.'"/>'
            .($color !== '' ? '<color rgb="FF'.$color.'"/>' : '').'<name val="Calibri"/></font>';
        $fuente = count($this->fuentes) - 1;
        $relleno = 0;
        if ($fondo !== '') {
            $this->rellenos[] = '<fill><patternFill patternType="solid"><fgColor rgb="FF'.$fondo.'"/><bgColor indexed="64"/></patternFill></fill>';
            $relleno = count($this->rellenos) - 1;
        }
        $this->estilos[] = '<xf numFmtId="0" fontId="'.$fuente.'" fillId="'.$relleno.'" borderId="0" xfId="0"'
            .' applyFont="1"'.($relleno > 0 ? ' applyFill="1"' : '')
            .($ajustar ? ' applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' : '/>');

        return $this->indiceEstilos[$clave] = count($this->estilos) - 1;
    }

    private function rangoFiltro(bool $absoluto = false): string
    {
        [$filaFiltro, $columnas] = $this->filtro ?? [1, 1];
        $d = $absoluto ? '$' : '';

        return $d.'A'.$d.$filaFiltro.':'.$d.self::columna(max(1, $columnas) - 1).$d.max($filaFiltro, $this->filas);
    }

    private function nombreHojaSeguro(): string
    {
        $nombre = trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $this->nombreHoja));

        return mb_substr($nombre !== '' ? $nombre : 'Hoja1', 0, 31);
    }

    /** Índice de columna (desde 0) a letras de Excel: 0 → A, 26 → AA. */
    public static function columna(int $indice): string
    {
        $letras = '';
        for ($n = $indice + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letras = chr(65 + (($n - 1) % 26)).$letras;
        }

        return $letras;
    }

    private static function texto(string $valor): string
    {
        // Quita caracteres de control que Excel no acepta dentro del XML.
        $valor = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $valor);

        return htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
