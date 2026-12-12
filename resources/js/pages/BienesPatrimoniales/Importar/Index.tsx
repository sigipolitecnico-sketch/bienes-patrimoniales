import {
    ModuloClave,
    SigiAlert,
    SigiButton,
    SigiCodeBadge,
    SigiConfirmModal,
    SigiEmptyRow,
    SigiInput,
    SigiLayout,
    SigiMetricRow,
    SigiModal,
    SigiPageHeader,
    SigiSearchableSelect,
    SigiStatusText,
    SigiTable,
    SigiTd,
    SigiTh,
    SigiThead,
} from '@/components/sigi';
import {
    formatearEstadoBien,
    PrevisualizacionImportacionBienes,
    tonoEstadoBien,
    UbicacionOpcion,
    UbicacionPendienteEmparejar,
} from '@/modules/BienesPatrimoniales/types/bienes';
import { router, useForm } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, Download, FileSpreadsheet, MapPin, Upload } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';

interface ImportarBienesProps {
    moduloActual: ModuloClave;
    previsualizacion: PrevisualizacionImportacionBienes | null;
    ubicacionesActivas: UbicacionOpcion[];
}

const FILAS_POR_TANDA = 200;

type FiltroGrupoPreview = 'todos' | 'nuevo' | 'actualizar' | 'error';

interface DecisionAmbienteForm {
    clave: string;
    texto_original: string;
    cantidad_filas: number;
    modo: 'vincular' | 'crear';
    ubicacion_id: string;
    guardar_alias: boolean;
    nombre_nuevo: string;
}

export default function ImportarBienesIndex({ moduloActual, previsualizacion, ubicacionesActivas }: ImportarBienesProps) {
    const [filtroGrupo, setFiltroGrupo] = useState<FiltroGrupoPreview>('todos');
    const [filasVisibles, setFilasVisibles] = useState(FILAS_POR_TANDA);
    const [modalEmparejarAbierto, setModalEmparejarAbierto] = useState(false);
    const [decisionesAmbientes, setDecisionesAmbientes] = useState<DecisionAmbienteForm[]>([]);
    const [procesandoEmparejamiento, setProcesandoEmparejamiento] = useState(false);
    const [confirmarSobrescrituraAbierto, setConfirmarSobrescrituraAbierto] = useState(false);

    const formSubida = useForm<{ archivo: File | null; ubicacion_defecto_id: string }>({
        archivo: null,
        ubicacion_defecto_id: previsualizacion?.ubicacion_defecto_id ? String(previsualizacion.ubicacion_defecto_id) : '',
    });

    const formConfirmacion = useForm<{
        lote_id: string;
        omitir_errores: boolean;
    }>({
        lote_id: previsualizacion?.lote_id ?? '',
        omitir_errores: false,
    });

    const opcionesAmbientes = useMemo(
        () =>
            ubicacionesActivas.map((u) => ({
                value: String(u.id),
                label: u.nombre,
                keywords: (u.alias ?? []).join(' '),
            })),
        [ubicacionesActivas],
    );

    const pendientesEmparejar: UbicacionPendienteEmparejar[] = previsualizacion?.ubicaciones_pendientes_emparejar ?? [];

    useEffect(() => {
        formConfirmacion.setData({
            lote_id: previsualizacion?.lote_id ?? '',
            omitir_errores: false,
        });
        setFiltroGrupo('todos');
        setFilasVisibles(FILAS_POR_TANDA);

        const listaPendientes = previsualizacion?.ubicaciones_pendientes_emparejar ?? [];
        if (listaPendientes.length > 0) {
            setDecisionesAmbientes(
                listaPendientes.map((p) => ({
                    clave: p.clave,
                    texto_original: p.texto_original,
                    cantidad_filas: p.cantidad_filas,
                    // Solo se propone vincular cuando hay un ambiente parecido; si no, se crea como ambiente nuevo.
                    modo: p.sugerencia_id && ubicacionesActivas.length > 0 ? 'vincular' : 'crear',
                    ubicacion_id: p.sugerencia_id ? String(p.sugerencia_id) : '',
                    guardar_alias: true,
                    nombre_nuevo: p.texto_original,
                })),
            );
            // La ventana solo se abre sola si algún nombre se parece a un ambiente existente (posible abreviatura).
            setModalEmparejarAbierto(listaPendientes.some((p) => Boolean(p.sugerencia_id)));
        } else {
            setModalEmparejarAbierto(false);
        }
    }, [previsualizacion?.lote_id, JSON.stringify(previsualizacion?.ubicaciones_pendientes_emparejar)]);

    const manejarPrevisualizar = (e: FormEvent) => {
        e.preventDefault();
        formSubida.post(route('bienes.importar.previsualizar'), {
            forceFormData: true,
        });
    };

    const aplicarEmparejamientoAmbientes = (e: FormEvent) => {
        e.preventDefault();
        if (!previsualizacion) {
            return;
        }
        setProcesandoEmparejamiento(true);
        router.post(
            route('bienes.importar.resolver-ubicaciones'),
            {
                lote_id: previsualizacion.lote_id,
                decisiones: decisionesAmbientes.map((d) => ({
                    clave: d.clave,
                    modo: d.modo,
                    ubicacion_id: d.modo === 'vincular' && d.ubicacion_id ? Number(d.ubicacion_id) : null,
                    guardar_alias: d.modo === 'vincular' ? d.guardar_alias : false,
                    nombre_nuevo: d.modo === 'crear' ? d.nombre_nuevo : null,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setProcesandoEmparejamiento(false),
                onSuccess: () => setModalEmparejarAbierto(false),
            },
        );
    };

    const ejecutarConfirmacionFinal = () => {
        formConfirmacion.post(route('bienes.importar.confirmar'), {
            onFinish: () => setConfirmarSobrescrituraAbierto(false),
        });
    };

    const manejarClickConfirmar = (e: FormEvent) => {
        e.preventDefault();
        if ((previsualizacion?.actualizaciones ?? 0) > 0) {
            setConfirmarSobrescrituraAbierto(true);
            return;
        }
        ejecutarConfirmacionFinal();
    };

    const puedeConfirmar =
        previsualizacion !== null && previsualizacion.validas > 0 && (previsualizacion.con_errores === 0 || formConfirmacion.data.omitir_errores);

    const filasFiltradas = useMemo(() => {
        if (!previsualizacion) {
            return [];
        }
        if (filtroGrupo === 'todos') {
            return previsualizacion.filas;
        }
        return previsualizacion.filas.filter((f) => f.grupo === filtroGrupo);
    }, [previsualizacion, filtroGrupo]);

    // Con 6000 filas el navegador se pone lento: se muestran por tandas.
    const filasMostradas = filasFiltradas.slice(0, filasVisibles);

    return (
        <SigiLayout title="Importar Bienes desde Excel" moduloActual={moduloActual} esModuloAnual={false}>
            <SigiPageHeader
                backHref={route('bienes.index')}
                backLabel="Bienes Patrimoniales"
                title="Importar desde Excel"
                actions={
                    <a href={route('bienes.importar.plantilla')}>
                        <SigiButton variant="secondary" icon={Download}>
                            Descargar plantilla 14 columnas .xlsx
                        </SigiButton>
                    </a>
                }
            />

            <form onSubmit={manejarPrevisualizar} className="border-line bg-surface space-y-4 rounded-xl border p-6">
                <div className="border-line flex flex-col gap-1 border-b pb-3">
                    <h2 className="text-ink text-[16px] font-semibold">
                        1. Seleccionar plantilla o archivo de actualización anual (.xlsx, .xls o .csv)
                    </h2>
                    <p className="text-mute text-[12.5px]">
                        Orden oficial de 14 columnas:{' '}
                        <span className="text-ink font-mono text-[11.5px]">
                            1. Código patrimonial (8 díg.) · 2. Correlativo (4 díg.) · 3. Código Margesí · 4. Descripción · 5. Marca · 6. Modelo · 7.
                            Color · 8. Serie · 9. Estado (N/B/R/M/X/Y) · 10. Fecha de registro (DD/MM/AAAA) · 11. Ubicación · 12. DOC baja · 13. Fecha
                            de baja · 14. Motivo de baja
                        </span>
                    </p>
                </div>

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div className="lg:col-span-5">
                        <label className="text-ink mb-1.5 block text-[13px] font-medium">Archivo Excel *</label>
                        <input
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            aria-label="Archivo Excel de bienes patrimoniales"
                            onChange={(e) => formSubida.setData('archivo', e.target.files?.[0] ?? null)}
                            className="border-line bg-surface text-ink file:border-line file:bg-tint file:text-ink w-full rounded-lg border px-3 py-2 text-[13.5px] file:mr-3 file:rounded-md file:border file:px-3 file:py-1 file:text-[12.5px] file:font-medium"
                        />
                        {formSubida.errors.archivo && <p className="text-debt mt-1.5 text-[12px]">{formSubida.errors.archivo}</p>}
                    </div>

                    <div className="lg:col-span-4">
                        <SigiSearchableSelect
                            label="Ubicación por defecto (solo celdas vacías)"
                            options={opcionesAmbientes}
                            value={formSubida.data.ubicacion_defecto_id}
                            allowEmpty
                            emptyOptionLabel="Ninguna (exigir columna Ubicación)"
                            onChange={(val) => formSubida.setData('ubicacion_defecto_id', val)}
                            error={formSubida.errors.ubicacion_defecto_id}
                        />
                    </div>

                    <div className="flex items-end lg:col-span-3">
                        <SigiButton
                            type="submit"
                            variant="primary"
                            icon={Upload}
                            loading={formSubida.processing}
                            disabled={!formSubida.data.archivo}
                            className="w-full justify-center"
                        >
                            Analizar y previsualizar
                        </SigiButton>
                    </div>
                </div>
            </form>

            {previsualizacion && (
                <section className="space-y-5">
                    <SigiMetricRow
                        items={[
                            {
                                label: 'Filas analizadas',
                                value: previsualizacion.total_filas,
                                detail: previsualizacion.nombre_archivo,
                                tone: 'info',
                            },
                            {
                                label: 'Nuevos',
                                value: previsualizacion.nuevos,
                                detail: 'Se agregarán al catálogo',
                                tone: 'ok',
                            },
                            {
                                label: 'Existentes a actualizar',
                                value: previsualizacion.actualizaciones,
                                detail: 'Reconocidos por Patrimonial + Correlativo',
                                tone: 'pendiente',
                            },
                            {
                                label: 'Con error / conflicto',
                                value: previsualizacion.con_errores,
                                detail: previsualizacion.con_errores > 0 ? 'Requieren revisión o exclusión' : 'Sin conflictos detectados',
                                tone: previsualizacion.con_errores > 0 ? 'deuda' : 'default',
                            },
                        ]}
                    />

                    {pendientesEmparejar.length > 0 && (
                        <SigiAlert
                            tone="pendiente"
                            icon={MapPin}
                            title={`${pendientesEmparejar.length} ubicación(es) del Excel no existen todavía en Ambientes`}
                        >
                            <div className="mt-1 flex flex-wrap items-center justify-between gap-2">
                                <span>
                                    No es obligatorio vincularlas: al confirmar, las que sigan sin vincular se crean solas como ambientes nuevos.
                                    Revíselas solo si alguna es una abreviatura de un ambiente que ya existe (por ejemplo «AIP» = «Aula de
                                    Innovación»).
                                </span>
                                <SigiButton variant="primary" icon={MapPin} onClick={() => setModalEmparejarAbierto(true)}>
                                    Revisar ubicaciones ({pendientesEmparejar.length})
                                </SigiButton>
                            </div>
                        </SigiAlert>
                    )}

                    {formConfirmacion.errors.lote_id && (
                        <SigiAlert tone="deuda" icon={AlertCircle}>
                            {formConfirmacion.errors.lote_id}
                        </SigiAlert>
                    )}

                    {previsualizacion.con_errores > 0 ? (
                        <SigiAlert
                            tone="pendiente"
                            icon={AlertCircle}
                            title={`Se detectaron ${previsualizacion.con_errores} fila(s) con errores o conflictos`}
                        >
                            Corrija las filas fallidas en su Excel o marque la casilla inferior para procesar únicamente las{' '}
                            {previsualizacion.validas} fila(s) válidas.
                        </SigiAlert>
                    ) : (
                        previsualizacion.validas > 0 && (
                            <SigiAlert tone="ok" icon={CheckCircle2} title="Previsualización validada sin errores">
                                Todas las filas cumplen las reglas de unicidad, formato de fechas DD/MM/AAAA y catálogos SBN.
                            </SigiAlert>
                        )
                    )}

                    {/* Confirmación arriba: con miles de filas no hay que bajar hasta el final */}
                    <form
                        onSubmit={manejarClickConfirmar}
                        className="border-line bg-surface flex flex-col gap-4 rounded-xl border p-5 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            {previsualizacion.con_errores > 0 && previsualizacion.validas > 0 ? (
                                <label className="text-ink inline-flex cursor-pointer items-center gap-2.5 text-[13.5px]">
                                    <input
                                        type="checkbox"
                                        checked={formConfirmacion.data.omitir_errores}
                                        onChange={(e) => formConfirmacion.setData('omitir_errores', e.target.checked)}
                                        className="border-line accent-wine h-4 w-4 rounded"
                                    />
                                    <span>
                                        Procesar únicamente las {previsualizacion.validas} fila(s) válidas y omitir las {previsualizacion.con_errores}{' '}
                                        con error/conflicto
                                    </span>
                                </label>
                            ) : (
                                <p className="text-mute text-[13px]">
                                    Se registrarán {previsualizacion.nuevos} bien(es) nuevo(s) y se actualizarán {previsualizacion.actualizaciones}{' '}
                                    existente(s).
                                </p>
                            )}
                        </div>

                        <SigiButton
                            type="submit"
                            variant="primary"
                            icon={FileSpreadsheet}
                            loading={formConfirmacion.processing}
                            disabled={!puedeConfirmar}
                        >
                            Confirmar carga masiva ({previsualizacion.validas})
                        </SigiButton>
                    </form>

                    {/* Filtros claros por grupo: Todos / Nuevos / Existentes a actualizar / Con error o conflicto */}
                    <div className="flex flex-wrap items-center gap-2">
                        {(
                            [
                                { id: 'todos', label: `Todos (${previsualizacion.total_filas})` },
                                { id: 'nuevo', label: `Nuevos (${previsualizacion.nuevos})` },
                                {
                                    id: 'actualizar',
                                    label: `Existentes a actualizar (${previsualizacion.actualizaciones})`,
                                },
                                { id: 'error', label: `Con error / conflicto (${previsualizacion.con_errores})` },
                            ] as const
                        ).map((tab) => (
                            <SigiButton
                                key={tab.id}
                                type="button"
                                variant={filtroGrupo === tab.id ? 'primary' : 'secondary'}
                                onClick={() => {
                                    setFiltroGrupo(tab.id);
                                    setFilasVisibles(FILAS_POR_TANDA);
                                }}
                            >
                                {tab.label}
                            </SigiButton>
                        ))}
                    </div>

                    <SigiTable>
                        <SigiThead>
                            <tr>
                                <SigiTh>Fila</SigiTh>
                                <SigiTh>Clasificación</SigiTh>
                                <SigiTh>Patrimonial · Corr. / Margesí</SigiTh>
                                <SigiTh>Descripción</SigiTh>
                                <SigiTh>Estado · F. Registro</SigiTh>
                                <SigiTh>Ubicación</SigiTh>
                                <SigiTh>Cambios o Errores</SigiTh>
                            </tr>
                        </SigiThead>
                        <tbody>
                            {filasFiltradas.length === 0 ? (
                                <SigiEmptyRow colSpan={7}>No hay filas en este grupo.</SigiEmptyRow>
                            ) : (
                                filasMostradas.map((item) => (
                                    <tr key={item.fila} className="hover:bg-tint/50">
                                        <SigiTd>
                                            <SigiCodeBadge>{item.fila}</SigiCodeBadge>
                                        </SigiTd>
                                        <SigiTd>
                                            {item.grupo === 'error' ? (
                                                <SigiStatusText tone="deuda">
                                                    {item.es_conflicto ? 'Conflicto duplicado' : 'Con error'}
                                                </SigiStatusText>
                                            ) : item.grupo === 'actualizar' ? (
                                                <SigiStatusText tone="pendiente">Actualizar existente</SigiStatusText>
                                            ) : (
                                                <SigiStatusText tone="normal">Nuevo</SigiStatusText>
                                            )}
                                        </SigiTd>
                                        <SigiTd>
                                            <div className="flex flex-col items-start gap-0.5">
                                                {item.datos.codigo_patrimonial || item.datos.correlativo ? (
                                                    <SigiCodeBadge>
                                                        {item.datos.codigo_patrimonial || '—'}-{item.datos.correlativo || '—'}
                                                    </SigiCodeBadge>
                                                ) : (
                                                    <span className="text-debt">Sin código</span>
                                                )}
                                                {item.datos.codigo_margesi && (
                                                    <span className="text-mute font-mono text-[11px]">Margesí: {item.datos.codigo_margesi}</span>
                                                )}
                                            </div>
                                        </SigiTd>
                                        <SigiTd>
                                            <p className="text-ink font-medium">{item.datos.descripcion || '—'}</p>
                                            {(item.datos.marca || item.datos.modelo || item.datos.serie) && (
                                                <p className="text-mute text-[12px]">
                                                    {[item.datos.marca, item.datos.modelo, item.datos.serie].filter(Boolean).join(' · ')}
                                                </p>
                                            )}
                                        </SigiTd>
                                        <SigiTd>
                                            <div className="space-y-1">
                                                <SigiStatusText tone={tonoEstadoBien(item.datos.estado, item.datos.en_baja)}>
                                                    {formatearEstadoBien(item.datos.estado)}
                                                </SigiStatusText>
                                                {item.fecha_registro_legible && (
                                                    <p className="text-mute font-mono text-[11px]">{item.fecha_registro_legible}</p>
                                                )}
                                                {item.datos.en_baja && (
                                                    <p className="text-debt text-[11px]">
                                                        Baja: {item.datos.doc_baja} · {item.fecha_baja_legible} · {item.datos.motivo_baja}
                                                    </p>
                                                )}
                                            </div>
                                        </SigiTd>
                                        <SigiTd>
                                            <p className="text-ink">{item.ubicacion_resuelta_nombre}</p>
                                            {item.origen_ubicacion === 'nueva' && (
                                                <p className="text-pend text-[11px]">Ambiente nuevo (se creará al confirmar)</p>
                                            )}
                                        </SigiTd>
                                        <SigiTd>
                                            {!item.valido ? (
                                                <ul className="text-debt space-y-0.5 text-[12px]">
                                                    {item.errores.map((err, idx) => (
                                                        <li key={idx}>{err}</li>
                                                    ))}
                                                </ul>
                                            ) : item.grupo === 'actualizar' ? (
                                                (item.cambios_detectados?.length ?? 0) > 0 ? (
                                                    <ul className="text-ink space-y-0.5 text-[12px]">
                                                        {item.cambios_detectados!.map((c, idx) => (
                                                            <li key={idx}>
                                                                <span className="text-mute font-medium">{c.campo}:</span>{' '}
                                                                <span className="line-through opacity-70">{c.antes}</span> →{' '}
                                                                <span className="font-medium">{c.despues}</span>
                                                            </li>
                                                        ))}
                                                    </ul>
                                                ) : (
                                                    <span className="text-mute text-[12px]">Sin diferencias</span>
                                                )
                                            ) : (
                                                <SigiStatusText tone="normal">Alta nueva lista</SigiStatusText>
                                            )}
                                        </SigiTd>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </SigiTable>

                    {filasFiltradas.length > filasMostradas.length && (
                        <div className="flex items-center justify-center gap-3">
                            <span className="text-mute text-[12.5px]">
                                Mostrando {filasMostradas.length} de {filasFiltradas.length} filas
                            </span>
                            <SigiButton type="button" variant="secondary" onClick={() => setFilasVisibles((n) => n + FILAS_POR_TANDA)}>
                                Mostrar {Math.min(FILAS_POR_TANDA, filasFiltradas.length - filasMostradas.length)} más
                            </SigiButton>
                        </div>
                    )}
                </section>
            )}

            {/* Ventana emergente agrupada de emparejamiento de Ambientes desconocidos */}
            <SigiModal
                open={modalEmparejarAbierto && decisionesAmbientes.length > 0}
                onClose={() => setModalEmparejarAbierto(false)}
                title="Emparejar ambientes detectados en el Excel"
                subtitle="Vincule las abreviaturas o nombres no registrados a un ambiente existente (aplicando la corrección a todas sus filas de golpe) o créelos como ambientes nuevos."
                footer={
                    <>
                        <SigiButton variant="secondary" onClick={() => setModalEmparejarAbierto(false)}>
                            Decidir después
                        </SigiButton>
                        <SigiButton type="submit" form="form-emparejar-ambientes" variant="primary" loading={procesandoEmparejamiento}>
                            Aplicar a todas las filas
                        </SigiButton>
                    </>
                }
            >
                <form id="form-emparejar-ambientes" onSubmit={aplicarEmparejamientoAmbientes} className="space-y-4">
                    {decisionesAmbientes.map((dec, idx) => (
                        <div key={dec.clave} className="border-line bg-tint/40 space-y-3 rounded-xl border p-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <SigiCodeBadge>{dec.texto_original}</SigiCodeBadge>
                                    <span className="text-mute text-[12.5px]">
                                        presente en <strong className="text-ink">{dec.cantidad_filas}</strong> bien(es)
                                    </span>
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    {ubicacionesActivas.length > 0 && (
                                        <SigiButton
                                            type="button"
                                            variant={dec.modo === 'vincular' ? 'primary' : 'secondary'}
                                            onClick={() =>
                                                setDecisionesAmbientes((prev) => prev.map((it, i) => (i === idx ? { ...it, modo: 'vincular' } : it)))
                                            }
                                        >
                                            Vincular a existente
                                        </SigiButton>
                                    )}
                                    <SigiButton
                                        type="button"
                                        variant={dec.modo === 'crear' ? 'primary' : 'secondary'}
                                        onClick={() =>
                                            setDecisionesAmbientes((prev) => prev.map((it, i) => (i === idx ? { ...it, modo: 'crear' } : it)))
                                        }
                                    >
                                        Crear ambiente nuevo
                                    </SigiButton>
                                </div>
                            </div>

                            {dec.modo === 'vincular' && ubicacionesActivas.length > 0 ? (
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
                                    <div className="sm:col-span-8">
                                        <SigiSearchableSelect
                                            label="Ambiente oficial existente"
                                            options={opcionesAmbientes}
                                            value={dec.ubicacion_id}
                                            onChange={(val) =>
                                                setDecisionesAmbientes((prev) => prev.map((it, i) => (i === idx ? { ...it, ubicacion_id: val } : it)))
                                            }
                                        />
                                    </div>
                                    <div className="pb-2 sm:col-span-4">
                                        <label className="text-ink inline-flex cursor-pointer items-center gap-2 text-[13px]">
                                            <input
                                                type="checkbox"
                                                checked={dec.guardar_alias}
                                                onChange={(e) =>
                                                    setDecisionesAmbientes((prev) =>
                                                        prev.map((it, i) => (i === idx ? { ...it, guardar_alias: e.target.checked } : it)),
                                                    )
                                                }
                                                className="border-line accent-wine h-4 w-4 rounded"
                                            />
                                            <span>Recordar este alias</span>
                                        </label>
                                    </div>
                                </div>
                            ) : (
                                <SigiInput
                                    label="Nombre completo del nuevo ambiente (sin abreviaturas)"
                                    value={dec.nombre_nuevo}
                                    onChange={(e) =>
                                        setDecisionesAmbientes((prev) =>
                                            prev.map((it, i) => (i === idx ? { ...it, nombre_nuevo: e.target.value } : it)),
                                        )
                                    }
                                    required
                                />
                            )}
                        </div>
                    ))}
                </form>
            </SigiModal>

            {/* Confirmacion modal llamativa antes de sobrescribir bienes existentes */}
            <SigiConfirmModal
                open={confirmarSobrescrituraAbierto}
                onClose={() => setConfirmarSobrescrituraAbierto(false)}
                onConfirm={ejecutarConfirmacionFinal}
                tone="warning"
                loading={formConfirmacion.processing}
                title="¿Confirmar actualización de bienes existentes?"
                description={
                    previsualizacion
                        ? `Se agregarán ${previsualizacion.nuevos} bien(es) nuevo(s) y se actualizarán ${previsualizacion.actualizaciones} bien(es) ya existentes conservando todo el historial de cambios.`
                        : undefined
                }
                confirmLabel="Sí, actualizar catálogo"
                cancelLabel="Revisar previsualización"
            />
        </SigiLayout>
    );
}
