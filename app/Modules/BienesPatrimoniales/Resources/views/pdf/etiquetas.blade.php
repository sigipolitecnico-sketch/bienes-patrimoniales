<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Etiquetas Patrimoniales Code 128 (5x10 A4)</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        /*
         * Cuadrícula A4 de 5 x 10 con posiciones absolutas en milímetros.
         * Antes era una tabla: el padding y el border-spacing se sumaban al tamaño de cada celda,
         * la quinta columna se salía por la derecha y la décima fila saltaba a otra hoja.
         *   Horizontal: 4.2 + 5 x 38.5 + 4 x 2.275 + 4.2 = 210 mm
         *   Vertical:   12  + 10 x 25.5 + 9 x 2     + 12  = 297 mm
         */
        .hoja-etiquetas {
            position: relative;
            width: 210mm;
            height: 296mm;
            overflow: hidden;
            page-break-after: always;
        }
        .hoja-etiquetas.ultima-hoja {
            page-break-after: auto;
        }
        .celda-sticker {
            position: absolute;
            /* 38.5 x 25.5 mm exteriores: se restan relleno (1.2 / 1.0 mm) y borde (0.15 mm) */
            width: 35.8mm;
            height: 23.2mm;
            border: 0.15mm solid #18181B;
            border-radius: 1.2mm;
            padding: 1mm 1.2mm;
            background-color: #FFFFFF;
            font-family: Helvetica, Arial, sans-serif;
        }
        /* Las líneas ya vienen partidas a la medida (DisenoEtiqueta): ningún texto se recorta. */
        .linea {
            margin: 0;
            padding: 0;
            white-space: nowrap;
            line-height: 1.12;
        }
        .descripcion {
            font-weight: bold;
            text-align: center;
        }
        /* dompdf ignora "margin: auto" en imágenes: se centra con margen fijo ((35.8 - 31) / 2 = 2.4 mm). */
        .img-barcode {
            width: 31mm;
            display: block;
            margin: 0.6mm 0 0 2.4mm;
        }
        .codigo {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 6.8pt;
            text-align: center;
            line-height: 1.05;
            margin: 0.4mm 0 0.6mm 0;
        }
        .meta {
            text-align: left;
        }
        .meta b {
            font-weight: bold;
        }
    </style>
</head>
<body>
    @php
        $hojas = array_chunk($etiquetas, 50);
        if ($hojas === []) {
            $hojas = [[]];
        }
        $totalHojas = count($hojas);
    @endphp

    @foreach ($hojas as $indiceHoja => $etiquetasHoja)
        <div class="hoja-etiquetas {{ $indiceHoja === $totalHojas - 1 ? 'ultima-hoja' : '' }}">
            @foreach ($etiquetasHoja as $pos => $etiqueta)
                @php
                    $fila = intdiv($pos, 5);
                    $col = $pos % 5;
                    $izquierda = 4.2 + $col * (38.5 + 2.275);
                    $arriba = 12 + $fila * (25.5 + 2);
                    $d = $etiqueta['diseno'];
                @endphp
                <div class="celda-sticker" style="left: {{ number_format($izquierda, 3, '.', '') }}mm; top: {{ number_format($arriba, 3, '.', '') }}mm;">
                    @foreach ($d['descripcion_lineas'] as $linea)
                        <p class="linea descripcion" style="font-size: {{ $d['descripcion_pt'] }}pt;">{{ $linea }}</p>
                    @endforeach

                    <img class="img-barcode" style="height: {{ $d['barras_mm'] }}mm;" src="{{ $etiqueta['barcode_data_uri'] }}" alt="{{ $etiqueta['codigo_barras'] ?? $etiqueta['codigo_unico'] }}">
                    <p class="linea codigo">{{ $etiqueta['codigo_visible'] ?? $etiqueta['codigo_barras'] }}</p>

                    @foreach ($d['ubicacion_lineas'] as $n => $linea)
                        <p class="linea meta" style="font-size: {{ $d['meta_pt'] }}pt;">@if ($n === 0)<b>Ubicación:</b> @endif{{ $linea }}</p>
                    @endforeach
                    <p class="linea meta" style="font-size: {{ $d['meta_pt'] }}pt;"><b>Estado:</b> {{ $etiqueta['estado'] }}</p>
                    <p class="linea meta" style="font-size: {{ $d['meta_pt'] }}pt;"><b>Fecha Registro:</b> {{ $etiqueta['fecha_registro'] }}</p>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
