import { SigiScannerBar, SigiScannerSuggestion } from '@/components/sigi';
import { LecturaEscanerHid } from '@/hooks/use-escaner-hid';
import { sigiFetch } from '@/lib/sigi-fetch';
import { useCallback } from 'react';
import { BienItem } from '../types/bienes';

export interface BarraCapturaCodigoProps {
    onCapturar: (codigo: string, telemetria?: LecturaEscanerHid) => void;
    placeholder?: string;
    ocupado?: boolean;
    autoEnfocar?: boolean;
    etiquetaBoton?: string;
}

/**
 * Adaptador de Bienes Patrimoniales sobre SigiScannerBar con autocompletado remoto del catalogo general.
 */
export function BarraCapturaCodigo({
    onCapturar,
    placeholder,
    ocupado = false,
    autoEnfocar = true,
    etiquetaBoton = 'Capturar',
}: BarraCapturaCodigoProps) {
    const buscarSugerenciasCatalogo = useCallback(async (q: string, signal: AbortSignal): Promise<SigiScannerSuggestion[]> => {
        const resp = await sigiFetch(`${route('bienes.sugerencias')}?q=${encodeURIComponent(q)}`, { signal });
        if (!resp.ok) {
            return [];
        }
        const json = (await resp.json()) as { sugerencias?: BienItem[] };
        return (json.sugerencias ?? []).slice(0, 8).map((b) => ({
            key: b.id,
            codigo: b.codigo_unico,
            descripcion: b.descripcion,
            subtitulo: b.ubicacion_nombre ?? 'Sin ubicación',
        }));
    }, []);

    return (
        <SigiScannerBar
            onCapturar={onCapturar}
            placeholder={placeholder}
            ocupado={ocupado}
            autoEnfocar={autoEnfocar}
            etiquetaBoton={etiquetaBoton}
            buscarSugerencias={buscarSugerenciasCatalogo}
        />
    );
}
