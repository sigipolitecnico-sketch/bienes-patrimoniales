import { useCallback, useEffect, useRef, useState } from 'react';

export interface LecturaEscanerHid {
    codigoCrudo: string;
    codigoNormalizado: string;
    normalizoGuion: boolean;
    caracteres: number;
    duracionMs: number;
    msPorTecla: number;
    terminador: 'Enter' | 'Tab' | 'Auto-ráfaga (sin Enter)' | 'Manual / Cámara';
    esRafagaHid: boolean;
    hora: string;
}

export interface EstadoSesionEscaner {
    conectado: boolean;
    ultimaLectura: LecturaEscanerHid | null;
    totalLecturasSesion: number;
}

const STORAGE_KEY = 'sigi.escaner_hid.sesion_v1';
const EVENTO_SINCRONIZACION = 'sigi:escaner-hid-actualizado';

export function normalizarCodigoEscaner(crudo: string): { normalizado: string; cambioGuion: boolean } {
    const limpio = crudo.trim();
    // Si tiene apostrofes o signos tipicos de pistola US en Windows Espanol entre letras/numeros (ej. BP'AIP1'001)
    const reemplazado = limpio.replace(/([A-Za-z0-9])['´`?](?=[A-Za-z0-9])/g, '$1-');
    return {
        normalizado: reemplazado,
        cambioGuion: reemplazado !== limpio,
    };
}

export function leerEstadoSesionEscaner(): EstadoSesionEscaner {
    if (typeof window === 'undefined') {
        return { conectado: false, ultimaLectura: null, totalLecturasSesion: 0 };
    }
    try {
        const guardado = window.sessionStorage.getItem(STORAGE_KEY);
        if (!guardado) {
            return { conectado: false, ultimaLectura: null, totalLecturasSesion: 0 };
        }
        return JSON.parse(guardado) as EstadoSesionEscaner;
    } catch {
        return { conectado: false, ultimaLectura: null, totalLecturasSesion: 0 };
    }
}

export function registrarActividadEscanerEnSesion(lectura: LecturaEscanerHid): EstadoSesionEscaner {
    const previo = leerEstadoSesionEscaner();
    const nuevo: EstadoSesionEscaner = {
        conectado: true,
        ultimaLectura: lectura,
        totalLecturasSesion: previo.totalLecturasSesion + 1,
    };
    if (typeof window !== 'undefined') {
        try {
            window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(nuevo));
            window.dispatchEvent(new CustomEvent(EVENTO_SINCRONIZACION, { detail: nuevo }));
        } catch {
            // Ignorar si sessionStorage esta restringido
        }
    }
    return nuevo;
}

export function reiniciarEstadoSesionEscaner(): EstadoSesionEscaner {
    const inicial: EstadoSesionEscaner = { conectado: false, ultimaLectura: null, totalLecturasSesion: 0 };
    if (typeof window !== 'undefined') {
        try {
            window.sessionStorage.removeItem(STORAGE_KEY);
            window.dispatchEvent(new CustomEvent(EVENTO_SINCRONIZACION, { detail: inicial }));
        } catch {
            // Ignorar
        }
    }
    return inicial;
}

function elementoEsEditableAjeno(el: Element | null): boolean {
    if (!el) {
        return false;
    }
    if (el.getAttribute('data-sigi-scanner-input') === 'true') {
        return false;
    }
    const tag = el.tagName.toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select') {
        const tipo = (el as HTMLInputElement).type?.toLowerCase();
        // Los checkboxes y botones no son campos de texto; no deben bloquear la pistola HID
        if (tag === 'input' && (tipo === 'checkbox' || tipo === 'radio' || tipo === 'button' || tipo === 'submit')) {
            return false;
        }
        return true;
    }
    return (el as HTMLElement).isContentEditable === true;
}

export interface UseEscanerHidOptions {
    habilitado?: boolean;
    onLectura?: (lectura: LecturaEscanerHid) => void;
}

/**
 * Escucha globalmente en `window` las rafagas del escaner fisico USB/Bluetooth HID (HBAPOS U2-B),
 * incluso cuando el usuario NO ha hecho clic dentro de un input, sin interferir con formularios normales.
 */
export function useEscanerHid({ habilitado = true, onLectura }: UseEscanerHidOptions = {}) {
    const [estadoSesion, setEstadoSesion] = useState<EstadoSesionEscaner>(() => leerEstadoSesionEscaner());

    const callbackRef = useRef(onLectura);
    callbackRef.current = onLectura;

    const bufferRef = useRef<{
        caracteres: string[];
        tiempos: number[];
        timerSinEnter: number | null;
    }>({
        caracteres: [],
        tiempos: [],
        timerSinEnter: null,
    });

    const limpiarBuffer = useCallback(() => {
        if (bufferRef.current.timerSinEnter !== null) {
            window.clearTimeout(bufferRef.current.timerSinEnter);
            bufferRef.current.timerSinEnter = null;
        }
        bufferRef.current.caracteres = [];
        bufferRef.current.tiempos = [];
    }, []);

    const emitir = useCallback((crudo: string, tiempos: number[], terminador: LecturaEscanerHid['terminador']) => {
        const texto = crudo.trim();
        if (!texto) {
            return;
        }
        const duracionMs = tiempos.length >= 2 ? Math.max(1, Math.round(tiempos[tiempos.length - 1] - tiempos[0])) : 0;
        const msPorTecla = tiempos.length >= 2 ? Number((duracionMs / (tiempos.length - 1)).toFixed(1)) : 0;
        const esRafagaHid = terminador === 'Auto-ráfaga (sin Enter)' || (tiempos.length >= 3 && msPorTecla <= 55);

        const { normalizado, cambioGuion } = normalizarCodigoEscaner(texto);

        const lectura: LecturaEscanerHid = {
            codigoCrudo: texto,
            codigoNormalizado: normalizado,
            normalizoGuion: cambioGuion,
            caracteres: texto.length,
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

        const actualizado = registrarActividadEscanerEnSesion(lectura);
        setEstadoSesion(actualizado);
        callbackRef.current?.(lectura);
    }, []);

    useEffect(() => {
        const sincronizar = () => setEstadoSesion(leerEstadoSesionEscaner());
        window.addEventListener(EVENTO_SINCRONIZACION, sincronizar);
        return () => window.removeEventListener(EVENTO_SINCRONIZACION, sincronizar);
    }, []);

    useEffect(() => {
        if (!habilitado) {
            return;
        }

        const manejarKeyDown = (e: KeyboardEvent) => {
            // Si el usuario esta escribiendo en un formulario/modal normal, no interceptar
            if (elementoEsEditableAjeno(document.activeElement)) {
                limpiarBuffer();
                return;
            }

            // Si el foco YA esta en el input del escaner, el componente gestiona su propio input
            if (document.activeElement?.getAttribute('data-sigi-scanner-input') === 'true') {
                return;
            }

            if (e.ctrlKey || e.altKey || e.metaKey) {
                return;
            }

            const ahora = performance.now();
            const buf = bufferRef.current;
            const ultimoTiempo = buf.tiempos.length > 0 ? buf.tiempos[buf.tiempos.length - 1] : 0;

            if (e.key === 'Enter' || e.key === 'Tab') {
                // Solo interceptar si habia una rafaga reciente en el buffer global
                if (buf.caracteres.length >= 3 && ahora - ultimoTiempo <= 250) {
                    e.preventDefault();
                    e.stopPropagation();
                    const codigo = buf.caracteres.join('');
                    const copiaTiempos = [...buf.tiempos];
                    limpiarBuffer();
                    emitir(codigo, copiaTiempos, e.key === 'Tab' ? 'Tab' : 'Enter');
                } else {
                    limpiarBuffer();
                }
                return;
            }

            if (e.key.length === 1) {
                // Si paso demasiado tiempo desde la ultima tecla (> 140 ms), empezamos nueva secuencia
                if (buf.tiempos.length > 0 && ahora - ultimoTiempo > 140) {
                    limpiarBuffer();
                }

                buf.caracteres.push(e.key);
                buf.tiempos.push(ahora);

                if (buf.timerSinEnter !== null) {
                    window.clearTimeout(buf.timerSinEnter);
                }

                // Respaldo automatico si el escaner HBAPOS U2-B no tiene sufijo Enter configurado:
                // una rafaga de >= 4 caracteres con promedio <= 35 ms/tecla se dispara tras 180 ms de silencio.
                buf.timerSinEnter = window.setTimeout(() => {
                    const cant = buf.caracteres.length;
                    if (cant >= 4 && buf.tiempos.length >= 4) {
                        const duracion = buf.tiempos[buf.tiempos.length - 1] - buf.tiempos[0];
                        const promedio = duracion / (cant - 1);
                        if (promedio <= 35) {
                            const codigo = buf.caracteres.join('');
                            const copiaTiempos = [...buf.tiempos];
                            limpiarBuffer();
                            emitir(codigo, copiaTiempos, 'Auto-ráfaga (sin Enter)');
                            return;
                        }
                    }
                    limpiarBuffer();
                }, 180);
            }
        };

        window.addEventListener('keydown', manejarKeyDown, true);
        return () => {
            window.removeEventListener('keydown', manejarKeyDown, true);
            limpiarBuffer();
        };
    }, [habilitado, emitir, limpiarBuffer]);

    return {
        estadoSesion,
        registrarManualOCamara: (codigo: string) => {
            emitir(codigo, [], 'Manual / Cámara');
        },
        reiniciarVerificacion: () => {
            setEstadoSesion(reiniciarEstadoSesionEscaner());
        },
    };
}
