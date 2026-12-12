import { useAppearance } from '@/hooks/use-appearance';
import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    ClipboardCheck,
    FileSpreadsheet,
    LayoutGrid,
    LucideIcon,
    MapPin,
    Menu,
    Moon,
    Package,
    Printer,
    ScanBarcode,
    Sun,
} from 'lucide-react';

/** Sistema de un solo módulo: Bienes Patrimoniales (sin login, sin roles, sin año escolar). */
export type ModuloClave = 'bienes';

export interface SubItemMenu {
    clave: string;
    etiqueta: string;
    href: string;
    matchExact?: boolean;
    matchPrefixes?: string[];
    icono: LucideIcon;
    visible: boolean;
}

export interface ItemMenuModulo {
    clave: ModuloClave;
    etiqueta: string;
    href: string;
    icono: LucideIcon;
    visible: boolean;
    subItems: SubItemMenu[];
}

export function extraerPathname(hrefOrUrl: string): string {
    try {
        if (hrefOrUrl.startsWith('http://') || hrefOrUrl.startsWith('https://')) {
            return new URL(hrefOrUrl).pathname.replace(/\/+$/, '') || '/';
        }
    } catch {
        // continuar con limpieza simple
    }
    const sinQuery = hrefOrUrl.split('?')[0]?.split('#')[0] ?? '/';
    return sinQuery.replace(/\/+$/, '') || '/';
}

export function construirModulosVisibles(): ItemMenuModulo[] {
    const safeRoute = (name: string, fallback: string): string => {
        try {
            return route(name);
        } catch {
            return fallback;
        }
    };

    const sub = (clave: string, etiqueta: string, nombreRuta: string, fallback: string, icono: LucideIcon, matchExact = false): SubItemMenu => ({
        clave,
        etiqueta,
        href: safeRoute(nombreRuta, fallback),
        matchExact,
        icono,
        visible: true,
    });

    return [
        {
            clave: 'bienes',
            etiqueta: 'Bienes Patrimoniales',
            href: safeRoute('bienes.index', '/bienes'),
            icono: Package,
            visible: true,
            subItems: [
                sub('bienes-inicio', 'Inicio', 'bienes.index', '/bienes', LayoutGrid, true),
                sub('bienes-catalogo', 'Catálogo', 'bienes.catalogo', '/bienes/catalogo', Package),
                sub('bienes-escaner', 'Escáner', 'bienes.escaner.index', '/bienes/escaner', ScanBarcode, true),
                sub('bienes-inventario', 'Inventario', 'bienes.inventario.index', '/bienes/inventario', ClipboardCheck),
                sub('bienes-ubicaciones', 'Ambientes', 'bienes.ubicaciones.index', '/bienes/ubicaciones', MapPin),
                sub('bienes-etiquetas', 'Etiquetas', 'bienes.etiquetas.index', '/bienes/etiquetas', Printer),
                sub('bienes-importar', 'Importar Excel', 'bienes.importar.index', '/bienes/importar', FileSpreadsheet),
                sub('bienes-guia', 'Guía Escáner', 'bienes.escaner.guia', '/bienes/escaner/guia', BookOpen),
            ],
        },
    ];
}

export function coincidirSubItem(sub: SubItemMenu, currentPath: string): boolean {
    const subPath = extraerPathname(sub.href);
    if (sub.matchExact) {
        if (currentPath === subPath) return true;
        if (sub.matchPrefixes?.some((p) => currentPath.startsWith(p))) return true;
        return false;
    }
    return currentPath === subPath || currentPath.startsWith(`${subPath}/`);
}

export interface SigiSidebarProps {
    moduloActual?: ModuloClave;
    compacto?: boolean;
    onNavigate?: () => void;
    onToggleCollapse?: () => void;
}

export function SigiSidebar({ compacto = false, onNavigate, onToggleCollapse }: SigiSidebarProps) {
    const { appearance, toggleAppearance } = useAppearance();
    const { url } = usePage();
    const currentPath = extraerPathname(url);
    const secciones = construirModulosVisibles()[0].subItems;

    const botonTema = (conTexto: boolean) => (
        <button
            type="button"
            onClick={toggleAppearance}
            title={appearance === 'dark' ? 'Modo claro' : 'Modo oscuro'}
            aria-label={appearance === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'}
            className={`text-mute hover:bg-tint hover:text-ink flex items-center rounded-lg transition-colors ${
                conTexto ? 'w-full gap-2.5 px-2.5 py-2 text-[13px]' : 'h-10 w-10 justify-center'
            }`}
        >
            {appearance === 'dark' ? <Sun size={conTexto ? 15 : 19} strokeWidth={1.75} /> : <Moon size={conTexto ? 15 : 19} strokeWidth={1.75} />}
            {conTexto && <span>{appearance === 'dark' ? 'Modo claro' : 'Modo oscuro'}</span>}
        </button>
    );

    // ---- MODO RIEL DE ÍCONOS LIMPIOS (60px) ----
    if (compacto) {
        return (
            <aside className="bg-shell flex h-full w-[60px] shrink-0 flex-col items-center py-3 select-none">
                {onToggleCollapse && (
                    <button
                        type="button"
                        onClick={onToggleCollapse}
                        title="Desplegar menú lateral"
                        aria-label="Desplegar menú lateral"
                        className="text-ink/85 hover:bg-tint hover:text-ink flex h-10 w-10 items-center justify-center rounded-xl transition-colors"
                    >
                        <Menu size={21} strokeWidth={1.75} />
                    </button>
                )}

                <nav aria-label="Secciones" className="sigi-no-scrollbar mt-3 flex min-h-0 flex-1 flex-col items-center gap-1.5 overflow-y-auto">
                    {secciones.map((sub) => {
                        const SubIcono = sub.icono;
                        const activo = coincidirSubItem(sub, currentPath);
                        return (
                            <Link
                                key={sub.clave}
                                href={sub.href}
                                onClick={onNavigate}
                                title={sub.etiqueta}
                                aria-label={sub.etiqueta}
                                className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-colors ${
                                    activo ? 'bg-tint text-ink' : 'text-mute hover:bg-tint/70 hover:text-ink'
                                }`}
                            >
                                <SubIcono size={20} strokeWidth={1.65} />
                            </Link>
                        );
                    })}
                </nav>

                <div className="mt-auto pt-2">{botonTema(false)}</div>
            </aside>
        );
    }

    // ---- MODO EXPANDIDO (248px) ----
    return (
        <aside className="bg-shell flex h-full w-[248px] shrink-0 flex-col px-3 py-3 select-none">
            <div className="flex items-center gap-2 px-0.5">
                {onToggleCollapse && (
                    <button
                        type="button"
                        onClick={onToggleCollapse}
                        title="Contraer barra lateral"
                        aria-label="Contraer barra lateral"
                        className="text-ink/85 hover:bg-tint hover:text-ink flex h-9 w-9 shrink-0 items-center justify-center rounded-xl transition-colors"
                    >
                        <Menu size={20} strokeWidth={1.75} />
                    </button>
                )}
                <Link href={route('bienes.index')} onClick={onNavigate} className="min-w-0 flex-1 truncate">
                    <span className="text-ink text-[14.5px] font-semibold tracking-tight">Bienes Patrimoniales</span>
                </Link>
            </div>

            <nav aria-label="Secciones" className="sigi-no-scrollbar mt-4 min-h-0 flex-1 overflow-y-auto">
                <p className="text-mute px-2 pb-1.5 text-[11px] font-medium tracking-wide uppercase">Navegación</p>
                <ul className="space-y-0.5">
                    {secciones.map((sub) => {
                        const SubIcono = sub.icono;
                        const activo = coincidirSubItem(sub, currentPath);
                        return (
                            <li key={sub.clave}>
                                <Link
                                    href={sub.href}
                                    onClick={onNavigate}
                                    aria-current={activo ? 'page' : undefined}
                                    className={`flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13.5px] transition-colors ${
                                        activo ? 'bg-tint text-ink font-medium' : 'text-mute hover:bg-tint/70 hover:text-ink'
                                    }`}
                                >
                                    <SubIcono size={18} strokeWidth={1.65} className="shrink-0" />
                                    <span className="truncate">{sub.etiqueta}</span>
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <div className="border-line mt-2 border-t pt-2.5">
                <p className="text-mute px-2.5 pb-1 text-[11.5px]">I.E. Politécnico R. S. Loayza Guevara</p>
                {botonTema(true)}
            </div>
        </aside>
    );
}
