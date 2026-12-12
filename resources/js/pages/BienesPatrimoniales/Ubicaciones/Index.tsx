import {
    ModuloClave,
    SigiButton,
    SigiCodeBadge,
    SigiConfirmModal,
    SigiEmptyRow,
    SigiInput,
    SigiLayout,
    SigiLiveSearch,
    SigiModal,
    SigiPageHeader,
    SigiStatusText,
    SigiTable,
    SigiTd,
    SigiTextarea,
    SigiTh,
    SigiThead,
} from '@/components/sigi';
import { useSigiPermisos } from '@/hooks/use-sigi-permisos';
import { UbicacionItem } from '@/modules/BienesPatrimoniales/types/bienes';
import { router, useForm } from '@inertiajs/react';
import { ChevronDown, ChevronRight, Edit3, Plus, Power, Save, Search, X } from 'lucide-react';
import { FormEvent, useEffect, useRef, useState } from 'react';

interface UbicacionesIndexProps {
    moduloActual: ModuloClave;
    filtros: {
        buscar: string;
        estado: string;
    };
    ubicaciones: UbicacionItem[];
}

export default function UbicacionesIndex({ moduloActual, filtros, ubicaciones }: UbicacionesIndexProps) {
    const { can, canAny } = useSigiPermisos();
    const puedeEditar = can('bienes.editar');

    const [buscar, setBuscar] = useState(filtros.buscar ?? '');
    const debounceBuscarRef = useRef<number | null>(null);

    const [modalGuardarAbierto, setModalGuardarAbierto] = useState(false);
    const [ubicacionEditar, setUbicacionEditar] = useState<UbicacionItem | null>(null);
    const [mostrarEquivalenciasAvanzadas, setMostrarEquivalenciasAvanzadas] = useState(false);

    useEffect(() => {
        return () => {
            if (debounceBuscarRef.current !== null) {
                window.clearTimeout(debounceBuscarRef.current);
            }
        };
    }, []);

    const formGuardar = useForm({
        nombre: '',
        alias: '',
    });

    const abrirCrear = () => {
        setUbicacionEditar(null);
        setMostrarEquivalenciasAvanzadas(false);
        formGuardar.clearErrors();
        formGuardar.setData({ nombre: '', alias: '' });
        setModalGuardarAbierto(true);
    };

    const abrirEditar = (u: UbicacionItem) => {
        setUbicacionEditar(u);
        setMostrarEquivalenciasAvanzadas(u.alias.length > 0);
        formGuardar.clearErrors();
        formGuardar.setData({
            nombre: u.nombre,
            alias: u.alias.join(', '),
        });
        setModalGuardarAbierto(true);
    };

    const manejarGuardar = (e: FormEvent) => {
        e.preventDefault();
        if (ubicacionEditar) {
            formGuardar.put(route('bienes.ubicaciones.update', ubicacionEditar.id), {
                preserveScroll: true,
                onSuccess: () => setModalGuardarAbierto(false),
            });
        } else {
            formGuardar.post(route('bienes.ubicaciones.store'), {
                preserveScroll: true,
                onSuccess: () => setModalGuardarAbierto(false),
            });
        }
    };

    // Activar/desactivar siempre pasa por una ventana que explica el efecto (antes bastaba un clic).
    const [ambienteVigencia, setAmbienteVigencia] = useState<UbicacionItem | null>(null);
    const [procesandoVigencia, setProcesandoVigencia] = useState(false);

    const cambiarVigencia = (u: UbicacionItem) => setAmbienteVigencia(u);

    const confirmarCambioVigencia = () => {
        if (!ambienteVigencia) {
            return;
        }
        setProcesandoVigencia(true);
        router.post(
            route('bienes.ubicaciones.vigencia', ambienteVigencia.id),
            { activo: !ambienteVigencia.activo },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcesandoVigencia(false);
                    setAmbienteVigencia(null);
                },
            },
        );
    };

    const cancelarDebounce = () => {
        if (debounceBuscarRef.current !== null) {
            window.clearTimeout(debounceBuscarRef.current);
            debounceBuscarRef.current = null;
        }
    };

    const navegarConFiltros = (nuevoBuscar: string) => {
        cancelarDebounce();
        const texto = nuevoBuscar.trim();
        router.get(
            route('bienes.ubicaciones.index'),
            {
                buscar: texto || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const manejarCambioBuscar = (valor: string) => {
        setBuscar(valor);
        cancelarDebounce();
        debounceBuscarRef.current = window.setTimeout(() => {
            navegarConFiltros(valor);
        }, 300);
    };

    const aplicarFiltro = (e?: FormEvent) => {
        e?.preventDefault();
        navegarConFiltros(buscar);
    };

    const limpiarFiltro = () => {
        cancelarDebounce();
        setBuscar('');
        router.get(route('bienes.ubicaciones.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    return (
        <SigiLayout title="Ambientes" moduloActual={moduloActual} esModuloAnual={false}>
            {/* LISTADO DE AMBIENTES */}
            <div className="space-y-5">
                <SigiPageHeader
                    backHref={route('bienes.index')}
                    backLabel="Bienes Patrimoniales"
                    title="Ambientes"
                    actions={
                        canAny(['bienes.crear', 'bienes.editar']) ? (
                            <SigiButton variant="primary" icon={Plus} onClick={abrirCrear}>
                                Nuevo ambiente
                            </SigiButton>
                        ) : undefined
                    }
                />

                <form onSubmit={aplicarFiltro} className="border-line bg-surface flex flex-col gap-4 rounded-xl border p-5 sm:flex-row sm:items-end">
                    <div className="flex-1">
                        <SigiLiveSearch<UbicacionItem>
                            label="Buscar ambiente"
                            value={buscar}
                            onChange={manejarCambioBuscar}
                            onClear={() => navegarConFiltros('')}
                            placeholder="Ej. Aula de Innovación, Biblioteca, Almacén, Electricidad..."
                            items={ubicaciones}
                            filterItem={(u, q) => {
                                const m = q.toLowerCase();
                                return u.nombre.toLowerCase().includes(m) || u.alias.some((a) => a.toLowerCase().includes(m));
                            }}
                            getItemKey={(u) => u.id}
                            onSelect={(u) => {
                                setBuscar(u.nombre);
                                navegarConFiltros(u.nombre);
                            }}
                            renderItem={(u) => (
                                <>
                                    <div className="min-w-0">
                                        <p className="text-ink font-medium">{u.nombre}</p>
                                    </div>
                                    <SigiCodeBadge>{u.bienes_activos_count} bienes</SigiCodeBadge>
                                </>
                            )}
                        />
                    </div>
                    <div className="flex items-center gap-2">
                        <SigiButton type="submit" variant="secondary" icon={Search}>
                            Filtrar
                        </SigiButton>
                        {buscar !== '' && (
                            <SigiButton type="button" variant="ghost" icon={X} onClick={limpiarFiltro}>
                                Limpiar
                            </SigiButton>
                        )}
                    </div>
                </form>

                <SigiTable>
                    <SigiThead>
                        <tr>
                            <SigiTh>Ambiente</SigiTh>
                            <SigiTh>Bienes asignados</SigiTh>
                            <SigiTh>Vigencia</SigiTh>
                            <SigiTh className="text-right">Acciones</SigiTh>
                        </tr>
                    </SigiThead>
                    <tbody>
                        {ubicaciones.length === 0 ? (
                            <SigiEmptyRow colSpan={4}>No existen ambientes registrados con este criterio.</SigiEmptyRow>
                        ) : (
                            ubicaciones.map((u) => (
                                <tr key={u.id} className="hover:bg-tint/50">
                                    <SigiTd>
                                        <p className="text-ink font-medium">{u.nombre}</p>
                                        {u.alias.length > 0 && <p className="text-mute mt-0.5 text-[11.5px]">Alias: {u.alias.join(', ')}</p>}
                                    </SigiTd>
                                    <SigiTd>
                                        <span className="text-ink font-medium">{u.bienes_activos_count}</span>{' '}
                                        <span className="text-mute text-[12px]">activos</span>
                                        {u.bienes_baja_count > 0 && (
                                            <span className="text-debt ml-1.5 text-[12px]">(+{u.bienes_baja_count} en baja)</span>
                                        )}
                                    </SigiTd>
                                    <SigiTd>
                                        {u.activo ? (
                                            <SigiStatusText tone="normal">Activo</SigiStatusText>
                                        ) : (
                                            <SigiStatusText tone="deuda">Inactivo</SigiStatusText>
                                        )}
                                    </SigiTd>
                                    <SigiTd>
                                        <div className="flex flex-wrap items-center justify-end gap-1">
                                            {puedeEditar && (
                                                <SigiButton variant="ghost" icon={Edit3} onClick={() => abrirEditar(u)}>
                                                    Editar
                                                </SigiButton>
                                            )}
                                            {/* Ya no se puede desactivar un ambiente; solo reactivar los que quedaron inactivos antes. */}
                                            {puedeEditar && u.unificada_en_id === null && !u.activo && (
                                                <SigiButton variant="ghost" icon={Power} onClick={() => cambiarVigencia(u)}>
                                                    Activar
                                                </SigiButton>
                                            )}
                                        </div>
                                    </SigiTd>
                                </tr>
                            ))
                        )}
                    </tbody>
                </SigiTable>
            </div>

            <SigiModal
                open={modalGuardarAbierto}
                onClose={() => setModalGuardarAbierto(false)}
                title={ubicacionEditar ? `Editar ambiente · ${ubicacionEditar.nombre}` : 'Registrar nuevo ambiente'}
                maxWidthClass="max-w-3xl"
                footer={
                    <>
                        <SigiButton variant="secondary" onClick={() => setModalGuardarAbierto(false)}>
                            Cancelar
                        </SigiButton>
                        <SigiButton type="submit" form="form-guardar-ubicacion" variant="primary" icon={Save} loading={formGuardar.processing}>
                            Guardar ambiente
                        </SigiButton>
                    </>
                }
            >
                <form id="form-guardar-ubicacion" onSubmit={manejarGuardar} className="space-y-4">
                    <SigiInput
                        label="Nombre completo del ambiente físico (sin abreviaturas) *"
                        value={formGuardar.data.nombre}
                        onChange={(e) => formGuardar.setData('nombre', e.target.value)}
                        placeholder="Ej. Taller de Mecánica de Producción, Aula 101, Dirección, Almacén General"
                        error={formGuardar.errors.nombre}
                        required
                    />

                    <div className="border-line bg-page rounded-xl border">
                        <button
                            type="button"
                            onClick={() => setMostrarEquivalenciasAvanzadas((v) => !v)}
                            className="text-mute hover:text-ink flex w-full items-center justify-between px-4 py-3 text-left text-[13px] font-medium"
                        >
                            <span>Alias equivalentes reconocidos en importación Excel (opcional)</span>
                            {mostrarEquivalenciasAvanzadas ? (
                                <ChevronDown size={16} strokeWidth={1.5} className="text-mute" />
                            ) : (
                                <ChevronRight size={16} strokeWidth={1.5} className="text-mute" />
                            )}
                        </button>
                        {mostrarEquivalenciasAvanzadas && (
                            <div className="border-line bg-surface border-t p-4">
                                <SigiTextarea
                                    label="Alias separados por coma"
                                    rows={2}
                                    value={formGuardar.data.alias}
                                    onChange={(e) => formGuardar.setData('alias', e.target.value)}
                                    placeholder="Ej. AIP 1, Sala de Cómputo 1"
                                    error={formGuardar.errors.alias}
                                />
                            </div>
                        )}
                    </div>
                </form>
            </SigiModal>
            <SigiConfirmModal
                open={ambienteVigencia !== null}
                onClose={() => setAmbienteVigencia(null)}
                onConfirm={confirmarCambioVigencia}
                loading={procesandoVigencia}
                tone="warning"
                title={`¿Volver a activar «${ambienteVigencia?.nombre ?? ''}»?`}
                description="El ambiente volverá a aparecer en las listas para registrar, mover e importar bienes."
                confirmLabel="Sí, activar"
                cancelLabel="Cancelar"
            />
        </SigiLayout>
    );
}
