import { LucideIcon } from 'lucide-react';

export interface SigiFlash {
    exito?: string | null;
    error?: string | null;
}

/** Datos compartidos por Inertia en todas las páginas (sistema local sin cuentas ni años escolares). */
export interface SharedData {
    name: string;
    csrf_token: string;
    flash: SigiFlash;
    [key: string]: unknown;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}
