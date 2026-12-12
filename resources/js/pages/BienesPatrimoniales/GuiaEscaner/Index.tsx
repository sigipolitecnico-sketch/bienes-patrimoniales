import { ModuloClave, SigiAlert, SigiButton, SigiCodeBadge, SigiInput, SigiLayout, SigiPageHeader } from '@/components/sigi';
import { SeccionGuiaEscaner } from '@/modules/BienesPatrimoniales/types/bienes';
import { Link } from '@inertiajs/react';
import { BookOpen, CheckCircle2, Download, Printer, ScanBarcode, X } from 'lucide-react';
import { useMemo, useState } from 'react';

interface GuiaEscanerProps {
    moduloActual: ModuloClave;
    secciones: SeccionGuiaEscaner[];
}

export default function GuiaEscanerIndex({ moduloActual, secciones }: GuiaEscanerProps) {
    const [buscar, setBuscar] = useState('');
    const [seccionActiva, setSeccionActiva] = useState<string>('todas');

    const seccionesFiltradas = useMemo(() => {
        const q = buscar.trim().toLowerCase();

        return secciones
            .filter((sec) => seccionActiva === 'todas' || sec.clave === seccionActiva)
            .map((sec) => {
                if (!q) {
                    return sec;
                }
                const coincideSeccion = sec.titulo.toLowerCase().includes(q) || sec.resumen.toLowerCase().includes(q);
                if (coincideSeccion) {
                    return sec;
                }

                const subgrupos = sec.subgrupos
                    .map((sub) => {
                        const coincideSub = sub.titulo.toLowerCase().includes(q) || (sub.instruccion ?? '').toLowerCase().includes(q);
                        if (coincideSub) {
                            return sub;
                        }
                        const codigos = sub.codigos.filter((c) => c.titulo.toLowerCase().includes(q) || c.descripcion.toLowerCase().includes(q));
                        return { ...sub, codigos };
                    })
                    .filter((sub) => sub.codigos.length > 0);

                return { ...sec, subgrupos };
            })
            .filter((sec) => sec.subgrupos.length > 0);
    }, [secciones, buscar, seccionActiva]);

    return (
        <SigiLayout title="Guía del Escáner · Bienes" moduloActual={moduloActual} esModuloAnual={false}>
            <div className="space-y-6 print:hidden">
                <SigiPageHeader
                    backHref={route('bienes.index')}
                    backLabel="Inicio de Bienes"
                    icon={BookOpen}
                    title="Guía del Escáner"
                    actions={
                        <>
                            <Link href={route('bienes.escaner.index', { modo: 'verificar' })}>
                                <SigiButton variant="secondary" icon={ScanBarcode}>
                                    Probar escáner
                                </SigiButton>
                            </Link>
                            <a href={route('bienes.escaner.guia.pdf')}>
                                <SigiButton variant="secondary" icon={Download}>
                                    Manual PDF A4
                                </SigiButton>
                            </a>
                            <SigiButton variant="primary" icon={Printer} onClick={() => window.print()}>
                                Imprimir guía
                            </SigiButton>
                        </>
                    }
                />

                <SigiAlert
                    tone="info"
                    icon={CheckCircle2}
                    title="Ajustes recomendados para trabajar en el sistema (valores predeterminados marcados con **)"
                >
                    Mantenga el escáner en <strong>** Modo USB HID</strong> (o <strong>ID de Bluetooth HID</strong> en celular/tablet), terminador{' '}
                    <strong>** Ingresa / Enter</strong>, idioma <strong>España</strong> (para guiones directos en Windows en español) y{' '}
                    <strong>** Modo normal</strong> en vivo. Si algún ajuste accidental impide leer, escanee{' '}
                    <strong>Restablecimiento de fábrica</strong> en la sección 5 y vuelva a probar en <strong>Modo Escáner</strong>.
                </SigiAlert>

                {/* Barra de busqueda y filtro rapido por seccion */}
                <div className="border-line bg-surface space-y-3 rounded-[4px] border p-4">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div className="flex-1">
                            <SigiInput
                                label="Buscar ajuste o comando del escáner"
                                value={buscar}
                                onChange={(e) => setBuscar(e.target.value)}
                                placeholder="Ej. Emparejamiento, Bluetooth, España, Enter, Sonido, Reposo, Fábrica..."
                            />
                        </div>
                        {(buscar !== '' || seccionActiva !== 'todas') && (
                            <SigiButton
                                variant="ghost"
                                icon={X}
                                onClick={() => {
                                    setBuscar('');
                                    setSeccionActiva('todas');
                                }}
                            >
                                Mostrar toda la guía
                            </SigiButton>
                        )}
                    </div>

                    <div className="flex flex-wrap gap-1.5 pt-1">
                        <button
                            type="button"
                            onClick={() => setSeccionActiva('todas')}
                            className={`rounded-[4px] border px-3 py-1.5 text-[13px] font-medium transition-colors ${
                                seccionActiva === 'todas' ? 'border-wine bg-tint text-wine' : 'border-line bg-page text-mute hover:text-ink'
                            }`}
                        >
                            Todas las secciones (5)
                        </button>
                        {secciones.map((sec) => (
                            <button
                                key={sec.clave}
                                type="button"
                                onClick={() => setSeccionActiva(sec.clave)}
                                className={`rounded-[4px] border px-3 py-1.5 text-[13px] font-medium transition-colors ${
                                    seccionActiva === sec.clave ? 'border-wine bg-tint text-wine' : 'border-line bg-page text-mute hover:text-ink'
                                }`}
                            >
                                {sec.numero}. {sec.titulo.split(' y ')[0]}
                            </button>
                        ))}
                    </div>
                </div>
            </div>

            {/* Encabezado exclusivo para impresion directa desde el navegador (@media print) */}
            <div className="border-line hidden border-b pb-3 print:block">
                <p className="text-mute text-[10px] tracking-wider uppercase">
                    Bienes Patrimoniales · I.E. Politécnico Rafael Santiago Loayza Guevara
                </p>
                <h1 className="text-ink text-[20px] font-semibold tracking-tight">
                    Manual Oficial de Configuración del Escáner 2D Inalámbrico (D0580 / HBAPOS)
                </h1>
                <p className="text-mute text-[11px]">
                    Los códigos marcados con ** indican el ajuste predeterminado de fábrica. Recomendado: Modo USB HID / Bluetooth HID, Terminador
                    Enter, Idioma España y Modo normal.
                </p>
            </div>

            {seccionesFiltradas.length === 0 ? (
                <SigiAlert tone="pendiente" icon={BookOpen} title="Sin coincidencias en el manual">
                    No se encontraron códigos de configuración con el texto «{buscar}». Limpie la búsqueda para ver las 5 secciones completas.
                </SigiAlert>
            ) : (
                <div className="space-y-7 print:space-y-5">
                    {seccionesFiltradas.map((seccion) => (
                        <section key={seccion.clave} className="border-line bg-surface space-y-5 rounded-[4px] border p-5 sm:p-6 print:p-4">
                            <header className="border-line space-y-1 border-b pb-4">
                                <p className="text-wine text-[12px] font-medium tracking-wide uppercase">Sección {seccion.numero} de 5</p>
                                <h2 className="text-ink text-[18px] leading-tight font-semibold tracking-tight print:text-[16px]">
                                    {seccion.titulo}
                                </h2>
                                <p className="text-mute text-[13px]">{seccion.resumen}</p>
                            </header>

                            <div className="space-y-6">
                                {seccion.subgrupos.map((subgrupo) => (
                                    <div key={subgrupo.clave} className="space-y-3">
                                        <div className="space-y-1.5">
                                            <h3 className="text-ink text-[15px] font-semibold">{subgrupo.titulo}</h3>
                                            {subgrupo.instruccion && <p className="text-mute text-[13px]">{subgrupo.instruccion}</p>}

                                            {subgrupo.pasos && subgrupo.pasos.length > 0 && (
                                                <ol className="border-line bg-page text-ink list-decimal space-y-1 rounded-[4px] border py-3 pr-4 pl-8 text-[13px]">
                                                    {subgrupo.pasos.map((paso, idx) => (
                                                        <li key={idx}>{paso}</li>
                                                    ))}
                                                </ol>
                                            )}

                                            {subgrupo.notas_numeradas && subgrupo.notas_numeradas.length > 0 && (
                                                <ol className="border-line bg-page text-ink list-decimal space-y-1.5 rounded-[4px] border py-3 pr-4 pl-8 text-[13px]">
                                                    {subgrupo.notas_numeradas.map((nota, idx) => (
                                                        <li key={idx}>{nota}</li>
                                                    ))}
                                                </ol>
                                            )}
                                        </div>

                                        <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3 print:grid-cols-3 print:gap-2.5">
                                            {subgrupo.codigos.map((cod) => (
                                                <article
                                                    key={cod.clave}
                                                    className={`flex break-inside-avoid flex-col items-center justify-between rounded-[4px] border p-4 text-center print:p-3 ${
                                                        cod.recomendado_sigi ? 'border-wine bg-page' : 'border-line bg-page'
                                                    }`}
                                                >
                                                    <div className="flex min-h-[22px] flex-wrap items-center justify-center gap-1.5">
                                                        {cod.etiqueta_paso && <SigiCodeBadge>{cod.etiqueta_paso}</SigiCodeBadge>}
                                                        {cod.recomendado_sigi && (
                                                            <span className="border-wine text-wine rounded-[3px] border px-1.5 py-0.5 text-[11px] font-medium">
                                                                Recomendado
                                                            </span>
                                                        )}
                                                        {cod.es_predeterminado && !cod.recomendado_sigi && (
                                                            <span className="border-line text-mute rounded-[3px] border px-1.5 py-0.5 text-[11px]">
                                                                ** Predeterminado
                                                            </span>
                                                        )}
                                                    </div>

                                                    {/* Recuadro blanco puro (bg-wine-ink) para lectura optica impecable incluso en Modo Oscuro */}
                                                    <div className="border-line bg-wine-ink my-3 rounded-[4px] border p-2.5">
                                                        <img
                                                            src={cod.imagen_url}
                                                            alt={cod.titulo}
                                                            className="mx-auto h-28 w-28 object-contain print:h-24 print:w-24"
                                                        />
                                                    </div>

                                                    <div className="space-y-1">
                                                        <p className="text-ink text-[13.5px] font-semibold">{cod.titulo}</p>
                                                        <p className="text-mute text-[12px] leading-snug">{cod.descripcion}</p>
                                                    </div>
                                                </article>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </section>
                    ))}
                </div>
            )}
        </SigiLayout>
    );
}
