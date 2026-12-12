import { SigiEmptyRow, SigiStatusText, SigiTable, SigiTd, SigiTh, SigiThead } from '@/components/sigi';
import { ReactNode } from 'react';
import { BienFichaCompleta, BienHistorialItem, formatearCausalBaja, formatearEstadoBien, tonoEstadoBien } from '../types/bienes';

/*
 * Ficha patrimonial compartida por la ventana "Ficha del bien" (catálogo, escáner) y la página del bien.
 * Orden: identificación y etiqueta → datos del bien → estado y ubicación → baja → historial debajo.
 */

const etiquetasAccion: Record<BienHistorialItem['accion'], string> = {
    creacion: 'Alta inicial',
    edicion: 'Edición de ficha',
    cambio_estado: 'Cambio de estado',
    cambio_ubicacion: 'Traslado de ambiente',
    baja: 'Dado de baja',
    reactivacion: 'Reactivación',
    importacion: 'Carga por Excel',
};

function Campo({ numero, etiqueta, children, className = '' }: { numero: number; etiqueta: string; children: ReactNode; className?: string }) {
    return (
        <div className={className}>
            <dt className="text-mute text-[12px]">
                <span className="text-mute/70 font-mono">{numero}.</span> {etiqueta}
            </dt>
            <dd className="text-ink mt-0.5 text-[13.5px]">{children}</dd>
        </div>
    );
}

function Bloque({ titulo, children }: { titulo: string; children: ReactNode }) {
    return (
        <div className="border-line space-y-3 border-t pt-4 first:border-t-0 first:pt-0">
            <h3 className="text-ink text-[13px] font-semibold tracking-wide uppercase">{titulo}</h3>
            {children}
        </div>
    );
}

/** Réplica a escala de la etiqueta impresa (38.5 × 25.5 mm). */
export function EtiquetaBienPreview({ bien }: { bien: BienFichaCompleta }) {
    // Igual que la etiqueta impresa: todo el texto completo, sin recortes.
    return (
        <div className="w-full max-w-[240px] rounded-md border border-zinc-800 bg-white px-3 py-2.5 font-[Arial,Helvetica,sans-serif] text-black shadow-sm">
            <p className="text-center text-[9.5px] leading-tight font-bold break-words uppercase">{bien.descripcion}</p>
            <img src={bien.barcode_data_uri} alt={`Código de barras ${bien.codigo_unico}`} className="mx-auto my-1 h-10 w-[88%] object-fill" />
            <p className="text-center font-mono text-[11.5px] tracking-wide">
                {bien.codigo_patrimonial}-{bien.correlativo}
            </p>
            <div className="mt-1 text-left text-[8.5px] leading-tight break-words">
                <p>
                    <span className="font-bold">Ubicación:</span> {(bien.ubicacion_nombre ?? '—').toUpperCase()}
                </p>
                <p>
                    <span className="font-bold">Estado:</span> {formatearEstadoBien(bien.estado)}
                </p>
                <p>
                    <span className="font-bold">Fecha Registro:</span> {bien.fecha_registro_legible ?? '—'}
                </p>
            </div>
        </div>
    );
}

export function FichaPatrimonialBien({ bien }: { bien: BienFichaCompleta }) {
    return (
        <div className="space-y-4">
            <Bloque titulo="Identificación">
                <div className="grid grid-cols-1 gap-5 md:grid-cols-[1fr_auto] md:items-center">
                    <div className="space-y-3">
                        {/* Cómo se arma el código de barras: patrimonial + correlativo, sin guion */}
                        <div className="flex flex-wrap items-center gap-2 text-[13px]">
                            <div className="border-line bg-tint/60 rounded-lg border px-3 py-1.5 text-center">
                                <p className="text-mute text-[10.5px]">1. Código patrimonial</p>
                                <p className="text-ink font-mono text-[15px] font-semibold">{bien.codigo_patrimonial}</p>
                            </div>
                            <span className="text-mute text-[16px]">+</span>
                            <div className="border-line bg-tint/60 rounded-lg border px-3 py-1.5 text-center">
                                <p className="text-mute text-[10.5px]">2. Correlativo</p>
                                <p className="text-ink font-mono text-[15px] font-semibold">{bien.correlativo}</p>
                            </div>
                            <span className="text-mute text-[16px]">=</span>
                            <div className="border-ink/40 rounded-lg border px-3 py-1.5 text-center">
                                <p className="text-mute text-[10.5px]">Código de barras (12 dígitos)</p>
                                <p className="text-ink font-mono text-[15px] font-bold">{bien.codigo_unico}</p>
                            </div>
                        </div>
                        <p className="text-mute text-[12px]">
                            El código de barras de la etiqueta es el patrimonial seguido del correlativo. Es lo que lee el escáner.
                        </p>
                        <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <Campo numero={3} etiqueta="Código Margesí (UGEL)">
                                {bien.codigo_margesi ? (
                                    <span className="font-mono">{bien.codigo_margesi}</span>
                                ) : (
                                    <span className="text-mute">—</span>
                                )}
                                <p className="text-mute text-[11.5px]">Código del inventario de la UGEL. No va en la etiqueta.</p>
                            </Campo>
                            <Campo numero={4} etiqueta="Descripción">
                                <span className="font-medium">{bien.descripcion}</span>
                            </Campo>
                        </dl>
                    </div>
                    <div className="flex flex-col items-center gap-1.5">
                        <EtiquetaBienPreview bien={bien} />
                        <p className="text-mute text-[11px]">Así sale la etiqueta impresa</p>
                    </div>
                </div>
            </Bloque>

            <Bloque titulo="Datos del bien">
                <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Campo numero={5} etiqueta="Marca">
                        {bien.marca ?? '—'}
                    </Campo>
                    <Campo numero={6} etiqueta="Modelo">
                        {bien.modelo ?? '—'}
                    </Campo>
                    <Campo numero={7} etiqueta="Color">
                        {bien.color ?? '—'}
                    </Campo>
                    <Campo numero={8} etiqueta="Serie">
                        {bien.serie ?? '—'}
                    </Campo>
                </dl>
            </Bloque>

            <Bloque titulo="Estado y ubicación">
                <dl className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <Campo numero={9} etiqueta="Estado">
                        <SigiStatusText tone={tonoEstadoBien(bien.estado, false)}>{formatearEstadoBien(bien.estado)}</SigiStatusText>
                    </Campo>
                    <Campo numero={10} etiqueta="Fecha de registro (entrada)">
                        {bien.fecha_registro_legible ?? '—'}
                    </Campo>
                    <Campo numero={11} etiqueta="Ubicación">
                        <span className="font-medium">{bien.ubicacion_nombre ?? '—'}</span>
                    </Campo>
                </dl>
            </Bloque>

            <Bloque titulo={bien.en_baja ? 'Baja' : 'Baja (no aplica: bien activo)'}>
                {bien.en_baja ? (
                    <dl className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <Campo numero={12} etiqueta="DOC de baja">
                            <span className="font-medium">{bien.doc_baja ?? '—'}</span>
                        </Campo>
                        <Campo numero={13} etiqueta="Fecha de baja">
                            {bien.fecha_baja_legible ?? '—'}
                        </Campo>
                        <Campo numero={14} etiqueta="Motivo de baja">
                            <SigiStatusText tone="deuda">{formatearCausalBaja(bien.motivo_baja)}</SigiStatusText>
                        </Campo>
                    </dl>
                ) : (
                    <p className="text-mute text-[13px]">Campos 12, 13 y 14 vacíos: el bien está activo.</p>
                )}
            </Bloque>
        </div>
    );
}

const CAMPOS_HISTORIAL: ReadonlyArray<[string, string]> = [
    ['codigo_margesi', 'Margesí'],
    ['descripcion', 'Descripción'],
    ['marca', 'Marca'],
    ['modelo', 'Modelo'],
    ['color', 'Color'],
    ['serie', 'Serie'],
    ['estado', 'Estado'],
    ['fecha_registro', 'Fecha de registro'],
    ['ubicacion_nombre', 'Ubicación'],
    ['doc_baja', 'DOC de baja'],
    ['fecha_baja', 'Fecha de baja'],
    ['motivo_baja', 'Motivo de baja'],
];

function valorHistorial(v: unknown): string {
    if (v === null || v === undefined || v === '') {
        return '—';
    }
    const texto = String(v);
    // Fechas guardadas como AAAA-MM-DD se muestran como DD/MM/AAAA.
    const fecha = /^(\d{4})-(\d{2})-(\d{2})$/.exec(texto);
    return fecha ? `${fecha[3]}/${fecha[2]}/${fecha[1]}` : texto;
}

type LineaCambio = { campo: string; antes?: string; despues: string };

/** Un renglón por atributo: «Estado: B → R», «Ubicación: Aula 1 → Taller». */
function cambiosHistorial(item: BienHistorialItem): LineaCambio[] {
    const antes = item.antes ?? {};
    const despues = item.despues ?? {};
    const sinAntes = Object.keys(antes).length === 0;

    if (item.accion === 'reactivacion') {
        return [
            { campo: 'Condición', antes: 'De baja', despues: 'Activo' },
            { campo: 'Estado', despues: valorHistorial(despues.estado) },
        ];
    }

    // Alta (manual o por Excel): solo lo esencial con lo que entró el bien.
    if (sinAntes) {
        const lineas: LineaCambio[] = [
            { campo: 'Estado', despues: valorHistorial(despues.estado) },
            { campo: 'Ubicación', despues: valorHistorial(despues.ubicacion_nombre) },
        ];
        if (despues.fecha_registro) {
            lineas.push({ campo: 'Fecha de registro', despues: valorHistorial(despues.fecha_registro) });
        }
        if (despues.en_baja) {
            lineas.push({
                campo: 'Baja',
                despues: `${valorHistorial(despues.doc_baja)} · ${valorHistorial(despues.fecha_baja)} · ${valorHistorial(despues.motivo_baja)}`,
            });
        }
        return lineas;
    }

    const lineas: LineaCambio[] = [];
    for (const [clave, etiqueta] of CAMPOS_HISTORIAL) {
        if (!(clave in antes) && !(clave in despues)) {
            continue;
        }
        const a = valorHistorial(antes[clave]);
        const d = valorHistorial(despues[clave]);
        if (a !== d) {
            lineas.push({ campo: etiqueta, antes: a, despues: d });
        }
    }
    if (Boolean(antes.en_baja) !== Boolean(despues.en_baja) && item.accion !== 'baja') {
        lineas.push({ campo: 'Condición', antes: antes.en_baja ? 'De baja' : 'Activo', despues: despues.en_baja ? 'De baja' : 'Activo' });
    }
    return lineas;
}

function CambiosHistorial({ item }: { item: BienHistorialItem }) {
    const lineas = cambiosHistorial(item);
    if (lineas.length === 0) {
        return <span className="text-mute">Sin cambios en los datos</span>;
    }
    return (
        <ul className="space-y-0.5">
            {lineas.map((l) => (
                <li key={l.campo} className="leading-snug">
                    <span className="text-mute">{l.campo}:</span>{' '}
                    {l.antes !== undefined && (
                        <>
                            <span className="text-mute line-through decoration-1">{l.antes}</span>
                            <span className="text-mute"> → </span>
                        </>
                    )}
                    <span className="text-ink font-medium">{l.despues}</span>
                </li>
            ))}
        </ul>
    );
}

export function HistorialBienTabla({ historial }: { historial: BienHistorialItem[] }) {
    return (
        <div className="space-y-2">
            <h3 className="text-ink text-[15px] font-semibold">Historial de movimientos ({historial.length})</h3>
            <p className="text-mute text-[12px]">Cada cambio queda registrado y no se puede borrar.</p>
            <SigiTable>
                <SigiThead>
                    <tr>
                        <SigiTh>Fecha y hora</SigiTh>
                        <SigiTh>Acción</SigiTh>
                        <SigiTh>Qué cambió</SigiTh>
                        <SigiTh>Observación</SigiTh>
                    </tr>
                </SigiThead>
                <tbody>
                    {historial.length === 0 ? (
                        <SigiEmptyRow colSpan={4}>Este bien aún no registra movimientos.</SigiEmptyRow>
                    ) : (
                        historial.map((h) => (
                            <tr key={h.id} className="hover:bg-tint">
                                <SigiTd className="text-mute font-mono text-[12px] whitespace-nowrap">{h.creado_en ?? '—'}</SigiTd>
                                <SigiTd>
                                    <SigiStatusText tone={h.accion === 'baja' ? 'deuda' : h.accion === 'reactivacion' ? 'pendiente' : 'normal'}>
                                        {etiquetasAccion[h.accion] ?? h.accion}
                                    </SigiStatusText>
                                </SigiTd>
                                <SigiTd className="text-[13px]">
                                    <CambiosHistorial item={h} />
                                </SigiTd>
                                <SigiTd className="text-mute text-[13px]">{h.motivo ?? '—'}</SigiTd>
                            </tr>
                        ))
                    )}
                </tbody>
            </SigiTable>
        </div>
    );
}
