import { ModuloClave, SigiAlert, SigiButton, SigiLayout, SigiPageHeader, SigiSelect } from '@/components/sigi';
import { EtiquetaCode128Item } from '@/modules/BienesPatrimoniales/types/bienes';
import { router, usePage } from '@inertiajs/react';
import { AlertCircle, Download, Layers, Printer } from 'lucide-react';
import { useMemo, useRef } from 'react';

interface LoteEtiquetasMeta {
    total_bienes: number;
    total_etiquetas: number;
    bienes_en_bloque: number;
    bloque_actual: number;
    total_bloques: number;
    bienes_por_bloque: number;
    max_etiquetas_bloque: number;
    etiqueta_desde: number;
    etiqueta_hasta: number;
    requiere_bloques: boolean;
}

interface ImprimirEtiquetasProps {
    moduloActual: ModuloClave;
    modoSeleccion?: 'manual' | 'filtros';
    filtros?: {
        criterio: string;
        estado?: string;
        motivo_baja?: string;
        ubicacion_id: string;
        taller_id: string;
        buscar: string;
        campo_fecha: string;
        fecha_desde: string;
        fecha_hasta: string;
    };
    bienIds: number[];
    idsExcluidos?: number[];
    copias: number;
    etiquetas: EtiquetaCode128Item[];
    loteMeta?: LoteEtiquetasMeta;
}

export default function ImprimirEtiquetas({
    moduloActual,
    modoSeleccion = 'manual',
    filtros,
    bienIds,
    idsExcluidos = [],
    copias,
    etiquetas,
    loteMeta,
}: ImprimirEtiquetasProps) {
    const pageProps = usePage().props as { csrf_token?: string };
    const csrfToken = pageProps.csrf_token ?? '';
    const pdfFormRef = useRef<HTMLFormElement | null>(null);

    const idsCsv = bienIds.join(',');
    const excluidosCsv = idsExcluidos.join(',');
    const bloqueActual = loteMeta?.bloque_actual ?? 1;

    const construirPayload = (nuevasCopias: number, nuevoBloque: number) => ({
        modo_seleccion: modoSeleccion,
        ids: idsCsv,
        ids_excluidos: excluidosCsv,
        criterio: filtros?.criterio ?? 'operativos',
        estado: filtros?.estado ?? '',
        motivo_baja: filtros?.motivo_baja ?? '',
        ubicacion_id: filtros?.ubicacion_id ?? '',
        taller_id: filtros?.taller_id ?? '',
        buscar: filtros?.buscar ?? '',
        campo_fecha: filtros?.campo_fecha ?? 'fecha_registro',
        fecha_desde: filtros?.fecha_desde ?? '',
        fecha_hasta: filtros?.fecha_hasta ?? '',
        copias: nuevasCopias,
        bloque: nuevoBloque,
    });

    const actualizarServidor = (nuevasCopias: number, nuevoBloque = 1) => {
        const payload = construirPayload(nuevasCopias, nuevoBloque);

        if (modoSeleccion === 'filtros' || bienIds.length > 50) {
            router.post(route('bienes.etiquetas.imprimir'), payload, {
                preserveState: true,
                preserveScroll: true,
            });
            return;
        }

        router.get(
            route('bienes.etiquetas.imprimir'),
            {
                ids: idsCsv,
                copias: nuevasCopias,
                bloque: nuevoBloque > 1 ? nuevoBloque : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const opcionesBloques = useMemo(() => {
        if (!loteMeta?.requiere_bloques) {
            return [];
        }
        const lista: { value: number; label: string }[] = [];
        for (let b = 1; b <= loteMeta.total_bloques; b++) {
            const inicio = (b - 1) * loteMeta.bienes_por_bloque * copias + 1;
            const fin = Math.min(loteMeta.total_etiquetas, b * loteMeta.bienes_por_bloque * copias);
            lista.push({
                value: b,
                label: `Bloque ${b} de ${loteMeta.total_bloques} (etiquetas ${inicio}–${fin})`,
            });
        }
        return lista;
    }, [loteMeta, copias]);

    const payloadActual = construirPayload(copias, bloqueActual);
    const hojasDe50 = useMemo(() => {
        const grupos: Array<Array<EtiquetaCode128Item | null>> = [];
        for (let i = 0; i < etiquetas.length; i += 50) {
            const trozo: Array<EtiquetaCode128Item | null> = etiquetas.slice(i, i + 50);
            while (trozo.length < 50) {
                trozo.push(null);
            }
            grupos.push(trozo);
        }
        return grupos;
    }, [etiquetas]);

    return (
        <SigiLayout title="Vista Impresión Etiquetas 5×10" moduloActual={moduloActual} esModuloAnual={false}>
            <div className="space-y-5 print:hidden">
                <SigiPageHeader
                    backHref={route('bienes.etiquetas.index')}
                    backLabel="Etiquetas"
                    title="Vista de Impresión (Formato fijo A4 · 5 × 10)"
                    actions={
                        etiquetas.length > 0 ? (
                            <>
                                <SigiButton variant="primary" icon={Download} onClick={() => pdfFormRef.current?.submit()}>
                                    {loteMeta?.requiere_bloques
                                        ? `Descargar PDF A4 (Bloque ${bloqueActual}/${loteMeta.total_bloques})`
                                        : 'Descargar PDF A4 (5×10)'}
                                </SigiButton>
                                <SigiButton variant="secondary" icon={Printer} onClick={() => window.print()}>
                                    Imprimir navegador
                                </SigiButton>
                            </>
                        ) : undefined
                    }
                />

                {etiquetas.length > 0 && (
                    <div className="border-line bg-surface space-y-4 rounded-xl border p-5">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div className="w-full sm:max-w-xs">
                                <SigiSelect
                                    label="Copias por bien"
                                    value={copias}
                                    onChange={(e) => actualizarServidor(Number(e.target.value), 1)}
                                    options={[1, 2, 3, 4, 6].map((n) => ({
                                        value: n,
                                        label: `${n} copia${n > 1 ? 's' : ''} por bien`,
                                    }))}
                                />
                            </div>

                            <p className="text-mute text-[13px]">
                                Cuadrícula fija A4 vertical: <span className="text-ink font-medium">5 columnas × 10 filas (38.5 × 25.5 mm)</span> ·{' '}
                                <span className="text-ink font-medium">{etiquetas.length}</span> etiqueta(s) en{' '}
                                <span className="text-ink font-medium">{hojasDe50.length}</span> hoja(s).
                            </p>
                        </div>

                        {loteMeta?.requiere_bloques && (
                            <SigiAlert
                                tone="pendiente"
                                icon={Layers}
                                title={`Bloque ${loteMeta.bloque_actual} de ${loteMeta.total_bloques} (etiquetas ${loteMeta.etiqueta_desde}–${loteMeta.etiqueta_hasta} de ${loteMeta.total_etiquetas})`}
                            >
                                <div className="mt-2 max-w-md">
                                    <SigiSelect
                                        label="Cambiar de bloque"
                                        value={loteMeta.bloque_actual}
                                        onChange={(e) => actualizarServidor(copias, Number(e.target.value))}
                                        options={opcionesBloques}
                                    />
                                </div>
                            </SigiAlert>
                        )}
                    </div>
                )}

                <form ref={pdfFormRef} method="POST" action={route('bienes.etiquetas.pdf')} target="_blank" className="hidden">
                    <input type="hidden" name="_token" value={csrfToken} />
                    <input type="hidden" name="modo_seleccion" value={payloadActual.modo_seleccion} />
                    <input type="hidden" name="ids" value={payloadActual.ids} />
                    <input type="hidden" name="ids_excluidos" value={payloadActual.ids_excluidos} />
                    <input type="hidden" name="criterio" value={payloadActual.criterio} />
                    <input type="hidden" name="estado" value={payloadActual.estado} />
                    <input type="hidden" name="motivo_baja" value={payloadActual.motivo_baja} />
                    <input type="hidden" name="ubicacion_id" value={payloadActual.ubicacion_id} />
                    <input type="hidden" name="taller_id" value={payloadActual.taller_id} />
                    <input type="hidden" name="buscar" value={payloadActual.buscar} />
                    <input type="hidden" name="campo_fecha" value={payloadActual.campo_fecha} />
                    <input type="hidden" name="fecha_desde" value={payloadActual.fecha_desde} />
                    <input type="hidden" name="fecha_hasta" value={payloadActual.fecha_hasta} />
                    <input type="hidden" name="copias" value={String(payloadActual.copias)} />
                    <input type="hidden" name="bloque" value={String(payloadActual.bloque)} />
                </form>
            </div>

            {etiquetas.length === 0 ? (
                <SigiAlert tone="pendiente" icon={AlertCircle} title="Ningún bien seleccionado">
                    Seleccione uno o varios bienes para generar sus etiquetas Code 128 en cuadrícula fija de 50 etiquetas por hoja A4.
                </SigiAlert>
            ) : (
                <div className="space-y-8 overflow-x-auto pb-4 print:space-y-0 print:overflow-visible print:pb-0">
                    {/* Al imprimir: hoja A4 sin márgenes del navegador, misma cuadrícula exacta que el PDF */}
                    <style>{'@media print { @page { size: A4 portrait; margin: 0; } }'}</style>
                    {hojasDe50.map((hoja, idxHoja) => (
                        <section
                            key={idxHoja}
                            aria-label={`Hoja A4 ${idxHoja + 1}`}
                            className="border-line mx-auto h-[297mm] w-[210mm] overflow-hidden rounded-lg border bg-white px-[4.2mm] py-[12mm] text-black print:m-0 print:break-after-page print:rounded-none print:border-0 print:last:break-after-auto"
                        >
                            <div className="grid grid-cols-5 gap-x-[2.275mm] gap-y-[2mm]">
                                {hoja.map((et, pos) =>
                                    et ? (
                                        <article
                                            key={`${et.bien_id}-${et.copia_indice}-${pos}`}
                                            className="h-[25.5mm] w-[38.5mm] overflow-hidden rounded-[1.2mm] border-[0.15mm] border-zinc-900 bg-white px-[1.2mm] py-[1mm] font-[Arial,Helvetica,sans-serif] leading-[1.12] whitespace-nowrap"
                                        >
                                            {et.diseno.descripcion_lineas.map((linea, i) => (
                                                <p key={i} className="text-center font-bold" style={{ fontSize: `${et.diseno.descripcion_pt}pt` }}>
                                                    {linea}
                                                </p>
                                            ))}
                                            <img
                                                src={et.barcode_data_uri}
                                                alt={et.codigo_barras}
                                                className="mx-auto mt-[0.6mm] block w-[31mm] object-fill"
                                                style={{ height: `${et.diseno.barras_mm}mm` }}
                                            />
                                            <p className="mt-[0.4mm] mb-[0.6mm] text-center font-mono text-[6.8pt] leading-[1.05]">
                                                {et.codigo_visible}
                                            </p>
                                            {et.diseno.ubicacion_lineas.map((linea, i) => (
                                                <p key={i} style={{ fontSize: `${et.diseno.meta_pt}pt` }}>
                                                    {i === 0 && <span className="font-bold">Ubicación: </span>}
                                                    {linea}
                                                </p>
                                            ))}
                                            <p style={{ fontSize: `${et.diseno.meta_pt}pt` }}>
                                                <span className="font-bold">Estado:</span> {et.estado}
                                            </p>
                                            <p style={{ fontSize: `${et.diseno.meta_pt}pt` }}>
                                                <span className="font-bold">Fecha Registro:</span> {et.fecha_registro}
                                            </p>
                                        </article>
                                    ) : (
                                        <div key={`vacio-${pos}`} className="h-[25.5mm] w-[38.5mm]" />
                                    ),
                                )}
                            </div>
                        </section>
                    ))}
                </div>
            )}
        </SigiLayout>
    );
}
