import {
    ModuloClave,
    SigiAlert,
    SigiButton,
    SigiCodeBadge,
    SigiEmptyRow,
    SigiHubCard,
    SigiInput,
    SigiLayout,
    SigiMetricRow,
    SigiPageHeader,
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
import { BarraCapturaCodigo } from '@/modules/BienesPatrimoniales/components/BarraCapturaCodigo';
import { EstadoConexionEscaner } from '@/modules/BienesPatrimoniales/components/EstadoConexionEscaner';
import { ModalBajaReactivacionBien, ModoEstadoBienModal } from '@/modules/BienesPatrimoniales/components/ModalBajaReactivacionBien';
import { ModalGuardarBien } from '@/modules/BienesPatrimoniales/components/ModalGuardarBien';
import { LecturaEscanerHid, leerEstadoSesionEscaner, reiniciarEstadoSesionEscaner } from '@/modules/BienesPatrimoniales/hooks/use-escaner-hid';
import {
    BienFichaCompleta,
    CATALOGO_ESTADOS_BIEN,
    EstadoBien,
    EtiquetaPruebaEscaner,
    formatearEstadoBien,
    tonoEstadoBien,
    UbicacionOpcion,
} from '@/modules/BienesPatrimoniales/types/bienes';
import { Link, usePage } from '@inertiajs/react';
import {
    Activity,
    AlertCircle,
    Archive,
    BookOpen,
    CheckCircle2,
    FileSpreadsheet,
    FileText,
    ListChecks,
    Plus,
    Printer,
    Radio,
    RotateCcw,
    Save,
    ScanBarcode,
    Trash2,
} from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';

type SubvistaEscaner = 'menu' | 'verificar' | 'consulta' | 'acumulado';

interface EscanerIndexProps {
    moduloActual: ModuloClave;
    modoInicial: 'verificar' | 'consulta' | 'acumulado' | null;
    codigoInicial: string | null;
    bienInicial: BienFichaCompleta | null;
    ubicacionesActivas: UbicacionOpcion[];
    fechaSugeridaHoy: string;
    etiquetasPrueba: EtiquetaPruebaEscaner[];
}

interface ItemEscaneadoAcumulado {
    codigoLeido: string;
    hora: string;
    bien: BienFichaCompleta | null;
}

interface RegistroPruebaEscaner {
    id: number;
    lectura: LecturaEscanerHid;
    esCodigoDiagnosticoSigi: boolean;
    bienEncontrado: BienFichaCompleta | null;
}

export default function EscanerIndex({
    moduloActual,
    modoInicial,
    codigoInicial,
    bienInicial,
    ubicacionesActivas,
    fechaSugeridaHoy,
    etiquetasPrueba,
}: EscanerIndexProps) {
    const { can } = useSigiPermisos();

    const [estadoSesion, setEstadoSesion] = useState(() => leerEstadoSesionEscaner());
    const [subvista, setSubvista] = useState<SubvistaEscaner>(() => {
        if (modoInicial) {
            return modoInicial;
        }
        if (codigoInicial) {
            return 'consulta';
        }
        return 'menu';
    });

    const [consultando, setConsultando] = useState(false);
    const [historialPruebas, setHistorialPruebas] = useState<RegistroPruebaEscaner[]>([]);

    const [ultimoCodigoBuscado, setUltimoCodigoBuscado] = useState<string | null>(codigoInicial);
    const [fichaActual, setFichaActual] = useState<BienFichaCompleta | null>(bienInicial);
    const [estadoRapido, setEstadoRapido] = useState<EstadoBien>((bienInicial?.estado ?? 'B') as EstadoBien);
    const [ubicacionRapida, setUbicacionRapida] = useState<string>(bienInicial?.ubicacion_id ? String(bienInicial.ubicacion_id) : '');
    const [motivoRapido, setMotivoRapido] = useState('');
    const [guardandoRapido, setGuardandoRapido] = useState(false);
    const [avisoRapido, setAvisoRapido] = useState<string | null>(null);

    const [acumulados, setAcumulados] = useState<ItemEscaneadoAcumulado[]>(() =>
        bienInicial ? [{ codigoLeido: bienInicial.codigo_unico, hora: new Date().toLocaleTimeString(), bien: bienInicial }] : [],
    );
    const [ubicacionComparativa, setUbicacionComparativa] = useState<string>('');

    const [modalCrearAbierto, setModalCrearAbierto] = useState(false);
    const [modoEstado, setModoEstado] = useState<ModoEstadoBienModal | null>(null);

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
        const actualizar = () => setEstadoSesion(leerEstadoSesionEscaner());
        window.addEventListener('sigi:escaner-hid-actualizado', actualizar);
        return () => window.removeEventListener('sigi:escaner-hid-actualizado', actualizar);
    }, []);

    const sincronizarFormularioRapido = (ficha: BienFichaCompleta | null) => {
        setFichaActual(ficha);
        if (ficha) {
            setEstadoRapido((ficha.estado ?? 'B') as EstadoBien);
            setUbicacionRapida(ficha.ubicacion_id ? String(ficha.ubicacion_id) : '');
            setMotivoRapido('');
        }
    };

    const manejarCaptura = async (codigo: string, telemetria?: LecturaEscanerHid) => {
        setConsultando(true);
        setAvisoRapido(null);

        const telemetriaEfectiva: LecturaEscanerHid = telemetria ?? {
            codigoCrudo: codigo,
            codigoNormalizado: codigo,
            normalizoGuion: false,
            caracteres: codigo.length,
            duracionMs: 0,
            msPorTecla: 0,
            terminador: 'Manual / Cámara',
            esRafagaHid: false,
            hora: new Date().toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
        };

        const esDiagnostico = codigo.toUpperCase() === 'SIGI-TEST-OK';

        try {
            let bienHallado: BienFichaCompleta | null = null;

            if (!esDiagnostico) {
                const resp = await sigiFetch(route('bienes.escaner.consultar', { codigo }));
                if (resp.ok) {
                    const data = (await resp.json()) as {
                        encontrado: boolean;
                        codigo_buscado: string;
                        bien: BienFichaCompleta | null;
                    };
                    bienHallado = data.bien;
                }
            }

            setEstadoSesion(leerEstadoSesionEscaner());

            setHistorialPruebas((prev) => [
                {
                    id: Date.now() + Math.random(),
                    lectura: telemetriaEfectiva,
                    esCodigoDiagnosticoSigi: esDiagnostico,
                    bienEncontrado: bienHallado,
                },
                ...prev.slice(0, 9),
            ]);

            if (!esDiagnostico) {
                setUltimoCodigoBuscado(codigo);
                sincronizarFormularioRapido(bienHallado);

                const clave = (bienHallado?.codigo_unico ?? codigo).toLowerCase();
                setAcumulados((prev) => {
                    const filtrado = prev.filter((it) => (it.bien?.codigo_unico ?? it.codigoLeido).toLowerCase() !== clave);
                    return [
                        {
                            codigoLeido: bienHallado?.codigo_unico ?? codigo,
                            hora: telemetriaEfectiva.hora,
                            bien: bienHallado,
                        },
                        ...filtrado,
                    ];
                });
            }
        } finally {
            setConsultando(false);
        }
    };

    const guardarEdicionRapida = async (e: FormEvent) => {
        e.preventDefault();
        if (!fichaActual) {
            return;
        }
        setGuardandoRapido(true);
        setAvisoRapido(null);

        try {
            const resp = await sigiFetch(route('bienes.escaner.rapida', fichaActual.id), {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    estado: estadoRapido,
                    ubicacion_id: ubicacionRapida === '' ? fichaActual.ubicacion_id : Number(ubicacionRapida),
                    motivo: motivoRapido.trim() || null,
                }),
            });

            if (resp.ok) {
                const payload = (await resp.json()) as { mensaje: string; bien: BienFichaCompleta };
                sincronizarFormularioRapido(payload.bien);
                setAcumulados((prev) => prev.map((it) => (it.bien?.id === payload.bien.id ? { ...it, bien: payload.bien } : it)));
                setAvisoRapido(payload.mensaje);
            }
        } finally {
            setGuardandoRapido(false);
        }
    };

    const recargarFichaActual = async () => {
        if (!ultimoCodigoBuscado) {
            return;
        }
        await manejarCaptura(ultimoCodigoBuscado);
    };

    const reiniciarPrueba = () => {
        setEstadoSesion(reiniciarEstadoSesionEscaner());
        setHistorialPruebas([]);
    };

    const bienesRegistradosEnLote = useMemo(() => acumulados.map((a) => a.bien).filter((b): b is BienFichaCompleta => b !== null), [acumulados]);

    const resumenAcumulado = useMemo(() => {
        const conBien = acumulados.filter((a) => a.bien !== null);
        const activos = conBien.filter((a) => !a.bien!.en_baja);
        return {
            total: acumulados.length,
            noRegistrados: acumulados.length - conBien.length,
            deBaja: conBien.length - activos.length,
            enLugar: activos.filter((a) => String(a.bien!.ubicacion_id) === ubicacionComparativa).length,
            fueraDeLugar: activos.filter((a) => String(a.bien!.ubicacion_id) !== ubicacionComparativa).length,
        };
    }, [acumulados, ubicacionComparativa]);

    const codigosCsv = useMemo(() => acumulados.map((a) => a.codigoLeido).join(','), [acumulados]);
    const csrfToken = (usePage().props as { csrf_token?: string }).csrf_token ?? '';
    const ultimaLectura = estadoSesion.ultimaLectura;

    const migaSubvista =
        subvista === 'verificar'
            ? { label: 'Verificar Escáner (Probar)', onBackToSection: () => setSubvista('menu') }
            : subvista === 'consulta'
              ? { label: 'Consulta / Edición Rápida', onBackToSection: () => setSubvista('menu') }
              : subvista === 'acumulado'
                ? { label: 'Lista Acumulada', onBackToSection: () => setSubvista('menu') }
                : null;

    return (
        <SigiLayout title="Escáner" moduloActual={moduloActual} esModuloAnual={false} subBreadcrumb={migaSubvista}>
            {/* MENU INTERMEDIO LIMPIO CON 3 TARJETAS CENTRADAS */}
            {subvista === 'menu' ? (
                <div className="mx-auto w-full max-w-[980px] space-y-7 py-2">
                    <SigiPageHeader
                        backHref={route('bienes.index')}
                        backLabel="Bienes Patrimoniales"
                        title="Escáner"
                        actions={
                            <Link href={route('bienes.escaner.guia')}>
                                <SigiButton variant="secondary" icon={BookOpen}>
                                    Guía del Escáner
                                </SigiButton>
                            </Link>
                        }
                    />

                    <section aria-label="Subvistas de Escáner" className="flex flex-wrap justify-center gap-4 sm:gap-5">
                        <div className="w-[calc(50%-8px)] sm:w-[226px]">
                            <SigiHubCard
                                title="Verificar Escáner (Probar)"
                                icon={Activity}
                                tone="info"
                                badge={estadoSesion.conectado ? 'OK' : undefined}
                                onClick={() => setSubvista('verificar')}
                            />
                        </div>
                        <div className="w-[calc(50%-8px)] sm:w-[226px]">
                            <SigiHubCard title="Consulta / Edición Rápida" icon={ScanBarcode} tone="wine" onClick={() => setSubvista('consulta')} />
                        </div>
                        <div className="w-[calc(50%-8px)] sm:w-[226px]">
                            <SigiHubCard
                                title="Lista Acumulada"
                                icon={ListChecks}
                                tone="ok"
                                badge={acumulados.length > 0 ? acumulados.length : undefined}
                                onClick={() => setSubvista('acumulado')}
                            />
                        </div>
                    </section>
                </div>
            ) : (
                <div className="space-y-5">
                    <SigiPageHeader
                        onBack={() => setSubvista('menu')}
                        backLabel="Escáner"
                        title={
                            subvista === 'verificar'
                                ? 'Verificar Escáner (Probar)'
                                : subvista === 'consulta'
                                  ? 'Consulta / Edición Rápida'
                                  : 'Lista Acumulada'
                        }
                        actions={
                            <Link href={route('bienes.escaner.guia')}>
                                <SigiButton variant="secondary" icon={BookOpen}>
                                    Guía del Escáner
                                </SigiButton>
                            </Link>
                        }
                    />

                    <EstadoConexionEscaner
                        estado={estadoSesion}
                        mostrarEnlaceVerificar={subvista !== 'verificar'}
                        onIrAVerificar={() => setSubvista('verificar')}
                    />

                    <BarraCapturaCodigo
                        onCapturar={(codigo, telemetria) => void manejarCaptura(codigo, telemetria)}
                        ocupado={consultando}
                        etiquetaBoton={subvista === 'verificar' ? 'Probar lectura' : subvista === 'consulta' ? 'Consultar' : 'Acumular'}
                    />

                    {avisoRapido && (
                        <SigiAlert tone="ok" icon={CheckCircle2}>
                            {avisoRapido}
                        </SigiAlert>
                    )}

                    {/* SUBVISTA 1: VERIFICAR ESCANER */}
                    {subvista === 'verificar' && (
                        <section className="space-y-6">
                            {estadoSesion.conectado && ultimaLectura ? (
                                <SigiAlert tone="ok" icon={CheckCircle2} title="Escáner conectado y funcionando correctamente">
                                    Se recibió la lectura <strong>{ultimaLectura.codigoNormalizado}</strong> a las {ultimaLectura.hora} (
                                    {ultimaLectura.caracteres} caracteres, terminador: {ultimaLectura.terminador}).
                                </SigiAlert>
                            ) : (
                                <SigiAlert tone="pendiente" icon={Radio} title="Esperando primer disparo de su escáner USB o Bluetooth">
                                    Apunte el lector a cualquiera de las etiquetas Code 128 de prueba o a un sticker físico de 12 dígitos y presione
                                    el gatillo.
                                </SigiAlert>
                            )}

                            <SigiMetricRow
                                items={[
                                    {
                                        label: 'Estado en sesión',
                                        value: estadoSesion.conectado ? 'Conectado' : 'En espera',
                                        detail: estadoSesion.conectado ? `${estadoSesion.totalLecturasSesion} lectura(s)` : 'Dispare el gatillo',
                                        tone: estadoSesion.conectado ? 'ok' : 'pendiente',
                                    },
                                    {
                                        label: 'Último código leído',
                                        value: ultimaLectura ? ultimaLectura.codigoNormalizado : '—',
                                        detail: 'Lectura recibida',
                                        tone: 'info',
                                    },
                                    {
                                        label: 'Velocidad',
                                        value: ultimaLectura ? `${ultimaLectura.duracionMs} ms` : '—',
                                        detail: ultimaLectura ? `${ultimaLectura.msPorTecla} ms/tecla` : 'Ráfaga HID',
                                    },
                                    {
                                        label: 'Terminador',
                                        value: ultimaLectura ? ultimaLectura.terminador : '—',
                                        detail: 'Enter / Tab / Sin Enter',
                                    },
                                ]}
                            />

                            <div className="border-line bg-surface space-y-4 rounded-xl border p-5">
                                <div className="border-line flex flex-col gap-2 border-b pb-3 sm:flex-row sm:items-center sm:justify-between">
                                    <h2 className="text-ink text-[16px] font-semibold">Etiquetas Code 128 de prueba inmediata</h2>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <SigiButton variant="secondary" icon={Printer} onClick={() => window.print()}>
                                            Imprimir prueba
                                        </SigiButton>
                                        {estadoSesion.conectado && (
                                            <SigiButton variant="ghost" icon={RotateCcw} onClick={reiniciarPrueba}>
                                                Reiniciar
                                            </SigiButton>
                                        )}
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    {etiquetasPrueba.map((et) => (
                                        <div
                                            key={et.codigo_unico}
                                            className="border-line bg-page flex flex-col items-center justify-between rounded-xl border border-dashed p-4 text-center"
                                        >
                                            <span className="text-mute text-[11px] font-medium tracking-wide uppercase">
                                                {et.es_diagnostico ? 'Diagnóstico del escáner' : 'Bien del Catálogo'}
                                            </span>
                                            <div className="my-3 rounded-md bg-white px-4 py-2.5">
                                                <img
                                                    src={et.barcode_data_uri}
                                                    alt={et.codigo_unico}
                                                    className="mx-auto h-11 max-w-full object-contain"
                                                />
                                            </div>
                                            <SigiCodeBadge>{et.codigo_unico}</SigiCodeBadge>
                                            <p className="text-mute mt-1.5 text-[12px]">{et.descripcion}</p>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            <div className="space-y-3">
                                <div className="flex items-center justify-between">
                                    <h2 className="text-ink text-[16px] font-semibold">Disparos recibidos ({historialPruebas.length})</h2>
                                    {estadoSesion.conectado && (
                                        <SigiButton variant="primary" icon={ScanBarcode} onClick={() => setSubvista('consulta')}>
                                            Ir a Consulta Rápida
                                        </SigiButton>
                                    )}
                                </div>

                                <SigiTable>
                                    <SigiThead>
                                        <tr>
                                            <SigiTh>Hora</SigiTh>
                                            <SigiTh>Código leído</SigiTh>
                                            <SigiTh>Velocidad</SigiTh>
                                            <SigiTh>Terminador</SigiTh>
                                            <SigiTh>Resultado</SigiTh>
                                        </tr>
                                    </SigiThead>
                                    <tbody>
                                        {historialPruebas.length === 0 ? (
                                            <SigiEmptyRow colSpan={5}>
                                                Presione el gatillo del escáner frente a cualquier código de barras.
                                            </SigiEmptyRow>
                                        ) : (
                                            historialPruebas.map((item) => (
                                                <tr key={item.id} className="hover:bg-tint/50">
                                                    <SigiTd className="text-mute font-mono text-[12px]">{item.lectura.hora}</SigiTd>
                                                    <SigiTd>
                                                        <SigiCodeBadge>{item.lectura.codigoNormalizado}</SigiCodeBadge>
                                                    </SigiTd>
                                                    <SigiTd className="text-[13px]">
                                                        {item.lectura.esRafagaHid ? `HID (${item.lectura.duracionMs} ms)` : 'Manual / Cámara'}
                                                    </SigiTd>
                                                    <SigiTd className="text-mute text-[13px]">{item.lectura.terminador}</SigiTd>
                                                    <SigiTd>
                                                        {item.esCodigoDiagnosticoSigi ? (
                                                            <SigiStatusText tone="normal">Diagnóstico OK</SigiStatusText>
                                                        ) : item.bienEncontrado ? (
                                                            <SigiStatusText tone="normal">{item.bienEncontrado.descripcion}</SigiStatusText>
                                                        ) : (
                                                            <SigiStatusText tone="pendiente">Código externo no registrado</SigiStatusText>
                                                        )}
                                                    </SigiTd>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </SigiTable>
                            </div>
                        </section>
                    )}

                    {/* SUBVISTA 2: CONSULTA / EDICION RAPIDA */}
                    {subvista === 'consulta' && (
                        <section className="space-y-4">
                            {!ultimoCodigoBuscado ? (
                                <div className="border-line bg-surface text-mute rounded-xl border px-6 py-10 text-center text-[14px]">
                                    Escanee cualquier sticker Code 128 de 12 dígitos para abrir y actualizar su estado o ubicación al instante.
                                </div>
                            ) : !fichaActual ? (
                                <div className="border-line bg-surface space-y-4 rounded-xl border p-5">
                                    <SigiAlert tone="pendiente" icon={AlertCircle} title={`Código '${ultimoCodigoBuscado}' no registrado`}>
                                        El código fue leído correctamente pero aún no existe en el catálogo institucional.
                                    </SigiAlert>
                                    {can('bienes.crear') && (
                                        <SigiButton variant="primary" icon={Plus} onClick={() => setModalCrearAbierto(true)}>
                                            Registrar bien con código {ultimoCodigoBuscado}
                                        </SigiButton>
                                    )}
                                </div>
                            ) : (
                                <div className="border-line bg-surface space-y-5 rounded-xl border p-5 sm:p-6">
                                    <div className="border-line flex flex-col gap-3 border-b pb-4 sm:flex-row sm:items-start sm:justify-between">
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <SigiCodeBadge>
                                                    {fichaActual.codigo_patrimonial}-{fichaActual.correlativo}
                                                </SigiCodeBadge>
                                                {fichaActual.codigo_margesi && (
                                                    <SigiCodeBadge className="text-mute">Margesí: {fichaActual.codigo_margesi}</SigiCodeBadge>
                                                )}
                                                <SigiStatusText tone={tonoEstadoBien(fichaActual.estado, false)}>
                                                    {formatearEstadoBien(fichaActual.estado)}
                                                </SigiStatusText>
                                                {fichaActual.en_baja && <SigiStatusText tone="deuda">Baja · {fichaActual.doc_baja}</SigiStatusText>}
                                            </div>
                                            <h2 className="text-ink text-[19px] font-semibold">{fichaActual.descripcion}</h2>
                                            <p className="text-mute text-[13px]">
                                                {[
                                                    fichaActual.marca,
                                                    fichaActual.modelo,
                                                    fichaActual.color,
                                                    fichaActual.serie ? `Serie: ${fichaActual.serie}` : null,
                                                    fichaActual.fecha_registro_legible ? `Registro: ${fichaActual.fecha_registro_legible}` : null,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ') || 'Sin detalles adicionales'}
                                            </p>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            {can('bienes.etiquetas') && (
                                                <Link href={route('bienes.etiquetas.imprimir', { ids: fichaActual.id })}>
                                                    <SigiButton variant="secondary" icon={Printer}>
                                                        Etiqueta
                                                    </SigiButton>
                                                </Link>
                                            )}
                                            {fichaActual.en_baja
                                                ? can('bienes.reactivar') && (
                                                      <SigiButton
                                                          variant="primary"
                                                          icon={RotateCcw}
                                                          onClick={() => setModoEstado({ tipo: 'reactivar', bien: fichaActual })}
                                                      >
                                                          Reactivar
                                                      </SigiButton>
                                                  )
                                                : can('bienes.baja') && (
                                                      <SigiButton
                                                          variant="danger"
                                                          icon={Archive}
                                                          onClick={() =>
                                                              setModoEstado({
                                                                  tipo: 'baja_individual',
                                                                  bien: fichaActual,
                                                              })
                                                          }
                                                      >
                                                          Dar de baja
                                                      </SigiButton>
                                                  )}
                                        </div>
                                    </div>

                                    {can('bienes.editar') && (
                                        <form onSubmit={(e) => void guardarEdicionRapida(e)} className="space-y-4">
                                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                                <SigiSelect
                                                    label="Estado"
                                                    value={estadoRapido}
                                                    onChange={(e) => setEstadoRapido(e.target.value as EstadoBien)}
                                                    options={CATALOGO_ESTADOS_BIEN.map((opt) => ({
                                                        value: opt.value,
                                                        label: opt.label,
                                                    }))}
                                                />
                                                <SigiSearchableSelect
                                                    label="Ubicación"
                                                    options={opcionesAmbientes}
                                                    value={ubicacionRapida}
                                                    onChange={setUbicacionRapida}
                                                />
                                                <SigiInput
                                                    label="Nota opcional"
                                                    value={motivoRapido}
                                                    onChange={(e) => setMotivoRapido(e.target.value)}
                                                    placeholder="Opcional..."
                                                />
                                            </div>
                                            <div className="flex justify-end">
                                                <SigiButton type="submit" variant="primary" icon={Save} loading={guardandoRapido}>
                                                    Guardar cambio rápido
                                                </SigiButton>
                                            </div>
                                        </form>
                                    )}
                                </div>
                            )}
                        </section>
                    )}

                    {/* SUBVISTA 3: LISTA ACUMULADA */}
                    {subvista === 'acumulado' && (
                        <section className="space-y-4">
                            <div className="border-line bg-surface flex flex-col gap-3 rounded-xl border p-4 lg:flex-row lg:items-end lg:justify-between">
                                <div className="flex-1 sm:max-w-sm">
                                    <SigiSearchableSelect
                                        label="Ambiente que está revisando"
                                        options={opcionesAmbientes}
                                        value={ubicacionComparativa}
                                        allowEmpty
                                        emptyOptionLabel="Ninguno (solo lista lo escaneado)"
                                        onChange={setUbicacionComparativa}
                                    />
                                    <p className="text-mute mt-1.5 text-[12px]">
                                        {ubicacionComparativa
                                            ? 'El comparativo Excel/PDF agrega los bienes de este ambiente que NO se escanearon (faltantes).'
                                            : 'Elija el ambiente para saber qué falta y qué está fuera de lugar.'}
                                    </p>
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    {can('bienes.exportar') && acumulados.length > 0 && (
                                        <>
                                            {/* POST: con miles de códigos escaneados la dirección (GET) se vuelve demasiado larga y falla */}
                                            <form method="POST" action={route('bienes.escaner.comparativo.excel')}>
                                                <input type="hidden" name="_token" value={csrfToken} />
                                                <input type="hidden" name="codigos" value={codigosCsv} />
                                                {ubicacionComparativa && <input type="hidden" name="ubicacion_id" value={ubicacionComparativa} />}
                                                <SigiButton type="submit" variant="secondary" icon={FileSpreadsheet}>
                                                    Comparativo Excel
                                                </SigiButton>
                                            </form>
                                            <form method="POST" action={route('bienes.escaner.comparativo.pdf')}>
                                                <input type="hidden" name="_token" value={csrfToken} />
                                                <input type="hidden" name="codigos" value={codigosCsv} />
                                                {ubicacionComparativa && <input type="hidden" name="ubicacion_id" value={ubicacionComparativa} />}
                                                <SigiButton type="submit" variant="secondary" icon={FileText}>
                                                    Comparativo PDF
                                                </SigiButton>
                                            </form>
                                        </>
                                    )}
                                    {can('bienes.etiquetas') && bienesRegistradosEnLote.length > 0 && (
                                        <Link
                                            href={route('bienes.etiquetas.imprimir', {
                                                ids: bienesRegistradosEnLote.map((b) => b.id).join(','),
                                            })}
                                        >
                                            <SigiButton variant="secondary" icon={Printer}>
                                                Etiquetas ({bienesRegistradosEnLote.length})
                                            </SigiButton>
                                        </Link>
                                    )}
                                    {can('bienes.baja') && bienesRegistradosEnLote.length > 0 && (
                                        <SigiButton
                                            variant="danger"
                                            icon={Archive}
                                            onClick={() => setModoEstado({ tipo: 'baja_lote', bienes: bienesRegistradosEnLote })}
                                        >
                                            Baja en lote ({bienesRegistradosEnLote.length})
                                        </SigiButton>
                                    )}
                                    {acumulados.length > 0 && (
                                        <SigiButton variant="ghost" icon={Trash2} onClick={() => setAcumulados([])}>
                                            Vaciar lista
                                        </SigiButton>
                                    )}
                                </div>
                            </div>

                            {acumulados.length > 0 && (
                                <div className="flex flex-wrap gap-x-5 gap-y-1 text-[13px]">
                                    <span className="text-mute">
                                        Escaneados: <strong className="text-ink">{resumenAcumulado.total}</strong>
                                    </span>
                                    {ubicacionComparativa && (
                                        <>
                                            <span className="text-mute">
                                                En su lugar: <strong className="text-ok">{resumenAcumulado.enLugar}</strong>
                                            </span>
                                            <span className="text-mute">
                                                Fuera de lugar: <strong className="text-pend">{resumenAcumulado.fueraDeLugar}</strong>
                                            </span>
                                        </>
                                    )}
                                    <span className="text-mute">
                                        No registrados: <strong className="text-pend">{resumenAcumulado.noRegistrados}</strong>
                                    </span>
                                    <span className="text-mute">
                                        Dados de baja: <strong className="text-debt">{resumenAcumulado.deBaja}</strong>
                                    </span>
                                </div>
                            )}

                            <SigiTable>
                                <SigiThead>
                                    <tr>
                                        <SigiTh>Hora</SigiTh>
                                        <SigiTh>Código leído</SigiTh>
                                        <SigiTh>Descripción</SigiTh>
                                        <SigiTh>Ubicación registrada</SigiTh>
                                        <SigiTh>Estado</SigiTh>
                                        <SigiTh>Resultado</SigiTh>
                                        <SigiTh className="text-right">Quitar</SigiTh>
                                    </tr>
                                </SigiThead>
                                <tbody>
                                    {acumulados.length === 0 ? (
                                        <SigiEmptyRow colSpan={7}>
                                            Aún no hay lecturas acumuladas. Dispare el escáner repetidamente para armar el lote.
                                        </SigiEmptyRow>
                                    ) : (
                                        acumulados.map((item) => (
                                            <tr key={item.codigoLeido} className="hover:bg-tint/50">
                                                <SigiTd className="text-mute font-mono text-[12px]">{item.hora}</SigiTd>
                                                <SigiTd>
                                                    <SigiCodeBadge>{item.codigoLeido}</SigiCodeBadge>
                                                </SigiTd>
                                                <SigiTd>
                                                    {item.bien ? (
                                                        <span className="text-ink font-medium">{item.bien.descripcion}</span>
                                                    ) : (
                                                        <SigiStatusText tone="pendiente">Código no registrado</SigiStatusText>
                                                    )}
                                                </SigiTd>
                                                <SigiTd>{item.bien?.ubicacion_nombre ?? '—'}</SigiTd>
                                                <SigiTd>
                                                    {item.bien ? (
                                                        <SigiStatusText tone={tonoEstadoBien(item.bien.estado, item.bien.en_baja)}>
                                                            {item.bien.en_baja ? 'En baja' : formatearEstadoBien(item.bien.estado)}
                                                        </SigiStatusText>
                                                    ) : (
                                                        '—'
                                                    )}
                                                </SigiTd>
                                                <SigiTd className="text-[12.5px]">
                                                    {!item.bien ? (
                                                        <SigiStatusText tone="pendiente">No registrado</SigiStatusText>
                                                    ) : item.bien.en_baja ? (
                                                        <SigiStatusText tone="deuda">De baja, sigue aquí</SigiStatusText>
                                                    ) : !ubicacionComparativa ? (
                                                        <span className="text-mute">—</span>
                                                    ) : String(item.bien.ubicacion_id) === ubicacionComparativa ? (
                                                        <SigiStatusText tone="normal">En su lugar</SigiStatusText>
                                                    ) : (
                                                        <SigiStatusText tone="pendiente">Fuera de lugar</SigiStatusText>
                                                    )}
                                                </SigiTd>
                                                <SigiTd className="text-right">
                                                    <SigiButton
                                                        variant="ghost"
                                                        onClick={() =>
                                                            setAcumulados((prev) => prev.filter((x) => x.codigoLeido !== item.codigoLeido))
                                                        }
                                                    >
                                                        Quitar
                                                    </SigiButton>
                                                </SigiTd>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </SigiTable>
                        </section>
                    )}
                </div>
            )}

            <ModalGuardarBien
                open={modalCrearAbierto}
                onClose={() => setModalCrearAbierto(false)}
                bienEditar={null}
                codigoSugerido={ultimoCodigoBuscado}
                ubicaciones={ubicacionesActivas}
                fechaSugeridaHoy={fechaSugeridaHoy}
                onGuardado={() => void recargarFichaActual()}
            />

            <ModalBajaReactivacionBien
                modo={modoEstado}
                onClose={() => setModoEstado(null)}
                fechaSugeridaHoy={fechaSugeridaHoy}
                ubicaciones={ubicacionesActivas}
                onCompletado={() => void recargarFichaActual()}
            />
        </SigiLayout>
    );
}
