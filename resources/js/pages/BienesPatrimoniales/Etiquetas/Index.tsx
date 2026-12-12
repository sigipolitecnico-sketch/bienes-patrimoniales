import {
    ModuloClave,
    SigiAlert,
    SigiButton,
    SigiCodeBadge,
    SigiEmptyRow,
    SigiInput,
    SigiLayout,
    SigiPageHeader,
    SigiPagination,
    SigiSearchableSelect,
    SigiSelect,
    SigiStatusText,
    SigiTable,
    SigiTd,
    SigiTh,
    SigiThead,
} from '@/components/sigi';
import {
    CATALOGO_CAUSALES_BAJA,
    CriterioExportacionCatalogo,
    formatearEstadoBien,
    PaginacionBienes,
    tonoEstadoBien,
    UbicacionOpcion,
} from '@/modules/BienesPatrimoniales/types/bienes';
import { router, usePage } from '@inertiajs/react';
import { Calendar, CheckSquare, Download, Layers, Printer, RotateCcw, Search, Square, X } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useRef, useState } from 'react';

type CampoFechaFiltro = 'fecha_registro' | 'fecha_baja' | 'created_at';

interface FiltrosEtiquetasMasivas {
    criterio: CriterioExportacionCatalogo;
    estado: string;
    motivo_baja: string;
    ubicacion_id: string;
    buscar: string;
    campo_fecha: CampoFechaFiltro;
    fecha_desde: string;
    fecha_hasta: string;
}

interface EtiquetasIndexProps {
    moduloActual: ModuloClave;
    filtros: FiltrosEtiquetasMasivas;
    bienes: PaginacionBienes;
    ubicacionesActivas: UbicacionOpcion[];
    idsPreseleccionados: number[];
    fechaHoy: string;
    maxEtiquetasPorBloque: number;
}

export default function EtiquetasIndex({
    moduloActual,
    filtros,
    bienes,
    ubicacionesActivas,
    idsPreseleccionados,
    fechaHoy,
    maxEtiquetasPorBloque,
}: EtiquetasIndexProps) {
    const pageProps = usePage().props as { csrf_token?: string };
    const csrfToken = pageProps.csrf_token ?? '';

    const [criterio, setCriterio] = useState<CriterioExportacionCatalogo>(filtros.criterio || 'operativos');
    const [estado, setEstado] = useState<string>(filtros.estado ?? '');
    const [ubicacionId, setUbicacionId] = useState<string>(filtros.ubicacion_id ?? '');
    const [buscar, setBuscar] = useState<string>(filtros.buscar ?? '');
    const [motivoBaja, setMotivoBaja] = useState<string>(filtros.motivo_baja ?? '');
    const [campoFecha, setCampoFecha] = useState<CampoFechaFiltro>(
        filtros.campo_fecha === 'fecha_baja' || filtros.campo_fecha === 'created_at' ? filtros.campo_fecha : 'fecha_registro',
    );
    const [fechaDesde, setFechaDesde] = useState<string>(filtros.fecha_desde ?? '');
    const [fechaHasta, setFechaHasta] = useState<string>(filtros.fecha_hasta ?? '');

    const debounceRef = useRef<number | null>(null);
    const pdfFormRef = useRef<HTMLFormElement | null>(null);

    const [seleccionarTodosFiltrados, setSeleccionarTodosFiltrados] = useState<boolean>(false);
    const [idsManuales, setIdsManuales] = useState<number[]>(idsPreseleccionados ?? []);
    const [idsExcluidos, setIdsExcluidos] = useState<number[]>([]);

    const [copias, setCopias] = useState<number>(1);
    const [bloqueSeleccionado, setBloqueSeleccionado] = useState<number>(1);

    const opcionesAmbientes = useMemo(
        () =>
            ubicacionesActivas.map((u) => ({
                value: String(u.id),
                label: u.nombre,
                keywords: (u.alias ?? []).join(' '),
            })),
        [ubicacionesActivas],
    );

    useEffect(() => {
        return () => {
            if (debounceRef.current !== null) {
                window.clearTimeout(debounceRef.current);
            }
        };
    }, []);

    const cancelarDebounce = () => {
        if (debounceRef.current !== null) {
            window.clearTimeout(debounceRef.current);
            debounceRef.current = null;
        }
    };

    const navegarConFiltros = (sig: FiltrosEtiquetasMasivas) => {
        cancelarDebounce();
        setSeleccionarTodosFiltrados(false);
        setIdsExcluidos([]);
        setBloqueSeleccionado(1);

        router.get(
            route('bienes.etiquetas.index'),
            {
                criterio: sig.criterio,
                estado: sig.estado || undefined,
                motivo_baja: sig.criterio === 'baja' && sig.motivo_baja ? sig.motivo_baja : undefined,
                ubicacion_id: sig.ubicacion_id || undefined,
                buscar: sig.buscar.trim() || undefined,
                campo_fecha: sig.fecha_desde || sig.fecha_hasta ? sig.campo_fecha : undefined,
                fecha_desde: sig.fecha_desde || undefined,
                fecha_hasta: sig.fecha_hasta || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const filtrosActuales = (parcial: Partial<FiltrosEtiquetasMasivas> = {}): FiltrosEtiquetasMasivas => ({
        criterio,
        estado,
        motivo_baja: motivoBaja,
        ubicacion_id: ubicacionId,
        buscar,
        campo_fecha: campoFecha,
        fecha_desde: fechaDesde,
        fecha_hasta: fechaHasta,
        ...parcial,
    });

    const manejarCambioBuscar = (valor: string) => {
        setBuscar(valor);
        cancelarDebounce();
        debounceRef.current = window.setTimeout(() => {
            navegarConFiltros(filtrosActuales({ buscar: valor }));
        }, 300);
    };

    const aplicarFiltros = (e: FormEvent) => {
        e.preventDefault();
        navegarConFiltros(filtrosActuales());
    };

    const aplicarCargadosHoy = () => {
        setCampoFecha('created_at');
        setFechaDesde(fechaHoy);
        setFechaHasta(fechaHoy);
        navegarConFiltros(
            filtrosActuales({
                campo_fecha: 'created_at',
                fecha_desde: fechaHoy,
                fecha_hasta: fechaHoy,
            }),
        );
    };

    const limpiarFechas = () => {
        setFechaDesde('');
        setFechaHasta('');
        navegarConFiltros(
            filtrosActuales({
                fecha_desde: '',
                fecha_hasta: '',
            }),
        );
    };

    const limpiarTodo = () => {
        setCriterio('operativos');
        setEstado('');
        setMotivoBaja('');
        setUbicacionId('');
        setBuscar('');
        setCampoFecha('fecha_registro');
        setFechaDesde('');
        setFechaHasta('');
        setIdsManuales([]);
        navegarConFiltros({
            criterio: 'operativos',
            estado: '',
            motivo_baja: '',
            ubicacion_id: '',
            buscar: '',
            campo_fecha: 'fecha_registro',
            fecha_desde: '',
            fecha_hasta: '',
        });
    };

    const estaMarcado = (bienId: number): boolean => {
        if (seleccionarTodosFiltrados) {
            return !idsExcluidos.includes(bienId);
        }
        return idsManuales.includes(bienId);
    };

    const alternarBien = (bienId: number) => {
        if (seleccionarTodosFiltrados) {
            setIdsExcluidos((prev) => (prev.includes(bienId) ? prev.filter((id) => id !== bienId) : [...prev, bienId]));
        } else {
            setIdsManuales((prev) => (prev.includes(bienId) ? prev.filter((id) => id !== bienId) : [...prev, bienId]));
        }
        setBloqueSeleccionado(1);
    };

    const idsPagina = useMemo(() => bienes.data.map((b) => b.id), [bienes.data]);
    const todosPaginaMarcados = idsPagina.length > 0 && idsPagina.every((id) => estaMarcado(id));

    const alternarPaginaActual = () => {
        if (seleccionarTodosFiltrados) {
            if (todosPaginaMarcados) {
                setIdsExcluidos((prev) => Array.from(new Set([...prev, ...idsPagina])));
            } else {
                setIdsExcluidos((prev) => prev.filter((id) => !idsPagina.includes(id)));
            }
        } else {
            if (todosPaginaMarcados) {
                setIdsManuales((prev) => prev.filter((id) => !idsPagina.includes(id)));
            } else {
                setIdsManuales((prev) => Array.from(new Set([...prev, ...idsPagina])));
            }
        }
        setBloqueSeleccionado(1);
    };

    const activarSeleccionTodosFiltrados = () => {
        setSeleccionarTodosFiltrados(true);
        setIdsExcluidos([]);
        setIdsManuales([]);
        setBloqueSeleccionado(1);
    };

    const desmarcarTodo = () => {
        setSeleccionarTodosFiltrados(false);
        setIdsExcluidos([]);
        setIdsManuales([]);
        setBloqueSeleccionado(1);
    };

    const totalBienesSeleccionados = seleccionarTodosFiltrados ? Math.max(0, bienes.total - idsExcluidos.length) : idsManuales.length;
    const totalEtiquetasSeleccionadas = totalBienesSeleccionados * copias;
    const bienesPorBloque = Math.max(1, Math.floor(maxEtiquetasPorBloque / copias));
    const requiereBloques = totalEtiquetasSeleccionadas > maxEtiquetasPorBloque;
    const totalBloques = requiereBloques ? Math.ceil(totalBienesSeleccionados / bienesPorBloque) : 1;

    useEffect(() => {
        if (bloqueSeleccionado > totalBloques) {
            setBloqueSeleccionado(1);
        }
    }, [bloqueSeleccionado, totalBloques]);

    const opcionesBloques = useMemo(() => {
        if (!requiereBloques) {
            return [];
        }
        const lista: { value: number; label: string }[] = [];
        for (let b = 1; b <= totalBloques; b++) {
            const inicioEtiqueta = (b - 1) * bienesPorBloque * copias + 1;
            const finEtiqueta = Math.min(totalEtiquetasSeleccionadas, b * bienesPorBloque * copias);
            lista.push({
                value: b,
                label: `Bloque ${b} de ${totalBloques} (etiquetas ${inicioEtiqueta}–${finEtiqueta})`,
            });
        }
        return lista;
    }, [requiereBloques, totalBloques, bienesPorBloque, copias, totalEtiquetasSeleccionadas]);

    const construirPayloadImpresion = () => ({
        modo_seleccion: seleccionarTodosFiltrados ? 'filtros' : 'manual',
        ids: seleccionarTodosFiltrados ? '' : idsManuales.join(','),
        ids_excluidos: seleccionarTodosFiltrados ? idsExcluidos.join(',') : '',
        criterio,
        estado,
        motivo_baja: criterio === 'baja' ? motivoBaja : '',
        ubicacion_id: ubicacionId,
        buscar: buscar.trim(),
        campo_fecha: campoFecha,
        fecha_desde: fechaDesde,
        fecha_hasta: fechaHasta,
        copias,
        bloque: requiereBloques ? bloqueSeleccionado : 1,
    });

    const abrirVistaImpresion = () => {
        if (totalBienesSeleccionados === 0) {
            return;
        }
        router.post(route('bienes.etiquetas.imprimir'), construirPayloadImpresion());
    };

    const descargarPdfPost = () => {
        if (totalBienesSeleccionados === 0) {
            return;
        }
        pdfFormRef.current?.submit();
    };

    const payloadActual = construirPayloadImpresion();

    return (
        <SigiLayout title="Etiquetas Code 128" moduloActual={moduloActual} esModuloAnual={false}>
            <SigiPageHeader backHref={route('bienes.index')} backLabel="Bienes Patrimoniales" title="Etiquetas Code 128 (A4 · 5 × 10)" />

            <form onSubmit={aplicarFiltros} className="border-line bg-surface space-y-4 rounded-xl border p-5">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12">
                    <div className="lg:col-span-3">
                        <SigiSelect
                            label="Condición"
                            value={criterio}
                            onChange={(e) => {
                                const valor = e.target.value as CriterioExportacionCatalogo;
                                setCriterio(valor);
                                // Motivo y fecha de baja solo existen para los bienes dados de baja.
                                const cambios: Partial<FiltrosEtiquetasMasivas> = { criterio: valor };
                                if (valor !== 'baja') {
                                    setMotivoBaja('');
                                    cambios.motivo_baja = '';
                                }
                                if (valor === 'operativos' && campoFecha === 'fecha_baja') {
                                    setCampoFecha('fecha_registro');
                                    cambios.campo_fecha = 'fecha_registro';
                                }
                                navegarConFiltros(filtrosActuales(cambios));
                            }}
                            options={[
                                { value: 'operativos', label: 'Solo activos (sin baja)' },
                                { value: 'baja', label: 'Dados de baja' },
                                { value: 'todos', label: 'Todos' },
                            ]}
                        />
                    </div>

                    <div className="lg:col-span-4">
                        <SigiSearchableSelect
                            label="Ubicación (Ambiente)"
                            options={opcionesAmbientes}
                            value={ubicacionId}
                            allowEmpty
                            emptyOptionLabel="Todos los ambientes"
                            onChange={(valor) => {
                                setUbicacionId(valor);
                                navegarConFiltros(filtrosActuales({ ubicacion_id: valor }));
                            }}
                        />
                    </div>

                    <div className="lg:col-span-5">
                        <SigiInput
                            label="Búsqueda rápida"
                            value={buscar}
                            onChange={(e) => manejarCambioBuscar(e.target.value)}
                            placeholder="Patrimonial, correlativo, descripción..."
                        />
                    </div>
                </div>

                {criterio === 'baja' && (
                    <div className="border-line grid grid-cols-1 gap-4 border-t pt-4 sm:grid-cols-2 lg:grid-cols-12">
                        <div className="lg:col-span-8">
                            <SigiSelect
                                label="Motivo de baja (causal SBN)"
                                value={motivoBaja}
                                onChange={(e) => {
                                    const valor = e.target.value;
                                    setMotivoBaja(valor);
                                    navegarConFiltros(filtrosActuales({ motivo_baja: valor }));
                                }}
                                options={[
                                    { value: '', label: 'Todos los motivos' },
                                    ...CATALOGO_CAUSALES_BAJA.map((opt) => ({ value: opt.value, label: opt.label })),
                                ]}
                            />
                        </div>
                    </div>
                )}

                <div className="border-line grid grid-cols-1 gap-4 border-t pt-4 sm:grid-cols-2 lg:grid-cols-12">
                    <div className="lg:col-span-3">
                        <SigiSelect
                            label="Filtrar por fecha de"
                            value={campoFecha}
                            onChange={(e) => {
                                const valor = e.target.value as CampoFechaFiltro;
                                setCampoFecha(valor);
                                if (fechaDesde || fechaHasta) {
                                    navegarConFiltros(filtrosActuales({ campo_fecha: valor }));
                                }
                            }}
                            options={[
                                { value: 'fecha_registro', label: 'Entrada (fecha de registro)' },
                                ...(criterio !== 'operativos' ? [{ value: 'fecha_baja', label: 'Baja (fecha de baja)' }] : []),
                                // Solo aparece cuando se usa el botón «Cargados hoy».
                                ...(campoFecha === 'created_at' ? [{ value: 'created_at', label: 'Cargados en el sistema' }] : []),
                            ]}
                        />
                    </div>

                    <div className="lg:col-span-2">
                        <SigiInput
                            label="Desde"
                            type="date"
                            value={fechaDesde}
                            onChange={(e) => {
                                const valor = e.target.value;
                                setFechaDesde(valor);
                                navegarConFiltros(filtrosActuales({ fecha_desde: valor }));
                            }}
                        />
                    </div>

                    <div className="lg:col-span-2">
                        <SigiInput
                            label="Hasta"
                            type="date"
                            value={fechaHasta}
                            onChange={(e) => {
                                const valor = e.target.value;
                                setFechaHasta(valor);
                                navegarConFiltros(filtrosActuales({ fecha_hasta: valor }));
                            }}
                        />
                    </div>

                    <div className="flex flex-wrap items-end gap-2 lg:col-span-5 lg:justify-end">
                        <SigiButton type="button" variant="secondary" icon={Calendar} onClick={aplicarCargadosHoy}>
                            Cargados hoy
                        </SigiButton>
                        {(fechaDesde || fechaHasta) && (
                            <SigiButton type="button" variant="ghost" icon={X} onClick={limpiarFechas}>
                                Quitar fechas
                            </SigiButton>
                        )}
                        <SigiButton type="button" variant="ghost" icon={RotateCcw} onClick={limpiarTodo}>
                            Limpiar
                        </SigiButton>
                        <SigiButton type="submit" variant="secondary" icon={Search}>
                            Filtrar
                        </SigiButton>
                    </div>
                </div>
            </form>

            <section className="border-line bg-surface space-y-4 rounded-xl border p-5">
                <div className="border-line flex flex-col gap-3 border-b pb-4 lg:flex-row lg:items-center lg:justify-between">
                    <div className="space-y-1">
                        <p className="text-ink text-[13.5px]">
                            Resultados filtrados: <span className="font-mono font-semibold">{bienes.total}</span> · Marcados para imprimir:{' '}
                            <span className="text-wine font-mono font-semibold">{totalBienesSeleccionados}</span> bien(es) (
                            <span className="text-wine font-mono font-semibold">{totalEtiquetasSeleccionadas}</span> etiqueta(s) · formato fijo A4 de
                            50 etiquetas por hoja)
                        </p>
                        {seleccionarTodosFiltrados && (
                            <p className="text-mute text-[12px]">
                                Selección total sobre los {bienes.total} bienes filtrados
                                {idsExcluidos.length > 0 ? ` (${idsExcluidos.length} desmarcado(s))` : ''}.
                            </p>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {bienes.total > 0 && !seleccionarTodosFiltrados && (
                            <SigiButton type="button" variant="secondary" icon={CheckSquare} onClick={activarSeleccionTodosFiltrados}>
                                Seleccionar todos ({bienes.total})
                            </SigiButton>
                        )}
                        {totalBienesSeleccionados > 0 && (
                            <SigiButton type="button" variant="ghost" icon={Square} onClick={desmarcarTodo}>
                                Deseleccionar todos
                            </SigiButton>
                        )}
                    </div>
                </div>

                <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="w-full sm:max-w-xs">
                        <SigiSelect
                            label="Copias por bien"
                            value={copias}
                            onChange={(e) => {
                                setCopias(Number(e.target.value));
                                setBloqueSeleccionado(1);
                            }}
                            options={[1, 2, 3, 4, 6].map((n) => ({
                                value: n,
                                label: `${n} copia${n > 1 ? 's' : ''} por bien`,
                            }))}
                        />
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <SigiButton
                            type="button"
                            variant="secondary"
                            icon={Printer}
                            disabled={totalBienesSeleccionados === 0}
                            onClick={abrirVistaImpresion}
                        >
                            Vista previa ({totalEtiquetasSeleccionadas})
                        </SigiButton>
                        <SigiButton
                            type="button"
                            variant="primary"
                            icon={Download}
                            disabled={totalBienesSeleccionados === 0}
                            onClick={descargarPdfPost}
                        >
                            {requiereBloques
                                ? `Generar PDF A4 (Bloque ${bloqueSeleccionado}/${totalBloques})`
                                : `Generar PDF A4 (${totalEtiquetasSeleccionadas})`}
                        </SigiButton>
                    </div>
                </div>

                {requiereBloques && (
                    <SigiAlert
                        tone="pendiente"
                        icon={Layers}
                        title={`Impresión dividida en ${totalBloques} bloques de hasta ${maxEtiquetasPorBloque} etiquetas (4 hojas A4 por bloque)`}
                    >
                        <div className="mt-2 max-w-md">
                            <SigiSelect
                                label="Bloque a descargar"
                                value={bloqueSeleccionado}
                                onChange={(e) => setBloqueSeleccionado(Number(e.target.value))}
                                options={opcionesBloques}
                            />
                        </div>
                    </SigiAlert>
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
                    <input type="hidden" name="buscar" value={payloadActual.buscar} />
                    <input type="hidden" name="campo_fecha" value={payloadActual.campo_fecha} />
                    <input type="hidden" name="fecha_desde" value={payloadActual.fecha_desde} />
                    <input type="hidden" name="fecha_hasta" value={payloadActual.fecha_hasta} />
                    <input type="hidden" name="copias" value={String(payloadActual.copias)} />
                    <input type="hidden" name="bloque" value={String(payloadActual.bloque)} />
                </form>
            </section>

            <SigiTable>
                <SigiThead>
                    <tr>
                        <SigiTh className="w-10">
                            <input
                                type="checkbox"
                                aria-label="Seleccionar esta página"
                                checked={todosPaginaMarcados}
                                onChange={alternarPaginaActual}
                                className="border-line accent-wine h-4 w-4 rounded"
                            />
                        </SigiTh>
                        <SigiTh>Code 128 (12 díg.)</SigiTh>
                        <SigiTh>Descripción</SigiTh>
                        <SigiTh>Ubicación</SigiTh>
                        <SigiTh>Estado</SigiTh>
                        <SigiTh>Fecha Registro</SigiTh>
                    </tr>
                </SigiThead>
                <tbody>
                    {bienes.data.length === 0 ? (
                        <SigiEmptyRow colSpan={6}>No hay bienes que coincidan con los filtros seleccionados.</SigiEmptyRow>
                    ) : (
                        bienes.data.map((bien) => {
                            const marcado = estaMarcado(bien.id);
                            return (
                                <tr key={bien.id} className={marcado ? 'bg-wine-soft/40' : 'hover:bg-tint/50'}>
                                    <SigiTd>
                                        <input
                                            type="checkbox"
                                            aria-label={`Seleccionar ${bien.codigo_unico}`}
                                            checked={marcado}
                                            onChange={() => alternarBien(bien.id)}
                                            className="border-line accent-wine h-4 w-4 rounded"
                                        />
                                    </SigiTd>
                                    <SigiTd>
                                        <div className="flex flex-col items-start gap-0.5">
                                            <SigiCodeBadge>{bien.codigo_unico}</SigiCodeBadge>
                                            <span className="text-mute font-mono text-[11px]">
                                                {bien.codigo_patrimonial} · {bien.correlativo}
                                            </span>
                                        </div>
                                    </SigiTd>
                                    <SigiTd>
                                        <p className="text-ink font-medium">{bien.descripcion}</p>
                                        {(bien.marca || bien.modelo || bien.serie) && (
                                            <p className="text-mute text-[12px]">
                                                {[bien.marca, bien.modelo, bien.serie ? `Serie: ${bien.serie}` : null].filter(Boolean).join(' · ')}
                                            </p>
                                        )}
                                    </SigiTd>
                                    <SigiTd>{bien.ubicacion_nombre ?? '—'}</SigiTd>
                                    <SigiTd>
                                        <SigiStatusText tone={tonoEstadoBien(bien.estado, bien.en_baja)}>
                                            {bien.en_baja ? 'Baja' : formatearEstadoBien(bien.estado)}
                                        </SigiStatusText>
                                    </SigiTd>
                                    <SigiTd className="text-mute font-mono text-[12px]">{bien.fecha_registro_legible ?? '—'}</SigiTd>
                                </tr>
                            );
                        })
                    )}
                </tbody>
            </SigiTable>

            <SigiPagination
                currentPage={bienes.current_page}
                lastPage={bienes.last_page}
                from={bienes.from}
                to={bienes.to}
                total={bienes.total}
                links={bienes.links}
            />
        </SigiLayout>
    );
}
