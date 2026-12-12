<?php

namespace App\Modules\BienesPatrimoniales\Services;

final class CatalogoGuiaEscanerService
{
    /**
     * Catalogo oficial de los 40 codigos 2D de configuracion del lector inalambrico D0580 / HBAPOS,
     * verificados directamente desde el manual fisico original de 2 paginas.
     *
     * @return list<array<string, mixed>>
     */
    public function obtenerSecciones(bool $incluirDataUri = false): array
    {
        $definicion = [
            [
                'clave' => 'conectividad',
                'numero' => 1,
                'titulo' => 'Emparejamiento inalámbrico 2.4G y Conexión Bluetooth',
                'resumen' => 'Vincule el escáner con el receptor USB de su computadora de escritorio o conéctelo por Bluetooth a una laptop, tablet o celular.',
                'subgrupos' => [
                    [
                        'clave' => 'emparejamiento_24g',
                        'titulo' => 'Emparejamiento inalámbrico 2.4G en un solo clic (Receptor USB)',
                        'instruccion' => 'Siga estos pasos exactos si el escáner dejó de transmitir al receptor USB de la PC:',
                        'pasos' => [
                            'Escanee el código «Emparejamiento 2.4G» que aparece debajo.',
                            'Espere a que el escáner emita el sonido repetitivo «Di, Di, Di...».',
                            'Conecte el receptor USB al puerto de la computadora (si ya estaba conectado, retírelo primero y vuelva a insertarlo).',
                            'Cuando el sonido «Di» desaparezca, el enlace habrá quedado completado (todo el proceso tarda menos de 30 segundos).',
                        ],
                        'codigos' => [
                            $this->codigo(
                                clave: 'emparejamiento-24g',
                                titulo: 'Emparejamiento 2.4G en un clic',
                                descripcion: 'Inicia el enlace inmediato con el receptor inalámbrico USB.',
                                predeterminado: false,
                                recomendadoSigi: true,
                            ),
                        ],
                    ],
                    [
                        'clave' => 'conexion_bluetooth',
                        'titulo' => 'Conexión y Configuración Bluetooth (Celular, Tablet o Laptop)',
                        'instruccion' => 'Encendido el escáner, abra la búsqueda Bluetooth en su equipo receptor y seleccione «BARCODE SCANNER» (o «ESCÁNER DE CÓDIGO DE BARRAS»). Si no aparece en la lista, escanee «Restablecer nombre Bluetooth» y vuelva a buscar.',
                        'codigos' => [
                            $this->codigo(
                                clave: 'bluetooth-hid',
                                titulo: 'ID de Bluetooth HID (Teclado)',
                                descripcion: 'Modo teclado inalámbrico directo para usar el sistema en celular, tablet o laptop sin instalar aplicaciones.',
                                predeterminado: false,
                                recomendadoSigi: true,
                            ),
                            $this->codigo(
                                clave: 'bluetooth-spp',
                                titulo: 'Bluetooth SPP',
                                descripcion: 'Perfil de puerto serie inalámbrico (solo para software industrial específico).',
                            ),
                            $this->codigo(
                                clave: 'bluetooth-ble',
                                titulo: 'Bluetooth BLE',
                                descripcion: 'Bluetooth de bajo consumo para integraciones por SDK.',
                            ),
                            $this->codigo(
                                clave: 'bluetooth-restablecer-nombre',
                                titulo: 'Restablecer nombre Bluetooth',
                                descripcion: 'Restaura la visibilidad del dispositivo como «BARCODE SCANNER» si no aparece al buscar.',
                            ),
                            $this->codigo(
                                clave: 'bluetooth-borrar-emparejamiento',
                                titulo: 'Borrar información de emparejamiento',
                                descripcion: 'Desvincula el equipo anterior para enlazar el lector a otro celular o computadora.',
                            ),
                        ],
                    ],
                ],
            ],
            [
                'clave' => 'comunicacion_terminador',
                'numero' => 2,
                'titulo' => 'Modo de comunicación y Carácter final (Terminador)',
                'resumen' => 'Asegura que el escáner escriba como teclado estándar (USB HID) y envíe la tecla Enter al finalizar cada código para consulta instantánea en el sistema.',
                'subgrupos' => [
                    [
                        'clave' => 'modo_comunicacion',
                        'titulo' => 'Modo de comunicación por USB / Receptor',
                        'instruccion' => 'Para operar sin instalar drivers, mantenga siempre activo el Modo USB HID.',
                        'codigos' => [
                            $this->codigo(
                                clave: 'comunicacion-usb-hid',
                                titulo: '** Modo USB HID (Teclado estándar)',
                                descripcion: 'Emula un teclado USB directo compatible con cualquier navegador en el sistema.',
                                predeterminado: true,
                                recomendadoSigi: true,
                            ),
                            $this->codigo(
                                clave: 'comunicacion-usb-com',
                                titulo: 'Modo de puerto serie virtual',
                                descripcion: 'Emulación COM serie (no envía pulsaciones al navegador; evítelo en el sistema).',
                            ),
                        ],
                    ],
                    [
                        'clave' => 'caracter_final',
                        'titulo' => 'Carácter final / Terminador después de cada lectura',
                        'instruccion' => 'Define qué tecla automática envía el escáner al terminar de leer las barras.',
                        'codigos' => [
                            $this->codigo(
                                clave: 'terminador-enter',
                                titulo: '** Ingresa / Enter (CR)',
                                descripcion: 'Envía Enter al terminar la lectura para disparar la búsqueda automática en el sistema.',
                                predeterminado: true,
                                recomendadoSigi: true,
                            ),
                            $this->codigo(
                                clave: 'terminador-crlf',
                                titulo: 'Retorno de carro y salto de línea (CR+LF)',
                                descripcion: 'Envía retorno de carro más nueva línea al final del código.',
                            ),
                            $this->codigo(
                                clave: 'terminador-tab',
                                titulo: 'Tabulación (Tab)',
                                descripcion: 'Envía la tecla Tab al concluir la lectura (también soportado por el sistema).',
                            ),
                            $this->codigo(
                                clave: 'terminador-ninguno',
                                titulo: 'Sin terminador',
                                descripcion: 'Escribe únicamente los caracteres del código sin pulsar Enter ni Tab.',
                            ),
                        ],
                    ],
                ],
            ],
            [
                'clave' => 'idioma_teclado',
                'numero' => 3,
                'titulo' => 'Idioma del teclado',
                'resumen' => 'Sincronice el idioma del escáner con el teclado de Windows para que los guiones (-) de códigos como 67500105-0037 se escriban con exactitud.',
                'subgrupos' => [
                    [
                        'clave' => 'idiomas',
                        'titulo' => 'Distribución de teclado del equipo receptor',
                        'instruccion' => 'Si su computadora en el colegio usa teclado en Español (Latinoamérica o España), escanee «España». El sistema también corrige automáticamente el apóstrofe si el lector permanece en «Estados Unidos».',
                        'codigos' => [
                            $this->codigo(
                                clave: 'idioma-espana',
                                titulo: 'España (Teclado en Español)',
                                descripcion: 'Transmite directamente el guion (-) en computadoras configuradas en español.',
                                predeterminado: false,
                                recomendadoSigi: true,
                            ),
                            $this->codigo(
                                clave: 'idioma-estados-unidos',
                                titulo: '** Estados Unidos (Inglés US)',
                                descripcion: 'Distribución predeterminada de fábrica para teclados en inglés.',
                                predeterminado: true,
                            ),
                            $this->codigo(
                                clave: 'idioma-francia',
                                titulo: 'Francia',
                                descripcion: 'Distribución AZERTY francesa.',
                            ),
                            $this->codigo(
                                clave: 'idioma-alemania',
                                titulo: 'Alemania',
                                descripcion: 'Distribución QWERTZ alemana.',
                            ),
                            $this->codigo(
                                clave: 'idioma-italia',
                                titulo: 'Italia',
                                descripcion: 'Distribución italiana.',
                            ),
                            $this->codigo(
                                clave: 'idioma-japones',
                                titulo: 'Japón (Japonés)',
                                descripcion: 'Distribución japonesa.',
                            ),
                        ],
                    ],
                ],
            ],
            [
                'clave' => 'lectura_memoria',
                'numero' => 4,
                'titulo' => 'Modo de lectura y Modos de memoria inalámbrica',
                'resumen' => 'Elija cómo accionar el haz óptico y cómo trabaja la memoria interna cuando recorre ambientes alejados del receptor.',
                'subgrupos' => [
                    [
                        'clave' => 'modo_lectura',
                        'titulo' => 'Modo de disparo de lectura',
                        'instruccion' => 'Controle si el lector dispara al presionar el gatillo o de manera automática sobre soporte.',
                        'codigos' => [
                            $this->codigo(
                                clave: 'lectura-manual',
                                titulo: '** Modo de lectura manual (por gatillo)',
                                descripcion: 'Lee únicamente al presionar el gatillo físico para evitar lecturas accidentales.',
                                predeterminado: true,
                                recomendadoSigi: true,
                            ),
                            $this->codigo(
                                clave: 'lectura-induccion',
                                titulo: 'Modo de inducción automática',
                                descripcion: 'Activa el sensor automáticamente al detectar una etiqueta frente a la ventana.',
                            ),
                            $this->codigo(
                                clave: 'lectura-continuo',
                                titulo: 'Modo continuo',
                                descripcion: 'Mantiene el lector encendido de forma permanente sin tocar el gatillo.',
                            ),
                        ],
                    ],
                    [
                        'clave' => 'memoria_inalambrica',
                        'titulo' => 'Modos de transmisión y memoria interna inalámbrica',
                        'instruccion' => 'Funcionamiento detallado de los 6 comandos de memoria inalámbrica del escáner:',
                        'notas_numeradas' => [
                            'Modo normal (predeterminado): cada lectura se transmite al instante a la computadora o celular conectado.',
                            'Modo inventario: guarda todos los códigos leídos en la memoria interna del escáner sin enviarlos aún (si la memoria se llena, emite un pitido de aviso).',
                            'Modo sin pérdida de datos: envía los códigos en vivo cuando hay buena señal; si pierde cobertura o se aleja del receptor, los guarda automáticamente en memoria y los transmite al recuperar la señal.',
                            'Cargar datos guardados: envía en lote a la computadora todos los códigos almacenados en Modo inventario o Sin pérdida. Verifique tener señal inalámbrica estable: el timbre sonará 2 veces si la carga fue exitosa y 3 veces si falló.',
                            'Total de lecturas almacenadas: muestra la cantidad total de códigos guardados actualmente en la memoria interna.',
                            'Borrar memoria interna: elimina todos los datos guardados en la memoria del escáner (úselo solo después de haber descargado sus lecturas).',
                        ],
                        'codigos' => [
                            $this->codigo(
                                clave: 'inalambrico-normal',
                                titulo: '** Modo normal (en vivo)',
                                descripcion: 'Envía cada código escaneado en tiempo real hacia el sistema.',
                                predeterminado: true,
                                recomendadoSigi: true,
                            ),
                            $this->codigo(
                                clave: 'inalambrico-inventario',
                                titulo: 'Modo inventario (guardar en memoria)',
                                descripcion: 'Almacena lecturas internamente cuando recorre pabellones sin llevar laptop ni celular.',
                            ),
                            $this->codigo(
                                clave: 'inalambrico-sin-perdida',
                                titulo: 'Modo sin pérdida de datos',
                                descripcion: 'Transmite en vivo con señal y respalda en memoria si sale temporalmente de cobertura.',
                            ),
                            $this->codigo(
                                clave: 'inalambrico-cargar-datos',
                                titulo: 'Cargar datos guardados',
                                descripcion: 'Descarga de golpe a la computadora todas las lecturas acumuladas en memoria.',
                            ),
                            $this->codigo(
                                clave: 'inalambrico-total-datos',
                                titulo: 'Total de lecturas almacenadas',
                                descripcion: 'Escribe cuántos códigos permanecen guardados en la memoria interna.',
                            ),
                            $this->codigo(
                                clave: 'inalambrico-borrar-datos',
                                titulo: 'Borrar memoria interna',
                                descripcion: 'Vacía por completo la memoria interna del escáner.',
                            ),
                        ],
                    ],
                ],
            ],
            [
                'clave' => 'ajustes_sonido_reposo',
                'numero' => 5,
                'titulo' => 'Ajustes generales, Sonido, Reposo y Emergencia',
                'resumen' => 'Consulte el nivel de batería, active o silencie el pitido, configure el apagado automático de ahorro y restablezca valores de fábrica si fuera necesario.',
                'subgrupos' => [
                    [
                        'clave' => 'diagnostico_sonido',
                        'titulo' => 'Batería, versión de firmware y sonido de confirmación',
                        'instruccion' => 'Para ver el porcentaje de batería o la versión de software, abra un bloc de notas o el verificador del sistema y escanee el código correspondiente.',
                        'codigos' => [
                            $this->codigo(
                                clave: 'nivel-bateria',
                                titulo: 'Mostrar nivel de batería',
                                descripcion: 'Escribe en pantalla el porcentaje actual de carga de la batería interna.',
                            ),
                            $this->codigo(
                                clave: 'version-software',
                                titulo: 'Número de versión del software',
                                descripcion: 'Muestra la versión interna del firmware del lector D0580.',
                            ),
                            $this->codigo(
                                clave: 'sonido-encender',
                                titulo: '** Encender sonido de aviso',
                                descripcion: 'Activa el pitido audible de confirmación en cada lectura.',
                                predeterminado: true,
                                recomendadoSigi: true,
                            ),
                            $this->codigo(
                                clave: 'sonido-apagar',
                                titulo: 'Apagar sonido (silencioso)',
                                descripcion: 'Desactiva el pitido para trabajar en aulas o biblioteca sin interrumpir.',
                            ),
                        ],
                    ],
                    [
                        'clave' => 'tiempo_reposo',
                        'titulo' => 'Ajuste del tiempo de reposo automático (en 2 pasos)',
                        'instruccion' => 'Importante: escanee primero el «Paso 1: Configurar tiempo de reposo (SET)» y acto seguido escanee la duración deseada (Paso 2).',
                        'codigos' => [
                            $this->codigo(
                                clave: 'reposo-configurar',
                                titulo: 'Tiempo de reposo SET',
                                descripcion: ' Escanee este código primero antes de elegir el tiempo de suspensión.',
                                predeterminado: false,
                                recomendadoSigi: false,
                                etiquetaPaso: 'Paso 1 obligatorio',
                            ),
                            $this->codigo(
                                clave: 'reposo-30s',
                                titulo: '30 segundos',
                                descripcion: 'Entra en suspensión tras 30 segundos de inactividad.',
                                etiquetaPaso: 'Paso 2',
                            ),
                            $this->codigo(
                                clave: 'reposo-60s',
                                titulo: '** 60 segundos',
                                descripcion: 'Suspensión estándar de fábrica tras 1 minuto sin disparos.',
                                predeterminado: true,
                                etiquetaPaso: 'Paso 2',
                            ),
                            $this->codigo(
                                clave: 'reposo-2m',
                                titulo: '2 minutos',
                                descripcion: 'Suspensión tras 2 minutos de inactividad.',
                                etiquetaPaso: 'Paso 2',
                            ),
                            $this->codigo(
                                clave: 'reposo-5m',
                                titulo: '5 minutos',
                                descripcion: 'Cómodo durante recorridos amplios de toma de inventario.',
                                recomendadoSigi: true,
                                etiquetaPaso: 'Paso 2',
                            ),
                            $this->codigo(
                                clave: 'reposo-sin-reposo',
                                titulo: 'Sin reposo (siempre activo)',
                                descripcion: 'Desactiva el apagado automático mientras tenga carga.',
                                etiquetaPaso: 'Paso 2',
                            ),
                        ],
                    ],
                    [
                        'clave' => 'color_invertido_emergencia',
                        'titulo' => 'Código en color invertido y Restablecimiento de fábrica',
                        'instruccion' => 'Si por error escaneó una configuración no deseada y el lector dejó de responder como antes, escanee «Restablecimiento de fábrica».',
                        'codigos' => [
                            $this->codigo(
                                clave: 'invertido-desactivar',
                                titulo: '** Color invertido desactivado',
                                descripcion: 'Modo estándar para etiquetas patrimoniales impresas en negro sobre blanco.',
                                predeterminado: true,
                                recomendadoSigi: true,
                            ),
                            $this->codigo(
                                clave: 'invertido-activar',
                                titulo: 'Color invertido activado',
                                descripcion: 'Permite leer códigos impresos con barras claras sobre fondo negro.',
                            ),
                            $this->codigo(
                                clave: 'restablecer-fabrica',
                                titulo: 'Restablecimiento de fábrica',
                                descripcion: 'Restaura todos los parámetros originales del escáner (USB HID, Enter, modo normal).',
                            ),
                        ],
                    ],
                ],
            ],
        ];

        if (! $incluirDataUri) {
            return $definicion;
        }

        foreach ($definicion as &$seccion) {
            foreach ($seccion['subgrupos'] as &$subgrupo) {
                foreach ($subgrupo['codigos'] as &$cod) {
                    $ruta = public_path('images/bienes/escaner-d0580/'.$cod['clave'].'.png');
                    $cod['imagen_data_uri'] = is_file($ruta)
                        ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($ruta))
                        : $cod['imagen_url'];
                }
            }
        }

        return $definicion;
    }

    /**
     * @return array<string, mixed>
     */
    private function codigo(
        string $clave,
        string $titulo,
        string $descripcion,
        bool $predeterminado = false,
        bool $recomendadoSigi = false,
        ?string $etiquetaPaso = null,
    ): array {
        return [
            'clave' => $clave,
            'titulo' => $titulo,
            'descripcion' => trim($descripcion),
            'es_predeterminado' => $predeterminado,
            'recomendado_sigi' => $recomendadoSigi,
            'etiqueta_paso' => $etiquetaPaso,
            'imagen_url' => '/images/bienes/escaner-d0580/'.$clave.'.png',
        ];
    }
}
