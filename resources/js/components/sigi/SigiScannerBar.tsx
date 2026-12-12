import { LecturaEscanerHid, normalizarCodigoEscaner, registrarActividadEscanerEnSesion, useEscanerHid } from '@/hooks/use-escaner-hid';
import { useLectorCamara } from '@/hooks/use-lector-camara';
import { AlertCircle, Camera, CameraOff, CornerDownLeft, ScanBarcode } from 'lucide-react';
import { FormEvent, KeyboardEvent as ReactKeyboardEvent, ReactNode, useEffect, useRef, useState } from 'react';
import { SigiAlert } from './SigiAlert';
import { SigiButton } from './SigiButton';
import { SigiCodeBadge } from './SigiCodeBadge';

export interface SigiScannerSuggestion {
    key: string | number;
    codigo: string;
    descripcion: string;
    subtitulo?: string | null;
}

export interface SigiScannerBarProps {
    onCapturar: (codigo: string, telemetria?: LecturaEscanerHid) => void;
    placeholder?: string;
    ocupado?: boolean;
    pausarHidCuandoOcupado?: boolean;
    deshabilitado?: boolean;
    autoEnfocar?: boolean;
    etiquetaBoton?: string;
    buscarSugerencias?: (q: string, signal: AbortSignal) => Promise<SigiScannerSuggestion[]>;
    accionesExtra?: ReactNode;
}

/**
 * Barra institucional compartida para captura con pistola HBAPOS U2-B (rafaga HID USB/Bluetooth
 * con o sin clic en la caja y con o sin sufijo Enter), camara trasera movil y digitacion manual.
 */
export function SigiScannerBar({
    onCapturar,
    placeholder = 'Dispare su escáner USB/Bluetooth en cualquier momento o digite el código...',
    ocupado = false,
    pausarHidCuandoOcupado = true,
    deshabilitado = false,
    autoEnfocar = true,
    etiquetaBoton = 'Capturar',
    buscarSugerencias,
    accionesExtra,
}: SigiScannerBarProps) {
    const [valor, setValor] = useState('');
    const [focoContinuo, setFocoContinuo] = useState(autoEnfocar);
    const [sugerenciasManuales, setSugerenciasManuales] = useState<SigiScannerSuggestion[]>([]);
    const [mostrarSugerencias, setMostrarSugerencias] = useState(false);
    const inputRef = useRef<HTMLInputElement | null>(null);
    const tiemposInputRef = useRef<number[]>([]);
    const timerSinEnterInputRef = useRef<number | null>(null);
    const buscarSugerenciasRef = useRef(buscarSugerencias);
    buscarSugerenciasRef.current = buscarSugerencias;

    const limpiarMetricasInput = () => {
        if (timerSinEnterInputRef.current !== null) {
            window.clearTimeout(timerSinEnterInputRef.current);
            timerSinEnterInputRef.current = null;
        }
        tiemposInputRef.current = [];
    };

    const despacharCodigo = (crudo: string, terminador: LecturaEscanerHid['terminador'], tiempos: number[] = []) => {
        if (deshabilitado) {
            return;
        }
        const limpio = crudo.trim();
        if (!limpio) {
            return;
        }

        limpiarMetricasInput();
        setValor('');
        setSugerenciasManuales([]);
        setMostrarSugerencias(false);

        const duracionMs = tiempos.length >= 2 ? Math.max(1, Math.round(tiempos[tiempos.length - 1] - tiempos[0])) : 0;
        const msPorTecla = tiempos.length >= 2 ? Number((duracionMs / (tiempos.length - 1)).toFixed(1)) : 0;
        const esRafagaHid = terminador === 'Auto-ráfaga (sin Enter)' || (terminador !== 'Manual / Cámara' && tiempos.length >= 3 && msPorTecla <= 55);

        const { normalizado, cambioGuion } = normalizarCodigoEscaner(limpio);

        const telemetria: LecturaEscanerHid = {
            codigoCrudo: limpio,
            codigoNormalizado: normalizado,
            normalizoGuion: cambioGuion,
            caracteres: limpio.length,
            duracionMs,
            msPorTecla,
            terminador,
            esRafagaHid,
            hora: new Date().toLocaleTimeString('es-PE', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            }),
        };

        registrarActividadEscanerEnSesion(telemetria);
        onCapturar(normalizado, telemetria);

        if (focoContinuo) {
            requestAnimationFrame(() => inputRef.current?.focus());
        }
    };

    const hidHabilitado = !deshabilitado && !(ocupado && pausarHidCuandoOcupado);

    useEscanerHid({
        habilitado: hidHabilitado,
        onLectura: (lectura) => {
            onCapturar(lectura.codigoNormalizado, lectura);
            if (focoContinuo) {
                requestAnimationFrame(() => inputRef.current?.focus());
            }
        },
    });

    const { videoRef, camaraActiva, errorCamara, iniciarCamara, detenerCamara } = useLectorCamara((detectado) => {
        despacharCodigo(detectado, 'Manual / Cámara');
    });

    useEffect(() => {
        if (focoContinuo && !ocupado && !deshabilitado) {
            inputRef.current?.focus();
        }
    }, [focoContinuo, ocupado, deshabilitado]);

    useEffect(() => {
        return () => limpiarMetricasInput();
    }, []);

    useEffect(() => {
        const fn = buscarSugerenciasRef.current;
        const q = valor.trim();
        if (!fn || q.length < 2 || deshabilitado) {
            setSugerenciasManuales([]);
            return;
        }
        const abort = new AbortController();
        const timer = window.setTimeout(async () => {
            // Si fue una rafaga rapida HID (< 40 ms/tecla), no abrir menu manual
            const t = tiemposInputRef.current;
            if (t.length >= 3 && (t[t.length - 1] - t[0]) / (t.length - 1) <= 40) {
                return;
            }
            try {
                const lista = await fn(q, abort.signal);
                if (!abort.signal.aborted) {
                    setSugerenciasManuales(lista.slice(0, 8));
                    setMostrarSugerencias(true);
                }
            } catch {
                // Ignorar cancelacion
            }
        }, 180);

        return () => {
            window.clearTimeout(timer);
            abort.abort();
        };
    }, [valor, deshabilitado]);

    const manejarKeyDownInput = (e: ReactKeyboardEvent<HTMLInputElement>) => {
        const ahora = performance.now();
        const tiempos = tiemposInputRef.current;
        const ultimo = tiempos.length > 0 ? tiempos[tiempos.length - 1] : 0;

        if (e.key === 'Tab' && valor.trim().length >= 3 && tiempos.length >= 3 && ahora - ultimo <= 220) {
            e.preventDefault();
            despacharCodigo(valor, 'Tab', [...tiempos]);
            return;
        }

        if (e.key === 'Enter') {
            e.preventDefault();
            const esRapido = tiempos.length >= 3 && ahora - ultimo <= 250;
            despacharCodigo(valor, esRapido ? 'Enter' : 'Manual / Cámara', [...tiempos]);
            return;
        }

        if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
            if (tiempos.length > 0 && ahora - ultimo > 150) {
                tiemposInputRef.current = [];
            }
            tiemposInputRef.current.push(ahora);

            if (timerSinEnterInputRef.current !== null) {
                window.clearTimeout(timerSinEnterInputRef.current);
            }

            // Si la pistola HBAPOS U2-B envia una rafaga rapida sin Enter al final, auto-captura tras 180 ms
            timerSinEnterInputRef.current = window.setTimeout(() => {
                const actuales = inputRef.current?.value ?? '';
                const t = tiemposInputRef.current;
                if (actuales.trim().length >= 4 && t.length >= 4) {
                    const duracion = t[t.length - 1] - t[0];
                    const promedio = duracion / (t.length - 1);
                    if (promedio <= 35) {
                        despacharCodigo(actuales, 'Auto-ráfaga (sin Enter)', [...t]);
                    }
                }
            }, 180);
        }
    };

    const manejarSubmit = (e: FormEvent) => {
        e.preventDefault();
        despacharCodigo(valor, tiemposInputRef.current.length >= 3 ? 'Enter' : 'Manual / Cámara', [...tiemposInputRef.current]);
    };

    return (
        <div className="border-line bg-surface space-y-3 rounded-[4px] border p-4 sm:p-5">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="text-ink flex items-center gap-2 text-[13px] font-medium">
                    <ScanBarcode size={16} strokeWidth={1.5} className="text-wine" />
                    <span>Captura activa · Funciona con o sin clic en la caja (USB / Bluetooth HID y Cámara)</span>
                </div>
                <label
                    className="text-mute inline-flex cursor-pointer items-center gap-2 text-[12px] select-none"
                    title="Después de cada lectura el cursor vuelve solo a la casilla del código, para seguir disparando la pistola sin hacer clic. Desmárquelo si necesita escribir en otro campo de la pantalla."
                >
                    <input
                        type="checkbox"
                        checked={focoContinuo}
                        onChange={(e) => setFocoContinuo(e.target.checked)}
                        disabled={deshabilitado}
                        className="border-line accent-wine h-3.5 w-3.5 rounded-[3px]"
                    />
                    <span>Volver solo a la casilla del código tras cada lectura</span>
                </label>
            </div>

            <form onSubmit={manejarSubmit} className="flex flex-col gap-2.5 sm:flex-row">
                <div className="relative flex-1">
                    <input
                        ref={inputRef}
                        data-sigi-scanner-input="true"
                        type="text"
                        value={valor}
                        disabled={deshabilitado}
                        onFocus={() => {
                            if (sugerenciasManuales.length > 0) setMostrarSugerencias(true);
                        }}
                        onBlur={() => {
                            window.setTimeout(() => setMostrarSugerencias(false), 160);
                        }}
                        onChange={(e) => setValor(e.target.value)}
                        onKeyDown={manejarKeyDownInput}
                        placeholder={placeholder}
                        autoComplete="off"
                        autoCorrect="off"
                        autoCapitalize="characters"
                        spellCheck={false}
                        aria-label="Código de barras o QR del bien"
                        className="border-line bg-surface text-ink placeholder:text-mute focus:border-wine disabled:bg-tint disabled:text-mute w-full rounded-[4px] border px-3.5 py-2.5 font-mono text-[14px] placeholder:font-sans focus:outline-none"
                    />
                    {mostrarSugerencias && sugerenciasManuales.length > 0 && valor.trim().length >= 2 && (
                        <div className="border-line bg-surface absolute top-full right-0 left-0 z-40 mt-1 max-h-72 overflow-y-auto rounded-[4px] border">
                            <ul className="divide-line divide-y">
                                {sugerenciasManuales.map((s) => (
                                    <li key={s.key}>
                                        <button
                                            type="button"
                                            onMouseDown={(e) => {
                                                e.preventDefault();
                                                despacharCodigo(s.codigo, 'Manual / Cámara');
                                            }}
                                            className="text-ink hover:bg-tint flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-[13px]"
                                        >
                                            <div className="min-w-0">
                                                <p className="text-ink truncate font-medium">{s.descripcion}</p>
                                                {s.subtitulo && <p className="text-mute text-[12px]">{s.subtitulo}</p>}
                                            </div>
                                            <SigiCodeBadge>{s.codigo}</SigiCodeBadge>
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <SigiButton
                        type="submit"
                        variant="primary"
                        icon={CornerDownLeft}
                        loading={ocupado}
                        disabled={deshabilitado || valor.trim() === ''}
                        className="flex-1 sm:flex-none"
                    >
                        {etiquetaBoton}
                    </SigiButton>
                    <SigiButton
                        type="button"
                        variant="secondary"
                        icon={camaraActiva ? CameraOff : Camera}
                        disabled={deshabilitado}
                        onClick={() => (camaraActiva ? detenerCamara() : void iniciarCamara())}
                        className="flex-1 sm:flex-none"
                    >
                        {camaraActiva ? 'Cerrar cámara' : 'Cámara'}
                    </SigiButton>
                    {accionesExtra}
                </div>
            </form>

            {errorCamara && (
                <SigiAlert tone="pendiente" icon={AlertCircle}>
                    {errorCamara}
                </SigiAlert>
            )}

            {camaraActiva && (
                <div className="border-line bg-tint overflow-hidden rounded-[4px] border p-3">
                    <video
                        ref={videoRef}
                        muted
                        playsInline
                        className="border-line bg-page mx-auto max-h-[240px] w-full rounded-[4px] border object-cover sm:max-w-md"
                    />
                    <p className="text-mute mt-2 text-center text-[12px]">
                        Apunte la cámara trasera hacia la etiqueta Code 128 o código QR. La lectura se procesa automáticamente al enfocar.
                    </p>
                </div>
            )}
        </div>
    );
}
