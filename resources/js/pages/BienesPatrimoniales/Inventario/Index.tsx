import {
    ModuloClave,
    SigiButton,
    SigiCodeBadge,
    SigiEmptyRow,
    SigiInput,
    SigiLayout,
    SigiLiveSearch,
    SigiModal,
    SigiPageHeader,
    SigiSelect,
    SigiTable,
    SigiTd,
    SigiTextarea,
    SigiTh,
    SigiThead,
} from '@/components/sigi';
import { useSigiPermisos } from '@/hooks/use-sigi-permisos';
import {
    FiltroConservacionSesion,
    FiltroResultadoSesion,
    SesionInventarioResumen,
    UbicacionOpcion,
} from '@/modules/BienesPatrimoniales/types/bienes';
import { Link, router, useForm } from '@inertiajs/react';
import { ClipboardCheck, Eye, FileSpreadsheet, FileText, Plus, Search, X } from 'lucide-react';
import { FormEvent, useEffect, useRef, useState } from 'react';

interface InventarioIndexProps {
    moduloActual: ModuloClave;
    filtros: {
        buscar?: string;
        estado: string;
    };
    ubicacionesActivas: UbicacionOpcion[];
    sesiones: SesionInventarioResumen[];
}

export default function InventarioIndex({ moduloActual, filtros, ubicacionesActivas, sesiones }: InventarioIndexProps) {
    const { can, canAny } = useSigiPermisos();

    const [buscar, setBuscar] = useState(filtros.buscar ?? '');
    const [estadoFiltro, setEstadoFiltro] = useState(filtros.estado ?? '');
    const debounceBuscarRef = useRef<number | null>(null);

    const [modalAbrir, setModalAbrir] = useState(false);

    // Modal rapido para elegir filtros al descargar PDF o Excel de una sesion
    const [exportarSesionConfig, setExportarSesionConfig] = useState<{
        sesion: SesionInventarioResumen;
        formatoPreferido: 'pdf' | 'excel';
    } | null>(null);
    const [expResultado, setExpResultado] = useState<FiltroResultadoSesion>('todos');
    const [expConservacion, setExpConservacion] = useState<FiltroConservacionSesion>('todos');

    useEffect(() => {
        return () => {
            if (debounceBuscarRef.current !== null) {
                window.clearTimeout(debounceBuscarRef.current);
            }
        };
    }, []);

    const formAbrir = useForm({
        ubicacion_id: '' as string | number,
        nombre: '',
        observacion: '',
    });

    const cancelarDebounce = () => {
        if (debounceBuscarRef.current !== null) {
            window.clearTimeout(debounceBuscarRef.current);
            debounceBuscarRef.current = null;
        }
    };

    const navegarConFiltros = (nuevoBuscar: string, nuevoEstado: string) => {
        cancelarDebounce();
        const texto = nuevoBuscar.trim();
        router.get(
            route('bienes.inventario.index'),
            {
                buscar: texto !== '' ? texto : undefined,
                estado: nuevoEstado !== '' ? nuevoEstado : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const manejarCambioBuscar = (valor: string) => {
        setBuscar(valor);
        cancelarDebounce();
        debounceBuscarRef.current = window.setTimeout(() => {
            navegarConFiltros(valor, estadoFiltro);
        }, 300);
    };

    const manejarFiltrar = (e: FormEvent) => {
        e.preventDefault();
        navegarConFiltros(buscar, estadoFiltro);
    };

    const limpiarFiltros = () => {
        cancelarDebounce();
        setBuscar('');
        setEstadoFiltro('');
        router.get(route('bienes.inventario.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    const manejarAbrir = (e: FormEvent) => {
        e.preventDefault();
        formAbrir.post(route('bienes.inventario.store'), {
            onSuccess: () => setModalAbrir(false),
        });
    };

    const abrirModalExportarSesion = (sesion: SesionInventarioResumen, formatoPreferido: 'pdf' | 'excel') => {
        setExpResultado('todos');
        setExpConservacion('todos');
        setExportarSesionConfig({ sesion, formatoPreferido });
    };

    const paramsExportarSesion = {
        resultado: expResultado !== 'todos' ? expResultado : undefined,
        conservacion: expConservacion !== 'todos' ? expConservacion : undefined,
    };

    return (
        <SigiLayout title="Toma de Inventario" moduloActual={moduloActual} esModuloAnual={false}>
            <SigiPageHeader
                backHref={route('bienes.index')}
                backLabel="Inicio de Bienes"
                icon={ClipboardCheck}
                title="Toma de Inventario"
                actions={
                    can('bienes.inventario') ? (
                        <SigiButton
                            variant="primary"
                            icon={Plus}
                            onClick={() => {
                                formAbrir.clearErrors();
                                formAbrir.setData({
                                    ubicacion_id: '',
                                    nombre: `Verificación patrimonial ${new Date().toLocaleDateString('es-PE')}`,
                                    observacion: '',
                                });
                                setModalAbrir(true);
                            }}
                        >
                            Nueva toma de inventario
                        </SigiButton>
                    ) : undefined
                }
            />

            <form
                onSubmit={manejarFiltrar}
                className="border-line bg-surface grid grid-cols-1 items-end gap-4 rounded-xl border p-4 shadow-2xs sm:grid-cols-2 lg:grid-cols-[1fr_200px_auto]"
            >
                <SigiLiveSearch<SesionInventarioResumen>
                    label="Buscar toma o ambiente"
                    value={buscar}
                    onChange={manejarCambioBuscar}
                    onClear={() => navegarConFiltros('', estadoFiltro)}
                    placeholder="Nombre de la toma o ambiente..."
                    items={sesiones}
                    filterItem={(s, q) => {
                        const m = q.toLowerCase();
                        return s.nombre.toLowerCase().includes(m) || s.ubicacion_nombre.toLowerCase().includes(m);
                    }}
                    getItemKey={(s) => s.id}
                    onSelect={(s) => {
                        setBuscar(s.nombre);
                        navegarConFiltros(s.nombre, estadoFiltro);
                    }}
                    renderItem={(s) => (
                        <>
                            <div className="min-w-0">
                                <p className="text-ink truncate font-medium">{s.nombre}</p>
                                <p className="text-mute truncate text-[12px]">{s.ubicacion_nombre}</p>
                            </div>
                            <SigiCodeBadge>{s.iniciada_en?.slice(0, 10) ?? '—'}</SigiCodeBadge>
                        </>
                    )}
                />

                <SigiSelect
                    label="Estado"
                    value={estadoFiltro}
                    onChange={(e) => {
                        const valor = e.target.value;
                        setEstadoFiltro(valor);
                        navegarConFiltros(buscar, valor);
                    }}
                    options={[
                        { value: '', label: 'Abiertas y cerradas' },
                        { value: 'abierta', label: 'Solo abiertas' },
                        { value: 'cerrada', label: 'Solo cerradas' },
                    ]}
                />

                <div className="flex items-center gap-2">
                    <SigiButton type="submit" variant="secondary" icon={Search}>
                        Filtrar
                    </SigiButton>
                    {(buscar !== '' || estadoFiltro !== '') && (
                        <SigiButton type="button" variant="ghost" icon={X} onClick={limpiarFiltros}>
                            Limpiar
                        </SigiButton>
                    )}
                </div>
            </form>

            <SigiTable>
                <SigiThead>
                    <tr>
                        <SigiTh>Toma de inventario</SigiTh>
                        <SigiTh>Alcance / Ambiente</SigiTh>
                        <SigiTh>Resumen</SigiTh>
                        <SigiTh>Estado</SigiTh>
                        <SigiTh className="text-right">Consulta y Reportes</SigiTh>
                    </tr>
                </SigiThead>
                <tbody>
                    {sesiones.length === 0 ? (
                        <SigiEmptyRow colSpan={5}>Aún no se han registrado tomas de inventario con estos filtros.</SigiEmptyRow>
                    ) : (
                        sesiones.map((s) => (
                            <tr key={s.id} className="hover:bg-tint">
                                <SigiTd>
                                    <p className="text-ink font-medium">{s.nombre}</p>
                                    <p className="text-mute text-[12px]">Inicio: {s.iniciada_en ?? '—'}</p>
                                </SigiTd>
                                <SigiTd>{s.ubicacion_nombre}</SigiTd>
                                <SigiTd>
                                    <div className="grid w-max grid-cols-2 gap-1.5">
                                        <EtiquetaConteo color="bg-[#15803D]" texto="Encontrados" valor={s.encontrados_count ?? 0} />
                                        <EtiquetaConteo
                                            color="bg-[#B91C1C]"
                                            texto="Faltantes"
                                            valor={s.estado === 'cerrada' ? (s.faltantes_count ?? 0) : null}
                                            titulo={s.estado === 'cerrada' ? undefined : 'Se calculan al cerrar la sesión'}
                                        />
                                        <EtiquetaConteo color="bg-[#B45309]" texto="Desubicados" valor={s.desubicados_count ?? 0} />
                                        <EtiquetaConteo color="bg-[#6D28D9]" texto="No registrados" valor={s.no_registrados_count ?? 0} />
                                    </div>
                                </SigiTd>
                                <SigiTd>
                                    <span
                                        className={`inline-block rounded-md px-2 py-1 text-[12px] font-semibold whitespace-nowrap text-white ${s.estado === 'abierta' ? 'bg-[#B45309]' : 'bg-[#15803D]'}`}
                                    >
                                        {s.estado === 'abierta' ? 'Abierta' : 'Cerrada'}
                                    </span>
                                    {s.estado === 'cerrada' && s.cerrada_en && <p className="text-mute mt-1 text-[11.5px]">{s.cerrada_en}</p>}
                                </SigiTd>
                                <SigiTd>
                                    <div className="flex flex-wrap items-center justify-end gap-1">
                                        <Link href={route('bienes.inventario.show', s.id)}>
                                            <SigiButton variant="secondary" icon={Eye}>
                                                {s.estado === 'abierta' ? 'Continuar escaneo' : 'Ver detalle'}
                                            </SigiButton>
                                        </Link>
                                        {canAny(['bienes.inventario', 'bienes.exportar']) && (
                                            <>
                                                <SigiButton variant="ghost" icon={FileText} onClick={() => abrirModalExportarSesion(s, 'pdf')}>
                                                    PDF
                                                </SigiButton>
                                                <SigiButton
                                                    variant="ghost"
                                                    icon={FileSpreadsheet}
                                                    onClick={() => abrirModalExportarSesion(s, 'excel')}
                                                >
                                                    Excel
                                                </SigiButton>
                                            </>
                                        )}
                                    </div>
                                </SigiTd>
                            </tr>
                        ))
                    )}
                </tbody>
            </SigiTable>

            {/* Modal para iniciar una nueva toma de inventario (acumulativa, sin año) */}
            <SigiModal
                open={modalAbrir}
                onClose={() => setModalAbrir(false)}
                title="Iniciar toma de inventario"
                subtitle="Seleccione un ambiente específico para detectar desubicados y faltantes de ese salón/taller, o déjelo en General para toda la institución."
                maxWidthClass="max-w-3xl"
                footer={
                    <>
                        <SigiButton variant="secondary" onClick={() => setModalAbrir(false)}>
                            Cancelar
                        </SigiButton>
                        <SigiButton type="submit" form="form-abrir-sesion" variant="primary" icon={ClipboardCheck} loading={formAbrir.processing}>
                            Iniciar y escanear
                        </SigiButton>
                    </>
                }
            >
                <form id="form-abrir-sesion" onSubmit={manejarAbrir} className="space-y-4">
                    <SigiInput
                        label="Nombre descriptivo *"
                        value={formAbrir.data.nombre}
                        onChange={(e) => formAbrir.setData('nombre', e.target.value)}
                        placeholder="Ej. Toma física anual — Taller de Electricidad"
                        error={formAbrir.errors.nombre}
                        required
                    />
                    <SigiSelect
                        label="Alcance / Ambiente a verificar"
                        value={formAbrir.data.ubicacion_id}
                        onChange={(e) => formAbrir.setData('ubicacion_id', e.target.value)}
                        options={[
                            { value: '', label: 'Inventario General (Toda la institución)' },
                            ...ubicacionesActivas.map((u) => ({ value: u.id, label: u.nombre })),
                        ]}
                        error={formAbrir.errors.ubicacion_id}
                    />
                    <SigiTextarea
                        label="Observación inicial (opcional)"
                        rows={2}
                        value={formAbrir.data.observacion}
                        onChange={(e) => formAbrir.setData('observacion', e.target.value)}
                        error={formAbrir.errors.observacion}
                    />
                </form>
            </SigiModal>

            {/* Modal de filtros completos para descargar PDF / Excel de una sesion */}
            <SigiModal
                open={exportarSesionConfig !== null}
                onClose={() => setExportarSesionConfig(null)}
                title={`Descargar reporte · ${exportarSesionConfig?.sesion.nombre ?? ''}`}
                subtitle="Filtre qué resultados y estados de conservación desea incluir en el PDF o Excel."
                maxWidthClass="max-w-2xl"
                footer={
                    exportarSesionConfig ? (
                        <>
                            <SigiButton variant="secondary" onClick={() => setExportarSesionConfig(null)}>
                                Cancelar
                            </SigiButton>
                            <a
                                href={route('bienes.inventario.exportar.excel', [exportarSesionConfig.sesion.id, paramsExportarSesion])}
                                onClick={() => setExportarSesionConfig(null)}
                            >
                                <SigiButton
                                    variant={exportarSesionConfig.formatoPreferido === 'excel' ? 'primary' : 'secondary'}
                                    icon={FileSpreadsheet}
                                >
                                    Descargar Excel
                                </SigiButton>
                            </a>
                            <a
                                href={route('bienes.inventario.exportar.pdf', [exportarSesionConfig.sesion.id, paramsExportarSesion])}
                                onClick={() => setExportarSesionConfig(null)}
                            >
                                <SigiButton variant={exportarSesionConfig.formatoPreferido === 'pdf' ? 'primary' : 'secondary'} icon={FileText}>
                                    Descargar PDF
                                </SigiButton>
                            </a>
                        </>
                    ) : undefined
                }
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <SigiSelect
                        label="Filtrar por resultado"
                        value={expResultado}
                        onChange={(e) => setExpResultado(e.target.value as FiltroResultadoSesion)}
                        options={[
                            { value: 'todos', label: 'Todos' },
                            { value: 'encontrado', label: 'Solo Encontrados' },
                            { value: 'faltante', label: 'Solo Faltantes' },
                            { value: 'desubicado', label: 'Solo Desubicados' },
                            { value: 'no_registrado', label: 'Solo No registrados' },
                        ]}
                    />
                    <SigiSelect
                        label="Estado de conservación"
                        value={expConservacion}
                        onChange={(e) => setExpConservacion(e.target.value as FiltroConservacionSesion)}
                        options={[
                            { value: 'todos', label: 'Todos' },
                            { value: 'N', label: 'N - Nuevo' },
                            { value: 'B', label: 'B - Bueno' },
                            { value: 'R', label: 'R - Regular' },
                            { value: 'M', label: 'M - Malo' },
                            { value: 'X', label: 'X - RAEE' },
                            { value: 'Y', label: 'Y - Chatarra' },
                            { value: 'en_baja', label: 'Dados de baja' },
                        ]}
                    />
                </div>
            </SigiModal>
        </SigiLayout>
    );
}

/** Conteo de la sesión como etiqueta de color sólido, con la palabra completa (sin abreviaturas). */
function EtiquetaConteo({ color, texto, valor, titulo }: { color: string; texto: string; valor: number | null; titulo?: string }) {
    const vacio = valor === null || valor === 0;
    return (
        <span
            title={titulo}
            className={`flex items-center justify-between gap-2 rounded-md px-2 py-1 text-[12px] font-semibold whitespace-nowrap text-white ${vacio ? 'bg-[#52525B]' : color}`}
        >
            <span>{texto}</span>
            <span className="tabular-nums">{valor ?? '—'}</span>
        </span>
    );
}
