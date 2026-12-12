import {
    ModuloClave,
    SigiAlert,
    SigiButton,
    SigiCodeBadge,
    SigiEmptyRow,
    SigiInput,
    SigiLayout,
    SigiLiveSearch,
    SigiMetricRow,
    SigiModal,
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
import { useSigiPermisos } from '@/hooks/use-sigi-permisos';
import { sigiFetch } from '@/lib/sigi-fetch';
import { EstadoConexionEscaner } from '@/modules/BienesPatrimoniales/components/EstadoConexionEscaner';
import { ModalBajaReactivacionBien, ModoEstadoBienModal } from '@/modules/BienesPatrimoniales/components/ModalBajaReactivacionBien';
import { ModalGuardarBien } from '@/modules/BienesPatrimoniales/components/ModalGuardarBien';
import { ModalHistorialBien } from '@/modules/BienesPatrimoniales/components/ModalHistorialBien';
import { useEscanerHid } from '@/modules/BienesPatrimoniales/hooks/use-escaner-hid';
import {
    BienFichaCompleta,
    BienItem,
    CATALOGO_CAUSALES_BAJA,
    CATALOGO_ESTADOS_BIEN,
    formatearCausalBaja,
    MetricasBienes,
    PaginacionBienes,
    tonoEstadoBien,
    UbicacionOpcion,
} from '@/modules/BienesPatrimoniales/types/bienes';
import { Link, router } from '@inertiajs/react';
import { AlertCircle, Archive, Edit3, FileSpreadsheet, FileText, History, Plus, Printer, RotateCcw, ScanBarcode, Search, X } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useRef, useState } from 'react';

interface ImportacionEtiquetasFlash {
    total_operativos: number;
    ubicacion_defecto_id: number | null;
    fecha_hoy: string;
    ids_preview: number[];
}

interface CatalogoBienesProps {
    moduloActual: ModuloClave;
    filtros: {
        buscar: string;
        ubicacion_id: string;
        estado: string;
        condicion: string;
        motivo_baja?: string;
    };
    metricas: MetricasBienes;
    bienes: PaginacionBienes;
    ubicacionesActivas: UbicacionOpcion[];
    fechaSugeridaHoy: string;
    importacionEtiquetas?: ImportacionEtiquetasFlash | null;
}

type CampoFechaExportacion = 'fecha_registro' | 'fecha_baja' | 'created_at';

interface FiltrosExportacion {
    condicion: string;
    estado: string;
    motivo_baja: string;
    ubicacion_id: string;
    campo_fecha: CampoFechaExportacion;
    fecha_desde: string;
    fecha_hasta: string;
    buscar: string;
}

export default function CatalogoIndex({
    moduloActual,
    filtros,
    metricas,
    bienes,
    ubicacionesActivas,
    fechaSugeridaHoy,
    importacionEtiquetas = null,
}: CatalogoBienesProps) {
    const { can } = useSigiPermisos();

    const [buscar, setBuscar] = useState(filtros.buscar ?? '');
    const [ubicacionId, setUbicacionId] = useState(filtros.ubicacion_id ?? '');
    const [estado, setEstado] = useState(filtros.estado ?? '');
    const [condicion, setCondicion] = useState(filtros.condicion || 'todos');
    const [motivoBaja, setMotivoBaja] = useState(filtros.motivo_baja ?? '');
    const debounceBuscarRef = useRef<number | null>(null);

    const [seleccionadosMap, setSeleccionadosMap] = useState<Record<number, BienItem>>({});
    const [modalGuardarAbierto, setModalGuardarAbierto] = useState(false);
    const [bienEditar, setBienEditar] = useState<BienItem | null>(null);
    const [codigoSugeridoCrear, setCodigoSugeridoCrear] = useState<string | null>(null);
    const [codigoNoRegistradoEscaneado, setCodigoNoRegistradoEscaneado] = useState<string | null>(null);
    const [modoEstado, setModoEstado] = useState<ModoEstadoBienModal | null>(null);

    const [modalHistorialAbierto, setModalHistorialAbierto] = useState(false);
    const [fichaHistorial, setFichaHistorial] = useState<BienFichaCompleta | null>(null);
    const [cargandoHistorial, setCargandoHistorial] = useState(false);

    const [modalExportarFormato, setModalExportarFormato] = useState<'excel' | 'pdf' | null>(null);
    const [exp, setExp] = useState<FiltrosExportacion>({
        condicion: 'todos',
        estado: '',
        motivo_baja: '',
        ubicacion_id: '',
        campo_fecha: 'fecha_registro',
        fecha_desde: '',
        fecha_hasta: '',
        buscar: '',
    });
    const cambiarExp = (parcial: Partial<FiltrosExportacion>) => setExp((prev) => ({ ...prev, ...parcial }));

    useEffect(() => {
        return () => {
            if (debounceBuscarRef.current !== null) {
                window.clearTimeout(debounceBuscarRef.current);
            }
        };
    }, []);

    const { estadoSesion } = useEscanerHid({
        habilitado: !modalGuardarAbierto && !modoEstado && !modalExportarFormato,
        onLectura: async (lectura) => {
            setCodigoNoRegistradoEscaneado(null);
            if (lectura.codigoNormalizado.toUpperCase() === 'SIGI-TEST-OK') {
                return;
            }
            setCargandoHistorial(true);
            try {
                const resp = await sigiFetch(route('bienes.escaner.consultar', { codigo: lectura.codigoNormalizado }));
                if (!resp.ok) {
                    return;
                }
                const data = (await resp.json()) as { bien: BienFichaCompleta | null };
                if (data.bien) {
                    setFichaHistorial(data.bien);
                    setModalHistorialAbierto(true);
                } else {
                    setCodigoNoRegistradoEscaneado(lectura.codigoNormalizado);
                }
            } finally {
                setCargandoHistorial(false);
            }
        },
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

    const seleccionadosLista = useMemo(() => Object.values(seleccionadosMap), [seleccionadosMap]);
    const idsPagina = useMemo(() => bienes.data.map((b) => b.id), [bienes.data]);
    const todosPaginaMarcados = idsPagina.length > 0 && idsPagina.every((id) => Boolean(seleccionadosMap[id]));

    const cancelarDebounce = () => {
        if (debounceBuscarRef.current !== null) {
            window.clearTimeout(debounceBuscarRef.current);
            debounceBuscarRef.current = null;
        }
    };

    const navegarConFiltros = (
        nuevoBuscar: string,
        nuevaUbicacion: string,
        nuevoEstado: string,
        nuevaCondicion: string,
        nuevoMotivo: string = motivoBaja,
    ) => {
        cancelarDebounce();
        const texto = nuevoBuscar.trim();
        router.get(
            route('bienes.catalogo'),
            {
                buscar: texto !== '' ? texto : undefined,
                ubicacion_id: nuevaUbicacion !== '' ? nuevaUbicacion : undefined,
                estado: nuevoEstado !== '' ? nuevoEstado : undefined,
                condicion: nuevaCondicion !== 'todos' ? nuevaCondicion : undefined,
                motivo_baja: nuevaCondicion === 'baja' && nuevoMotivo !== '' ? nuevoMotivo : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const manejarCambioBuscar = (valor: string) => {
        setBuscar(valor);
        cancelarDebounce();
        debounceBuscarRef.current = window.setTimeout(() => {
            navegarConFiltros(valor, ubicacionId, estado, condicion);
        }, 300);
    };

    const aplicarFiltros = (e?: FormEvent) => {
        e?.preventDefault();
        navegarConFiltros(buscar, ubicacionId, estado, condicion);
    };

    const limpiarFiltros = () => {
        cancelarDebounce();
        setBuscar('');
        setUbicacionId('');
        setEstado('');
        setCondicion('todos');
        setMotivoBaja('');
        router.get(route('bienes.catalogo'), {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    // El modal parte de los filtros que ya están aplicados en la lista.
    const abrirModalExportacion = (formato: 'excel' | 'pdf') => {
        setExp((prev) => ({
            ...prev,
            condicion,
            motivo_baja: condicion === 'baja' ? motivoBaja : '',
            ubicacion_id: ubicacionId,
            campo_fecha: prev.campo_fecha === 'fecha_baja' && condicion === 'activos' ? 'fecha_registro' : prev.campo_fecha,
        }));
        setModalExportarFormato(formato);
    };

    const alternarSeleccion = (bien: BienItem) => {
        setSeleccionadosMap((prev) => {
            const copia = { ...prev };
            if (copia[bien.id]) {
                delete copia[bien.id];
            } else {
                copia[bien.id] = bien;
            }
            return copia;
        });
    };

    const alternarPaginaCompleta = () => {
        setSeleccionadosMap((prev) => {
            const copia = { ...prev };
            if (todosPaginaMarcados) {
                bienes.data.forEach((b) => {
                    delete copia[b.id];
                });
            } else {
                bienes.data.forEach((b) => {
                    copia[b.id] = b;
                });
            }
            return copia;
        });
    };

    const abrirHistorial = async (bien: BienItem) => {
        setModalHistorialAbierto(true);
        setFichaHistorial(null);
        setCargandoHistorial(true);
        try {
            const resp = await sigiFetch(route('bienes.show', bien.id));
            if (resp.ok) {
                const data = (await resp.json()) as { bien: BienFichaCompleta };
                setFichaHistorial(data.bien);
            }
        } finally {
            setCargandoHistorial(false);
        }
    };

    const paramsModalExportacion = {
        condicion: exp.condicion,
        motivo_baja: exp.condicion === 'baja' && exp.motivo_baja ? exp.motivo_baja : undefined,
        ubicacion_id: exp.ubicacion_id || undefined,
        campo_fecha: exp.fecha_desde || exp.fecha_hasta ? exp.campo_fecha : undefined,
        fecha_desde: exp.fecha_desde || undefined,
        fecha_hasta: exp.fecha_hasta || undefined,
    };

    return (
        <SigiLayout title="Catálogo de Bienes" moduloActual={moduloActual} esModuloAnual={false}>
            <SigiPageHeader
                backHref={route('bienes.index')}
                backLabel="Bienes Patrimoniales"
                title="Catálogo de Bienes"
                actions={
                    <>
                        <Link href={route('bienes.escaner.index')}>
                            <SigiButton variant="secondary" icon={ScanBarcode}>
                                Escáner
                            </SigiButton>
                        </Link>
                        {can('bienes.exportar') && (
                            <>
                                <SigiButton variant="secondary" icon={FileSpreadsheet} onClick={() => abrirModalExportacion('excel')}>
                                    Excel
                                </SigiButton>
                                <SigiButton variant="secondary" icon={FileText} onClick={() => abrirModalExportacion('pdf')}>
                                    PDF
                                </SigiButton>
                            </>
                        )}
                        {can('bienes.crear') && (
                            <SigiButton
                                variant="primary"
                                icon={Plus}
                                onClick={() => {
                                    setBienEditar(null);
                                    setCodigoSugeridoCrear(null);
                                    setModalGuardarAbierto(true);
                                }}
                            >
                                Nuevo bien
                            </SigiButton>
                        )}
                    </>
                }
            />

            <EstadoConexionEscaner estado={estadoSesion} />

            {importacionEtiquetas && importacionEtiquetas.total_operativos > 0 && can('bienes.etiquetas') && (
                <SigiAlert tone="ok" icon={Printer} title={`${importacionEtiquetas.total_operativos} bien(es) activo(s) listos para etiquetas`}>
                    <div className="mt-1 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <span>Imprima las etiquetas Code 128 (formato A4 5×10) de los bienes recién cargados.</span>
                        <Link
                            href={route('bienes.etiquetas.index', {
                                criterio: 'operativos',
                                ubicacion_id: importacionEtiquetas.ubicacion_defecto_id || undefined,
                                campo_fecha: 'created_at',
                                fecha_desde: importacionEtiquetas.fecha_hoy,
                                fecha_hasta: importacionEtiquetas.fecha_hoy,
                                ids: importacionEtiquetas.ids_preview.length > 0 ? importacionEtiquetas.ids_preview.join(',') : undefined,
                            })}
                        >
                            <SigiButton variant="primary" icon={Printer}>
                                Imprimir etiquetas ({importacionEtiquetas.total_operativos})
                            </SigiButton>
                        </Link>
                    </div>
                </SigiAlert>
            )}

            {codigoNoRegistradoEscaneado && (
                <SigiAlert tone="pendiente" icon={AlertCircle} title={`Código '${codigoNoRegistradoEscaneado}' no registrado`}>
                    <div className="mt-1 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <span>El código escaneado no figura en el catálogo institucional.</span>
                        {can('bienes.crear') && (
                            <SigiButton
                                variant="primary"
                                icon={Plus}
                                onClick={() => {
                                    setBienEditar(null);
                                    setCodigoSugeridoCrear(codigoNoRegistradoEscaneado);
                                    setCodigoNoRegistradoEscaneado(null);
                                    setModalGuardarAbierto(true);
                                }}
                            >
                                Registrar con este código
                            </SigiButton>
                        )}
                    </div>
                </SigiAlert>
            )}

            <SigiMetricRow
                items={[
                    {
                        label: 'Total',
                        value: metricas.total,
                        detail: ubicacionId ? 'Ambiente filtrado' : 'Todos los ambientes',
                        tone: 'info',
                    },
                    {
                        label: 'Activos',
                        value: metricas.activos,
                        detail: 'Sin resolución de baja',
                        tone: 'ok',
                    },
                    {
                        label: 'Bajas',
                        value: metricas.en_baja,
                        detail: 'Con resolución de baja',
                        tone: 'deuda',
                    },
                ]}
            />

            <form
                onSubmit={aplicarFiltros}
                className="border-line bg-surface grid grid-cols-1 gap-4 rounded-xl border p-4 sm:grid-cols-2 lg:grid-cols-12"
            >
                <div className="lg:col-span-4">
                    <SigiLiveSearch<BienItem>
                        label="Buscar bien"
                        value={buscar}
                        onChange={manejarCambioBuscar}
                        onClear={() => navegarConFiltros('', ubicacionId, estado, condicion)}
                        placeholder="Patrimonial, correlativo, Margesí, descripción..."
                        fetchSuggestions={async (q, signal) => {
                            const params = new URLSearchParams({
                                q,
                                ubicacion_id: ubicacionId,
                                estado,
                                condicion,
                                motivo_baja: condicion === 'baja' ? motivoBaja : '',
                            });
                            const resp = await sigiFetch(`${route('bienes.sugerencias')}?${params.toString()}`, {
                                signal,
                            });
                            if (!resp.ok) return [];
                            const json = (await resp.json()) as { sugerencias?: BienItem[] };
                            return json.sugerencias ?? [];
                        }}
                        getItemKey={(b) => b.id}
                        onSelect={(b) => {
                            setBuscar(b.codigo_unico);
                            navegarConFiltros(b.codigo_unico, ubicacionId, estado, condicion);
                        }}
                        renderItem={(b) => (
                            <>
                                <div className="min-w-0">
                                    <p className="text-ink truncate font-medium">{b.descripcion}</p>
                                    <p className="text-mute text-[12px]">
                                        {b.ubicacion_nombre ?? '—'}
                                        {b.codigo_margesi ? ` · Margesí: ${b.codigo_margesi}` : ''}
                                    </p>
                                </div>
                                <SigiCodeBadge>
                                    {b.codigo_patrimonial}-{b.correlativo}
                                </SigiCodeBadge>
                            </>
                        )}
                    />
                </div>

                <div className="lg:col-span-3">
                    <SigiSearchableSelect
                        label="Ubicación (Ambiente)"
                        options={opcionesAmbientes}
                        value={ubicacionId}
                        allowEmpty
                        emptyOptionLabel="Todos los ambientes"
                        onChange={(valor) => {
                            setUbicacionId(valor);
                            navegarConFiltros(buscar, valor, estado, condicion);
                        }}
                    />
                </div>

                <div className="lg:col-span-3">
                    <SigiSelect
                        label="Estado"
                        value={estado}
                        onChange={(e) => {
                            const valor = e.target.value;
                            setEstado(valor);
                            navegarConFiltros(buscar, ubicacionId, valor, condicion);
                        }}
                        options={[
                            { value: '', label: 'Todos los estados' },
                            ...CATALOGO_ESTADOS_BIEN.map((opt) => ({
                                value: opt.value,
                                label: opt.label,
                            })),
                        ]}
                    />
                </div>

                <div className="lg:col-span-2">
                    <SigiSelect
                        label="Condición"
                        value={condicion}
                        onChange={(e) => {
                            const valor = e.target.value;
                            setCondicion(valor);
                            const motivo = valor === 'baja' ? motivoBaja : '';
                            if (valor !== 'baja') {
                                setMotivoBaja('');
                            }
                            navegarConFiltros(buscar, ubicacionId, estado, valor, motivo);
                        }}
                        options={[
                            { value: 'todos', label: 'Todos' },
                            { value: 'activos', label: 'Solo activos' },
                            { value: 'baja', label: 'Dados de baja' },
                        ]}
                    />
                </div>

                {condicion === 'baja' && (
                    <div className="sm:col-span-2 lg:col-span-12">
                        <SigiSelect
                            label="Motivo de baja (causal SBN)"
                            value={motivoBaja}
                            onChange={(e) => {
                                const valor = e.target.value;
                                setMotivoBaja(valor);
                                navegarConFiltros(buscar, ubicacionId, estado, condicion, valor);
                            }}
                            options={[
                                { value: '', label: 'Todos los motivos de baja' },
                                ...CATALOGO_CAUSALES_BAJA.map((opt) => ({ value: opt.value, label: opt.label })),
                            ]}
                        />
                    </div>
                )}

                {(buscar || ubicacionId || estado || condicion !== 'todos') && (
                    <div className="flex flex-wrap items-center justify-end gap-2 sm:col-span-2 lg:col-span-12">
                        <SigiButton type="button" variant="ghost" icon={X} onClick={limpiarFiltros}>
                            Limpiar filtros
                        </SigiButton>
                        <SigiButton type="submit" variant="secondary" icon={Search}>
                            Aplicar
                        </SigiButton>
                    </div>
                )}
            </form>

            {seleccionadosLista.length > 0 && (
                <div className="border-wine-line bg-wine-soft flex flex-col gap-3 rounded-xl border px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-ink text-[13.5px] font-medium">
                        <span className="text-wine font-semibold">{seleccionadosLista.length}</span> bien(es) seleccionado(s)
                    </p>
                    <div className="flex flex-wrap items-center gap-2">
                        {can('bienes.etiquetas') && (
                            <>
                                <Link
                                    href={route('bienes.etiquetas.imprimir', {
                                        ids: seleccionadosLista.map((b) => b.id).join(','),
                                    })}
                                >
                                    <SigiButton variant="secondary" icon={Printer}>
                                        Etiquetas ({seleccionadosLista.length})
                                    </SigiButton>
                                </Link>
                            </>
                        )}
                        {can('bienes.baja') && (
                            <SigiButton
                                variant="danger"
                                icon={Archive}
                                onClick={() => setModoEstado({ tipo: 'baja_lote', bienes: seleccionadosLista })}
                            >
                                Baja en lote
                            </SigiButton>
                        )}
                        <SigiButton variant="ghost" onClick={() => setSeleccionadosMap({})}>
                            Desmarcar
                        </SigiButton>
                    </div>
                </div>
            )}

            <SigiTable>
                <SigiThead>
                    <tr>
                        <SigiTh className="w-10">
                            <input
                                type="checkbox"
                                aria-label="Seleccionar página actual"
                                checked={todosPaginaMarcados}
                                onChange={alternarPaginaCompleta}
                                className="border-line accent-wine h-4 w-4 rounded"
                            />
                        </SigiTh>
                        <SigiTh>Patrimonial · Corr.</SigiTh>
                        <SigiTh>Margesí</SigiTh>
                        <SigiTh>Descripción / Detalle</SigiTh>
                        <SigiTh>Estado</SigiTh>
                        <SigiTh>F. Registro</SigiTh>
                        <SigiTh>Ubicación</SigiTh>
                        <SigiTh>Baja</SigiTh>
                        <SigiTh className="text-right">Acciones</SigiTh>
                    </tr>
                </SigiThead>
                <tbody>
                    {bienes.data.length === 0 ? (
                        <SigiEmptyRow colSpan={9}>No se encontraron bienes con los filtros seleccionados.</SigiEmptyRow>
                    ) : (
                        bienes.data.map((bien) => {
                            const marcado = Boolean(seleccionadosMap[bien.id]);
                            return (
                                <tr key={bien.id} className={marcado ? 'bg-wine-soft/50' : 'hover:bg-tint/50'}>
                                    <SigiTd>
                                        <input
                                            type="checkbox"
                                            aria-label={`Seleccionar ${bien.codigo_patrimonial}-${bien.correlativo}`}
                                            checked={marcado}
                                            onChange={() => alternarSeleccion(bien)}
                                            className="border-line accent-wine h-4 w-4 rounded"
                                        />
                                    </SigiTd>
                                    <SigiTd>
                                        <div className="flex flex-col items-start gap-0.5">
                                            <SigiCodeBadge>
                                                {bien.codigo_patrimonial}-{bien.correlativo}
                                            </SigiCodeBadge>
                                            <span className="text-mute font-mono text-[10.5px]">{bien.codigo_unico}</span>
                                        </div>
                                    </SigiTd>
                                    <SigiTd>
                                        {bien.codigo_margesi ? (
                                            <SigiCodeBadge className="text-mute">{bien.codigo_margesi}</SigiCodeBadge>
                                        ) : (
                                            <span className="text-mute">—</span>
                                        )}
                                    </SigiTd>
                                    <SigiTd>
                                        <p className="text-ink font-medium">{bien.descripcion}</p>
                                        <p className="text-mute mt-0.5 text-[12px]">
                                            {[bien.marca, bien.modelo, bien.color, bien.serie ? `Serie: ${bien.serie}` : null]
                                                .filter(Boolean)
                                                .join(' · ') || '—'}
                                        </p>
                                    </SigiTd>
                                    <SigiTd>
                                        <SigiStatusText tone={tonoEstadoBien(bien.estado, false)}>
                                            {(bien.estado ?? '—').toUpperCase()}
                                        </SigiStatusText>
                                    </SigiTd>
                                    <SigiTd className="text-mute font-mono text-[12px] whitespace-nowrap">
                                        {bien.fecha_registro_legible ?? '—'}
                                    </SigiTd>
                                    <SigiTd>
                                        <span className="text-ink font-medium">{bien.ubicacion_nombre ?? '—'}</span>
                                    </SigiTd>
                                    <SigiTd>
                                        {bien.en_baja ? (
                                            <div className="space-y-0.5">
                                                <SigiStatusText tone="deuda">{bien.doc_baja ?? 'Baja'}</SigiStatusText>
                                                <p className="text-mute text-[11px]">
                                                    {bien.fecha_baja_legible ?? '—'} · {formatearCausalBaja(bien.motivo_baja)}
                                                </p>
                                            </div>
                                        ) : (
                                            <SigiStatusText tone="normal">Activo</SigiStatusText>
                                        )}
                                    </SigiTd>
                                    <SigiTd>
                                        <div className="flex flex-wrap items-center justify-end gap-1">
                                            <SigiButton
                                                variant="ghost"
                                                icon={History}
                                                onClick={() => void abrirHistorial(bien)}
                                                title="Ver ficha e historial"
                                            >
                                                Historial
                                            </SigiButton>
                                            {can('bienes.etiquetas') && (
                                                <Link href={route('bienes.etiquetas.imprimir', { ids: bien.id })} title="Etiqueta Code 128">
                                                    <SigiButton variant="ghost" icon={Printer}>
                                                        Etiqueta
                                                    </SigiButton>
                                                </Link>
                                            )}
                                            {can('bienes.editar') && (
                                                <SigiButton
                                                    variant="ghost"
                                                    icon={Edit3}
                                                    onClick={() => {
                                                        setBienEditar(bien);
                                                        setModalGuardarAbierto(true);
                                                    }}
                                                >
                                                    Editar
                                                </SigiButton>
                                            )}
                                            {bien.en_baja
                                                ? can('bienes.reactivar') && (
                                                      <SigiButton
                                                          variant="secondary"
                                                          icon={RotateCcw}
                                                          onClick={() => setModoEstado({ tipo: 'reactivar', bien })}
                                                      >
                                                          Reactivar
                                                      </SigiButton>
                                                  )
                                                : can('bienes.baja') && (
                                                      <SigiButton
                                                          variant="ghost"
                                                          icon={Archive}
                                                          onClick={() => setModoEstado({ tipo: 'baja_individual', bien })}
                                                      >
                                                          Baja
                                                      </SigiButton>
                                                  )}
                                        </div>
                                    </SigiTd>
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

            <ModalGuardarBien
                open={modalGuardarAbierto}
                onClose={() => setModalGuardarAbierto(false)}
                bienEditar={bienEditar}
                codigoSugerido={codigoSugeridoCrear}
                ubicaciones={ubicacionesActivas}
                fechaSugeridaHoy={fechaSugeridaHoy}
            />

            <ModalBajaReactivacionBien
                modo={modoEstado}
                onClose={() => setModoEstado(null)}
                fechaSugeridaHoy={fechaSugeridaHoy}
                ubicaciones={ubicacionesActivas}
                onCompletado={() => setSeleccionadosMap({})}
            />

            <ModalHistorialBien
                open={modalHistorialAbierto}
                onClose={() => setModalHistorialAbierto(false)}
                ficha={fichaHistorial}
                cargando={cargandoHistorial}
            />

            <SigiModal
                open={modalExportarFormato !== null}
                onClose={() => setModalExportarFormato(null)}
                title="Exportar catálogo (14 columnas oficiales)"
                maxWidthClass="max-w-2xl"
                footer={
                    <>
                        <SigiButton variant="secondary" onClick={() => setModalExportarFormato(null)}>
                            Cancelar
                        </SigiButton>
                        <a href={route('bienes.exportar.excel', paramsModalExportacion)} onClick={() => setModalExportarFormato(null)}>
                            <SigiButton variant={modalExportarFormato === 'excel' ? 'primary' : 'secondary'} icon={FileSpreadsheet}>
                                Descargar Excel
                            </SigiButton>
                        </a>
                        <a href={route('bienes.exportar.pdf', paramsModalExportacion)} onClick={() => setModalExportarFormato(null)}>
                            <SigiButton variant={modalExportarFormato === 'pdf' ? 'primary' : 'secondary'} icon={FileText}>
                                Descargar PDF
                            </SigiButton>
                        </a>
                    </>
                }
            >
                <div className="space-y-5">
                    <p className="text-mute text-[12.5px]">Se exportan las 14 columnas oficiales. Elija qué bienes incluir.</p>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <SigiSelect
                            label="Bienes"
                            value={exp.condicion}
                            onChange={(e) => {
                                const valor = e.target.value;
                                cambiarExp({
                                    condicion: valor,
                                    motivo_baja: valor === 'baja' ? exp.motivo_baja : '',
                                    campo_fecha: valor === 'activos' ? 'fecha_registro' : exp.campo_fecha,
                                });
                            }}
                            options={[
                                { value: 'todos', label: 'Activos y de baja' },
                                { value: 'activos', label: 'Solo activos' },
                                { value: 'baja', label: 'Solo de baja' },
                            ]}
                        />
                        <SigiSearchableSelect
                            label="Ambiente"
                            options={opcionesAmbientes}
                            value={exp.ubicacion_id}
                            allowEmpty
                            emptyOptionLabel="Todos los ambientes"
                            onChange={(valor) => cambiarExp({ ubicacion_id: valor })}
                        />
                    </div>

                    {exp.condicion === 'baja' && (
                        <SigiSelect
                            label="Motivo de baja"
                            value={exp.motivo_baja}
                            onChange={(e) => cambiarExp({ motivo_baja: e.target.value })}
                            options={[
                                { value: '', label: 'Todos los motivos' },
                                ...CATALOGO_CAUSALES_BAJA.map((o) => ({ value: o.value, label: o.label })),
                            ]}
                        />
                    )}

                    <div className="border-line grid grid-cols-1 gap-4 border-t pt-4 sm:grid-cols-3">
                        <SigiSelect
                            label="Fecha (opcional)"
                            value={exp.campo_fecha}
                            onChange={(e) => cambiarExp({ campo_fecha: e.target.value as CampoFechaExportacion })}
                            options={[
                                { value: 'fecha_registro', label: 'De entrada' },
                                ...(exp.condicion !== 'activos' ? [{ value: 'fecha_baja', label: 'De baja' }] : []),
                            ]}
                        />
                        <SigiInput label="Desde" type="date" value={exp.fecha_desde} onChange={(e) => cambiarExp({ fecha_desde: e.target.value })} />
                        <SigiInput label="Hasta" type="date" value={exp.fecha_hasta} onChange={(e) => cambiarExp({ fecha_hasta: e.target.value })} />
                    </div>
                </div>
            </SigiModal>
        </SigiLayout>
    );
}
