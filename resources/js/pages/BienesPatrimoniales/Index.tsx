import { ModuloClave, SigiAlert, SigiButton, SigiHubCard, SigiHubTone, SigiLayout, SigiPageHeader } from '@/components/sigi';
import { useSigiPermisos } from '@/hooks/use-sigi-permisos';
import { sigiFetch } from '@/lib/sigi-fetch';
import { ModalGuardarBien } from '@/modules/BienesPatrimoniales/components/ModalGuardarBien';
import { ModalHistorialBien } from '@/modules/BienesPatrimoniales/components/ModalHistorialBien';
import { useEscanerHid } from '@/modules/BienesPatrimoniales/hooks/use-escaner-hid';
import { BienFichaCompleta, MetricasBienes, UbicacionOpcion } from '@/modules/BienesPatrimoniales/types/bienes';
import { Link } from '@inertiajs/react';
import { AlertCircle, BookOpen, ClipboardCheck, FileSpreadsheet, LucideIcon, MapPin, Package, Plus, Printer, ScanBarcode } from 'lucide-react';
import { useState } from 'react';

interface ImportacionEtiquetasFlash {
    total_operativos: number;
    ubicacion_defecto_id: number | null;
    fecha_hoy: string;
    ids_preview: number[];
}

interface InicioBienesProps {
    moduloActual: ModuloClave;
    metricas: MetricasBienes;
    ubicacionesActivas: UbicacionOpcion[];
    fechaSugeridaHoy: string;
    importacionEtiquetas?: ImportacionEtiquetasFlash | null;
}

interface ApartadoBienesCard {
    clave: string;
    titulo: string;
    href: string;
    icono: LucideIcon;
    tono: SigiHubTone;
    badge?: string | number;
    visible: boolean;
}

export default function Index({ moduloActual, metricas, ubicacionesActivas, fechaSugeridaHoy, importacionEtiquetas = null }: InicioBienesProps) {
    const { can, canAny } = useSigiPermisos();

    const [modalGuardarAbierto, setModalGuardarAbierto] = useState(false);
    const [codigoSugeridoCrear, setCodigoSugeridoCrear] = useState<string | null>(null);
    const [codigoNoRegistradoEscaneado, setCodigoNoRegistradoEscaneado] = useState<string | null>(null);
    const [modalHistorialAbierto, setModalHistorialAbierto] = useState(false);
    const [fichaHistorial, setFichaHistorial] = useState<BienFichaCompleta | null>(null);
    const [cargandoHistorial, setCargandoHistorial] = useState(false);

    // Escucha silenciosa del escáner HID incluso desde la portada de inicio
    useEscanerHid({
        habilitado: !modalGuardarAbierto && !modalHistorialAbierto,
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

    const apartados: ApartadoBienesCard[] = [
        {
            clave: 'catalogo',
            titulo: 'Catálogo',
            href: route('bienes.catalogo'),
            icono: Package,
            tono: 'info',
            badge: metricas.total > 0 ? metricas.total : undefined,
            visible: can('bienes.ver'),
        },
        {
            clave: 'escaner',
            titulo: 'Escáner',
            href: route('bienes.escaner.index'),
            icono: ScanBarcode,
            tono: 'wine',
            visible: can('bienes.ver'),
        },
        {
            clave: 'inventario',
            titulo: 'Inventario',
            href: route('bienes.inventario.index'),
            icono: ClipboardCheck,
            tono: 'ok',
            visible: canAny(['bienes.ver', 'bienes.inventario']),
        },
        {
            clave: 'ubicaciones',
            titulo: 'Ambientes',
            href: route('bienes.ubicaciones.index'),
            icono: MapPin,
            tono: 'pend',
            badge: ubicacionesActivas.length > 0 ? ubicacionesActivas.length : undefined,
            visible: can('bienes.ver'),
        },
        {
            clave: 'etiquetas',
            titulo: 'Etiquetas',
            href: route('bienes.etiquetas.index'),
            icono: Printer,
            tono: 'violet',
            visible: can('bienes.etiquetas'),
        },
        {
            clave: 'importar',
            titulo: 'Importar Excel',
            href: route('bienes.importar.index'),
            icono: FileSpreadsheet,
            tono: 'ok',
            visible: can('bienes.importar'),
        },
        {
            clave: 'guia',
            titulo: 'Guía Escáner',
            href: route('bienes.escaner.guia'),
            icono: BookOpen,
            tono: 'info',
            visible: can('bienes.ver'),
        },
    ];

    const apartadosVisibles = apartados.filter((a) => a.visible);

    return (
        <SigiLayout title="Bienes Patrimoniales" moduloActual={moduloActual} esModuloAnual={false}>
            <div className="mx-auto w-full max-w-[980px] space-y-7 py-2">
                <SigiPageHeader
                    title="Bienes Patrimoniales"
                    actions={
                        can('bienes.crear') ? (
                            <SigiButton
                                variant="primary"
                                icon={Plus}
                                onClick={() => {
                                    setCodigoSugeridoCrear(null);
                                    setModalGuardarAbierto(true);
                                }}
                            >
                                Nuevo bien
                            </SigiButton>
                        ) : undefined
                    }
                />

                {importacionEtiquetas && importacionEtiquetas.total_operativos > 0 && can('bienes.etiquetas') && (
                    <SigiAlert
                        tone="ok"
                        icon={Printer}
                        title={`${importacionEtiquetas.total_operativos} bien(es) operativo(s) listos para imprimir etiquetas`}
                    >
                        <div className="mt-1 flex flex-wrap items-center gap-2">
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
                            <Link href={route('bienes.catalogo')}>
                                <SigiButton variant="secondary" icon={Package}>
                                    Ver en catálogo
                                </SigiButton>
                            </Link>
                        </div>
                    </SigiAlert>
                )}

                {codigoNoRegistradoEscaneado && (
                    <SigiAlert tone="pendiente" icon={AlertCircle} title={`Código '${codigoNoRegistradoEscaneado}' no registrado`}>
                        <div className="mt-1 flex flex-wrap items-center justify-between gap-2">
                            <span>El código leído no existe aún en el catálogo.</span>
                            {can('bienes.crear') && (
                                <SigiButton
                                    variant="primary"
                                    icon={Plus}
                                    onClick={() => {
                                        setCodigoSugeridoCrear(codigoNoRegistradoEscaneado);
                                        setCodigoNoRegistradoEscaneado(null);
                                        setModalGuardarAbierto(true);
                                    }}
                                >
                                    Registrar bien
                                </SigiButton>
                            )}
                        </div>
                    </SigiAlert>
                )}

                <section aria-label="Apartados de Bienes Patrimoniales" className="flex flex-wrap justify-center gap-4 sm:gap-5">
                    {apartadosVisibles.map((item) => (
                        <div key={item.clave} className="w-[calc(50%-8px)] sm:w-[226px]">
                            <SigiHubCard title={item.titulo} href={item.href} icon={item.icono} tone={item.tono} badge={item.badge} />
                        </div>
                    ))}
                </section>
            </div>

            <ModalGuardarBien
                open={modalGuardarAbierto}
                onClose={() => setModalGuardarAbierto(false)}
                bienEditar={null}
                codigoSugerido={codigoSugeridoCrear}
                ubicaciones={ubicacionesActivas}
                fechaSugeridaHoy={fechaSugeridaHoy}
            />

            <ModalHistorialBien
                open={modalHistorialAbierto}
                onClose={() => setModalHistorialAbierto(false)}
                ficha={fichaHistorial}
                cargando={cargandoHistorial}
            />
        </SigiLayout>
    );
}
