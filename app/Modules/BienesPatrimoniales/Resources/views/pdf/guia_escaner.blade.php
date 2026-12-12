@extends('shared::pdf.layout')

@section('titulo', 'Guía Oficial de Configuración del Escáner 2D Inalámbrico D0580')
@section('encabezado_reporte', 'Manual del Escáner 2D (D0580 / HBAPOS)')
@section('subtitulo_reporte', 'Bienes Patrimoniales · Emitido el ' . $generadoEn)

@section('estilos')
    <style>
        .nota-rapida {
            border: 1px solid #E6E3DC;
            background-color: #FAF9F6;
            padding: 7px 10px;
            margin-bottom: 10px;
            font-size: 8.8px;
        }
        .seccion-manual {
            margin-bottom: 12px;
            page-break-inside: avoid;
        }
        .seccion-cabecera {
            background-color: #F3F1EC;
            border-top: 1.5px solid #8B1E1E;
            border-bottom: 1px solid #E6E3DC;
            padding: 5px 8px;
            margin-bottom: 6px;
        }
        .seccion-titulo {
            font-family: DejaVu Serif, serif;
            font-size: 11.5px;
            font-weight: bold;
            color: #1C1B19;
            margin: 0;
        }
        .seccion-resumen {
            font-size: 8.3px;
            color: #6B675F;
            margin: 1px 0 0 0;
        }
        .subgrupo-bloque {
            margin-bottom: 8px;
        }
        .subgrupo-titulo {
            font-size: 9.5px;
            font-weight: bold;
            color: #8B1E1E;
            margin: 0 0 3px 0;
        }
        .subgrupo-instruccion {
            font-size: 8.3px;
            color: #1C1B19;
            margin: 0 0 4px 0;
        }
        ol.lista-pasos {
            margin: 2px 0 6px 16px;
            padding: 0;
            font-size: 8px;
            color: #1C1B19;
        }
        ol.lista-pasos li {
            margin-bottom: 2px;
        }
        table.rejilla-qr {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3mm 2.5mm;
        }
        td.celda-qr {
            width: 33.33%;
            border: 1px solid #E6E3DC;
            background-color: #FFFFFF;
            padding: 5px 6px;
            text-align: center;
            vertical-align: top;
        }
        td.celda-qr-recomendada {
            border: 1.2px solid #8B1E1E;
        }
        td.celda-qr-vacia {
            width: 33.33%;
            border: none;
        }
        .qr-img {
            width: 66px;
            height: 66px;
            margin: 2px auto;
        }
        .qr-titulo {
            font-size: 8.3px;
            font-weight: bold;
            color: #1C1B19;
            margin: 2px 0 2px 0;
        }
        .qr-desc {
            font-size: 7.4px;
            color: #6B675F;
            margin: 0;
            line-height: 1.25;
        }
        .etiqueta-sigi {
            display: inline-block;
            font-size: 6.8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #8B1E1E;
            border: 0.7px solid #8B1E1E;
            padding: 0.5px 4px;
            margin-bottom: 2px;
        }
        .etiqueta-paso {
            display: inline-block;
            font-size: 6.8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #6B675F;
            border: 0.7px solid #E6E3DC;
            padding: 0.5px 4px;
            margin-bottom: 2px;
        }
    </style>
@endsection

@section('contenido')
    <div class="nota-rapida">
        <strong>Configuración recomendada:</strong>
        1) <strong>Modo USB HID</strong> (con receptor en PC) o <strong>Bluetooth HID</strong> (en celular/tablet) ·
        2) Terminador <strong>** Ingresa / Enter</strong> ·
        3) Idioma <strong>España</strong> (en Windows en español) ·
        4) <strong>** Modo normal</strong> (transmisión en vivo).
        Los ajustes marcados con <strong>**</strong> corresponden a los valores predeterminados de fábrica del escáner <code>D0580</code>.
    </div>

    @foreach ($secciones as $seccion)
        <div class="seccion-manual">
            <div class="seccion-cabecera">
                <p class="seccion-titulo">{{ $seccion['numero'] }}. {{ $seccion['titulo'] }}</p>
                <p class="seccion-resumen">{{ $seccion['resumen'] }}</p>
            </div>

            @foreach ($seccion['subgrupos'] as $subgrupo)
                <div class="subgrupo-bloque">
                    <p class="subgrupo-titulo">{{ $subgrupo['titulo'] }}</p>
                    @if (!empty($subgrupo['instruccion']))
                        <p class="subgrupo-instruccion">{{ $subgrupo['instruccion'] }}</p>
                    @endif

                    @if (!empty($subgrupo['pasos']))
                        <ol class="lista-pasos">
                            @foreach ($subgrupo['pasos'] as $paso)
                                <li>{{ $paso }}</li>
                            @endforeach
                        </ol>
                    @endif

                    @if (!empty($subgrupo['notas_numeradas']))
                        <ol class="lista-pasos">
                            @foreach ($subgrupo['notas_numeradas'] as $nota)
                                <li>{{ $nota }}</li>
                            @endforeach
                        </ol>
                    @endif

                    <table class="rejilla-qr">
                        @foreach (array_chunk($subgrupo['codigos'], 3) as $fila)
                            <tr>
                                @foreach ($fila as $cod)
                                    <td class="celda-qr {{ $cod['recomendado_sigi'] ? 'celda-qr-recomendada' : '' }}">
                                        @if (!empty($cod['etiqueta_paso']))
                                            <div class="etiqueta-paso">{{ $cod['etiqueta_paso'] }}</div>
                                        @endif
                                        @if ($cod['recomendado_sigi'])
                                            <div class="etiqueta-sigi">Recomendado</div>
                                        @endif
                                        <div>
                                            <img class="qr-img" src="{{ $cod['imagen_data_uri'] ?? $cod['imagen_url'] }}" alt="{{ $cod['titulo'] }}">
                                        </div>
                                        <p class="qr-titulo">{{ $cod['titulo'] }}</p>
                                        <p class="qr-desc">{{ $cod['descripcion'] }}</p>
                                    </td>
                                @endforeach
                                @for ($i = count($fila); $i < 3; $i++)
                                    <td class="celda-qr-vacia"></td>
                                @endfor
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endforeach
        </div>
    @endforeach
@endsection
