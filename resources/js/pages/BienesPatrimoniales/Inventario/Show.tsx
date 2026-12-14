import {
    ModuloClave,
    SigiAlert,
    SigiButton,
    SigiCodeBadge,
    SigiEmptyRow,
    SigiLayout,
    SigiMetricRow,
    SigiModal,
    SigiPageHeader,
    SigiSelect,
    SigiStatusText,
    SigiTable,
    SigiTd,
    SigiTextarea,
    SigiTh,
    SigiThead,
} from '@/components/sigi';
import { useSigiPermisos } from '@/hooks/use-sigi-permisos';
import { BarraCapturaCodigo } from '@/modules/BienesPatrimoniales/components/BarraCapturaCodigo';
import { EstadoConexionEscaner } from '@/modules/BienesPatrimoniales/components/EstadoConexionEscaner';
import { leerEstadoSesionEscaner } from '@/modules/BienesPatrimoniales/hooks/use-escaner-hid';
import {
    CATALOGO_ESTADOS_BIEN,
    FiltroConservacionSesion,
    FiltroResultadoSesion,
    formatearEstadoBien,
    SesionInventarioDetalle,
    SesionInventarioItemFila,
    tonoEstadoBien,
} from '@/modules/BienesPatrimoniales/types/bienes';
import { router, useForm } from '@inertiajs/react';
import { CheckCircle2, ClipboardCheck, FileSpreadsheet, FileText, Lock } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';

interface InventarioShowProps {
    moduloActual: ModuloClave;
    detalle: SesionInventarioDetalle;
}

export default function InventarioShow({ moduloActual, detalle }: InventarioShowProps) {
    const { can, canAny } = useSigiPermisos();
    const { sesion, resumen, items } = detalle;

    const [filtroResultado, setFiltroResultado] = useState<FiltroResultadoSesion>('todos');
    const [filtroConservacion, setFiltroConservacion] = useState<FiltroConservacionSesion>('todos');
    const [escaneando, setEscaneando] = useState(false);
    const [modalCerrarAbierto, setModalCerrarAbierto] = useState(false);
    const [estadoEscaner, setEstadoEscaner] = useState(() => leerEstadoSesionEscaner());

    // Modal rapido para descargar PDF o Excel eligiendo filtros de resultado y estado de conservacion
    const [modalExportarFormato, setModalExportarFormato] = useState<'pdf' | 'excel' | null>(null);
    const [expResultado, setExpResultado] = useState<FiltroResultadoSesion>('todos');
    const [expConservacion, setExpConservacion] = useState<FiltroConservacionSesion>('todos');

    useEffect(() => {
        const sync = () => setEstadoEscaner(leerEstadoSesionEscaner());
        window.addEventListener('sigi:escaner-hid-actualizado', sync);
        return () => window.removeEventListener('sigi:escaner-hid-actualizado', sync);
    }, []);

    const formCerrar = useForm({
        observacion: sesion.observacion ?? '',
    });

    const enviarEscaneo = (codigo: string) => {
        setEscaneando(true);
        router.post(
            route('bienes.inventario.escanear', sesion.id),
            { codigo },
            {
                preserveScroll: true,
                onFinish: () => setEscaneando(false),
            },
        );
    };

    const confirmarCierre = (e: FormEvent) => {
        e.preventDefault();
        formCerrar.post(route('bienes.inventario.cerrar', sesion.id), {
            preserveScroll: true,
            onSuccess: () => setModalCerrarAbierto(false),
        });
    };

    const abrirModalExportar = (formato: 'pdf' | 'excel') => {
        setExpResultado(filtroResultado);
        setExpConservacion(filtroConservacion);
        setModalExportarFormato(formato);
    };

    const itemsFiltrados = useMemo(() => {
        return items.filter((i) => {
            if (filtroResultado !== 'todos' && i.resultado !== filtroResultado) {
                return false;
            }
            if (filtroConservacion === 'todos') {
                return true;
            }
            const estaEnBaja = i.en_baja;
            if (filtroConservacion === 'en_baja') {
                return estaEnBaja;
            }
            if (estaEnBaja || !i.estado_bien) {
                return false;
            }
            return i.estado_bien.toUpperCase() === filtroConservacion;
        });
    }, [items, filtroResultado, filtroConservacion]);

    // Con decenas de miles de bienes, dibujar todas las filas a la vez congela el navegador:
    // se muestran por tramos de 300 (los totales, filtros y exportaciones siguen usando todo).
    const TRAMO_FILAS = 300;
    const [filasVisibles, setFilasVisibles] = useState(TRAMO_FILAS);
    useEffect(() => setFilasVisibles(TRAMO_FILAS), [filtroResultado, filtroConservacion]);
    const itemsVisibles = useMemo(() => itemsFiltrados.slice(0, filasVisibles), [itemsFiltrados, filasVisibles]);

    const pestanasResultado: { clave: FiltroResultadoSesion; etiqueta: string; conteo: number }[] = [
        { clave: 'todos', etiqueta: 'Todos', conteo: resumen.total_evaluados },
        { clave: 'encontrado', etiqueta: 'Encontrados', conteo: resumen.encontrados },
        { clave: 'faltante', etiqueta: 'Faltantes', conteo: resumen.faltantes },
        { clave: 'desubicado', etiqueta: 'Desubicados', conteo: resumen.desubicados },
        { clave: 'no_registrado', etiqueta: 'No registrados', conteo: resumen.no_registrados },
    ];

    const etiquetaResultado = (r: SesionInventarioItemFila['resultado']) => {
        switch (r) {
            case 'encontrado':
                return <SigiStatusText tone="normal">Encontrado</SigiStatusText>;
            case 'faltante':
                return <SigiStatusText tone="deuda">Faltante</SigiStatusText>;
            case 'desubicado':
                return <SigiStatusText tone="pendiente">Desubicado</SigiStatusText>;
            case 'no_registrado':
                return <SigiStatusText tone="pendiente">No registrado</SigiStatusText>;
        }
    };

    const paramsExportacion = {
        resultado: expResultado !== 'todos' ? expResultado : undefined,
        conservacion: expConservacion !== 'todos' ? expConservacion : undefined,
    };

    return (
        <SigiLayout title={`${sesion.nombre} · Inventario`} moduloActual={moduloActual} esModuloAnual={false}>
            <SigiPageHeader
                backHref={route('bienes.inventario.index')}
                backLabel="Toma de Inventario"
                icon={ClipboardCheck}
                title={sesion.nombre}
                subtitle={`${sesion.tipo_etiqueta} · ${sesion.ubicacion_nombre}`}
                actions={
                    <>
                        {canAny(['bienes.inventario', 'bienes.exportar']) && (
                            <>
                                <SigiButton variant="secondary" icon={FileText} onClick={() => abrirModalExportar('pdf')}>
                                    Reporte PDF
                                </SigiButton>
                                <SigiButton variant="secondary" icon={FileSpreadsheet} onClick={() => abrirModalExportar('excel')}>
                                    Reporte Excel
                                </SigiButton>
                            </>
                        )}
                        {sesion.estado === 'abierta' && can('bienes.inventario') && (
                            <SigiButton variant="primary" icon={Lock} onClick={() => setModalCerrarAbierto(true)}>
                                Cerrar y congelar sesión
                            </SigiButton>
                        )}
                    </>
                }
            />

            {sesion.estado === 'cerrada' && (
                <SigiAlert tone="info" icon={CheckCircle2} title={`Fotografía congelada el ${sesion.cerrada_en ?? ''}`}>
                    Esta sesión ya no admite nuevas lecturas. Use los botones superiores de Reporte PDF o Reporte Excel para descargar el acta oficial
                    completa o filtrada por resultado y conservación.
                </SigiAlert>
            )}

            {sesion.estado === 'abierta' && can('bienes.inventario') && (
                <>
                    <EstadoConexionEscaner estado={estadoEscaner} />
                    <BarraCapturaCodigo
                        onCapturar={(codigo) => enviarEscaneo(codigo)}
                        ocupado={escaneando}
                        etiquetaBoton="Registrar lectura"
                        placeholder="Escanee la etiqueta Code 128 del bien en este ambiente..."
                    />
                </>
            )}

            <SigiMetricRow
                items={[
                    {
                        label: 'Encontrados',
                        value: resumen.encontrados,
                        detail: 'Ubicados correctamente',
                    },
                    {
                        label: 'Faltantes',
                        value: resumen.faltantes,
                        detail: sesion.estado === 'abierta' ? 'Pendientes por escanear' : 'Congelados al cierre',
                        tone: resumen.faltantes > 0 ? 'deuda' : 'default',
                    },
                    {
                        label: 'Desubicados',
                        value: resumen.desubicados,
                        detail: 'Pertenecen a otro ambiente',
                        tone: resumen.desubicados > 0 ? 'pendiente' : 'default',
                    },
                    {
                        label: 'No registrados',
                        value: resumen.no_registrados,
                        detail: 'Sin ficha en catálogo',
                        tone: resumen.no_registrados > 0 ? 'pendiente' : 'default',
                    },
                ]}
            />

            {/* Desglose de estado fisico y baja */}
            <div className="border-line bg-surface flex flex-wrap items-center justify-between gap-3 rounded-[4px] border px-4 py-3 text-[13px]">
                <span className="text-mute font-medium">Desglose de estado de conservación en la sesión:</span>
                <div className="flex flex-wrap items-center gap-4">
                    <span>
                        Bueno: <strong className="text-ink">{resumen.estado_bueno}</strong>
                    </span>
                    <span>
                        Regular: <strong className="text-pend">{resumen.estado_regular}</strong>
                    </span>
                    <span>
                        En baja: <strong className="text-debt">{resumen.en_baja}</strong>
                    </span>
                </div>
            </div>

            {/* Pestañas de resultado + selector en vivo de conservacion */}
            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div className="flex flex-wrap gap-1.5">
                    {pestanasResultado.map((tab) => {
                        const activa = filtroResultado === tab.clave;
                        return (
                            <button
                                key={tab.clave}
                                type="button"
                                onClick={() => setFiltroResultado(tab.clave)}
                                className={`rounded-[4px] border px-3 py-1.5 text-[13px] transition-colors ${
                                    activa ? 'border-wine bg-wine text-wine-ink font-medium' : 'border-line bg-surface text-ink hover:bg-tint'
                                }`}
                            >
                                {tab.etiqueta} ({tab.conteo})
                            </button>
                        );
                    })}
                </div>

                <div className="sm:w-56">
                    <SigiSelect
                        label="Estado de conservación"
                        value={filtroConservacion}
                        onChange={(e) => setFiltroConservacion(e.target.value as FiltroConservacionSesion)}
                        options={[
                            { value: 'todos', label: 'Todos los estados' },
                            ...CATALOGO_ESTADOS_BIEN.map((e) => ({ value: e.value, label: e.label })),
                            { value: 'en_baja', label: 'Dados de baja' },
                        ]}
                    />
                </div>
            </div>

            <SigiTable>
                <SigiThead>
                    <tr>
                        <SigiTh>Resultado</SigiTh>
                        <SigiTh>Código leído / único</SigiTh>
                        <SigiTh>Descripción del bien</SigiTh>
                        <SigiTh>Ubicación esperada</SigiTh>
                        <SigiTh>Estado / Baja</SigiTh>
                        <SigiTh>Escaneado</SigiTh>
                    </tr>
                </SigiThead>
                <tbody>
                    {itemsFiltrados.length === 0 ? (
                        <SigiEmptyRow colSpan={6}>Sin registros en esta clasificación.</SigiEmptyRow>
                    ) : (
                        itemsVisibles.map((item, idx) => (
                            <tr key={`${item.codigo_leido}-${idx}`} className="hover:bg-tint">
                                <SigiTd>{etiquetaResultado(item.resultado)}</SigiTd>
                                <SigiTd>
                                    <SigiCodeBadge>{item.codigo_leido}</SigiCodeBadge>
                                </SigiTd>
                                <SigiTd>
                                    <p className="text-ink font-medium">{item.descripcion}</p>
                                    {(item.marca || item.modelo || item.serie) && (
                                        <p className="text-mute text-[12px]">
                                            {[item.marca, item.modelo, item.serie ? `Serie: ${item.serie}` : null].filter(Boolean).join(' · ')}
                                        </p>
                                    )}
                                </SigiTd>
                                <SigiTd>{item.ubicacion_esperada_nombre ?? '—'}</SigiTd>
                                <SigiTd>
                                    {item.estado_bien ? (
                                        <SigiStatusText tone={tonoEstadoBien(item.estado_bien, item.en_baja)}>
                                            {item.en_baja ? 'Dado de baja' : formatearEstadoBien(item.estado_bien)}
                                        </SigiStatusText>
                                    ) : (
                                        <span className="text-mute">—</span>
                                    )}
                                </SigiTd>
                                <SigiTd className="text-mute font-mono text-[12px]">{item.escaneado_en ?? 'No escaneado'}</SigiTd>
                            </tr>
                        ))
                    )}
                </tbody>
            </SigiTable>

            {itemsFiltrados.length > filasVisibles && (
                <div className="mt-3 flex flex-wrap items-center justify-center gap-3">
                    <span className="text-mute text-[13px]">
                        Mostrando {filasVisibles.toLocaleString('es-PE')} de {itemsFiltrados.length.toLocaleString('es-PE')} registros.
                    </span>
                    <SigiButton variant="secondary" onClick={() => setFilasVisibles((n) => n + TRAMO_FILAS * 5)}>
                        Mostrar más
                    </SigiButton>
                </div>
            )}

            <SigiModal
                open={modalCerrarAbierto}
                onClose={() => setModalCerrarAbierto(false)}
                title="Cerrar sesión y congelar resultados"
                subtitle={`Se registrarán definitivamente ${resumen.faltantes} bien(es) faltante(s) junto con los ${resumen.encontrados} encontrados, ${resumen.desubicados} desubicados y ${resumen.no_registrados} no registrados.`}
                maxWidthClass="max-w-2xl"
                footer={
                    <>
                        <SigiButton variant="secondary" onClick={() => setModalCerrarAbierto(false)}>
                            Seguir escaneando
                        </SigiButton>
                        <SigiButton type="submit" form="form-cerrar-sesion" variant="primary" icon={Lock} loading={formCerrar.processing}>
                            Confirmar cierre definitivo
                        </SigiButton>
                    </>
                }
            >
                <form id="form-cerrar-sesion" onSubmit={confirmarCierre} className="space-y-4">
                    <SigiTextarea
                        label="Observación de cierre (opcional)"
                        rows={3}
                        value={formCerrar.data.observacion}
                        onChange={(e) => formCerrar.setData('observacion', e.target.value)}
                        placeholder="Opcional: incidencias observadas durante el recorrido..."
                        error={formCerrar.errors.observacion}
                    />
                </form>
            </SigiModal>

            {/* Modal de filtros completos para descargar Reporte PDF o Excel de la sesion */}
            <SigiModal
                open={modalExportarFormato !== null}
                onClose={() => setModalExportarFormato(null)}
                title={`Exportar reporte · ${sesion.nombre}`}
                subtitle="Elija qué resultados y qué estado de conservación incluir. Se preseleccionan los filtros activos en pantalla."
                maxWidthClass="max-w-2xl"
                footer={
                    <>
                        <SigiButton variant="secondary" onClick={() => setModalExportarFormato(null)}>
                            Cancelar
                        </SigiButton>
                        <a
                            href={route('bienes.inventario.exportar.excel', [sesion.id, paramsExportacion])}
                            onClick={() => setModalExportarFormato(null)}
                        >
                            <SigiButton variant={modalExportarFormato === 'excel' ? 'primary' : 'secondary'} icon={FileSpreadsheet}>
                                Descargar Excel
                            </SigiButton>
                        </a>
                        <a
                            href={route('bienes.inventario.exportar.pdf', [sesion.id, paramsExportacion])}
                            onClick={() => setModalExportarFormato(null)}
                        >
                            <SigiButton variant={modalExportarFormato === 'pdf' ? 'primary' : 'secondary'} icon={FileText}>
                                Descargar PDF
                            </SigiButton>
                        </a>
                    </>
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
                            ...CATALOGO_ESTADOS_BIEN.map((e) => ({ value: e.value, label: e.label })),
                            { value: 'en_baja', label: 'Dados de baja' },
                        ]}
                    />
                </div>
            </SigiModal>
        </SigiLayout>
    );
}
