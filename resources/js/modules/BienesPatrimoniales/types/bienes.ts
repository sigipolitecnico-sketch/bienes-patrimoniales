import { SigiPaginationLink, SigiStatusTone } from '@/components/sigi';

export type SeccionBienesClave = 'catalogo' | 'escaner' | 'guia_escaner' | 'etiquetas' | 'ubicaciones' | 'inventario' | 'importar';

export type EstadoBien = 'N' | 'B' | 'R' | 'M' | 'X' | 'Y';

export type CausalBajaSbn = 'E' | 'O' | 'M' | 'R' | 'C' | 'P' | 'H' | 'B' | 'X' | 'Y' | 'Z' | 'D' | 'V' | 'F' | 'S' | 'W';

export const CATALOGO_ESTADOS_BIEN: ReadonlyArray<{ value: EstadoBien; label: string; descripcion: string }> = [
    { value: 'N', label: 'N - Nuevo', descripcion: 'Nuevo' },
    { value: 'B', label: 'B - Bueno', descripcion: 'Bueno' },
    { value: 'R', label: 'R - Regular', descripcion: 'Regular' },
    { value: 'M', label: 'M - Malo', descripcion: 'Malo' },
    { value: 'X', label: 'X - RAEE', descripcion: 'RAEE' },
    { value: 'Y', label: 'Y - Chatarra', descripcion: 'Chatarra' },
];

export const CATALOGO_CAUSALES_BAJA: ReadonlyArray<{ value: CausalBajaSbn; label: string; descripcion: string }> = [
    { value: 'E', label: 'E - Estado de excedencia', descripcion: 'Estado de excedencia' },
    { value: 'O', label: 'O - Obsolescencia técnica', descripcion: 'Obsolescencia técnica' },
    { value: 'M', label: 'M - Mantenimiento o reparación onerosa', descripcion: 'Mantenimiento o reparación onerosa' },
    { value: 'R', label: 'R - Reembolso', descripcion: 'Reembolso' },
    { value: 'C', label: 'C - Reposición', descripcion: 'Reposición' },
    { value: 'P', label: 'P - Pérdida', descripcion: 'Pérdida' },
    { value: 'H', label: 'H - Hurto', descripcion: 'Hurto' },
    { value: 'B', label: 'B - Robo', descripcion: 'Robo' },
    {
        value: 'X',
        label: 'X - Residuos de Aparatos Eléctricos y Electrónicos - RAEE',
        descripcion: 'Residuos de Aparatos Eléctricos y Electrónicos - RAEE',
    },
    { value: 'Y', label: 'Y - Estado de chatarra', descripcion: 'Estado de chatarra' },
    { value: 'Z', label: 'Z - Siniestro', descripcion: 'Siniestro' },
    { value: 'D', label: 'D - Destrucción accidental', descripcion: 'Destrucción accidental' },
    { value: 'V', label: 'V - Caso de semoviente', descripcion: 'Caso de semoviente' },
    { value: 'F', label: 'F - Saneamiento de bien faltante', descripcion: 'Saneamiento de bien faltante' },
    { value: 'S', label: 'S - Otra causal', descripcion: 'Otra causal' },
    {
        value: 'W',
        label: 'W - Opinión favorable de baja otorgado por la SBN',
        descripcion: 'Opinión favorable de baja otorgado por la SBN',
    },
];

/**
 * El estado se registra y se muestra solo con su letra (N, B, R, M, X, Y).
 * El significado («B - Bueno») aparece únicamente en las listas desplegables para elegirlo.
 */
export function formatearEstadoBien(codigo: string | null | undefined): string {
    if (!codigo) {
        return '—';
    }
    return codigo.trim().toUpperCase();
}

export function formatearCausalBaja(codigo: string | null | undefined): string {
    if (!codigo) {
        return '—';
    }
    const upper = codigo.trim().toUpperCase();
    const encontrada = CATALOGO_CAUSALES_BAJA.find((c) => c.value === upper);
    return encontrada ? encontrada.label : codigo;
}

export function tonoEstadoBien(codigo: string | null | undefined, enBaja = false): SigiStatusTone {
    if (enBaja) {
        return 'deuda';
    }
    const upper = (codigo ?? 'B').trim().toUpperCase();
    if (upper === 'M' || upper === 'X' || upper === 'Y') {
        return 'deuda';
    }
    if (upper === 'R') {
        return 'pendiente';
    }
    return 'normal';
}

export type CriterioExportacionCatalogo = 'todos' | 'operativos' | 'buenos' | 'regulares' | 'baja';

export type FiltroResultadoSesion = 'todos' | 'encontrado' | 'faltante' | 'desubicado' | 'no_registrado';

export type FiltroConservacionSesion = 'todos' | 'N' | 'B' | 'R' | 'M' | 'X' | 'Y' | 'en_baja';

export interface UbicacionOpcion {
    id: number;
    nombre: string;
    alias: string[];
}

export interface UbicacionItem {
    id: number;
    nombre: string;
    alias: string[];
    unificada_en_id: number | null;
    unificada_en_nombre: string | null;
    activo: boolean;
    total_bienes: number;
    bienes_activos_count: number;
    bienes_baja_count: number;
}

export interface BienItem {
    id: number;
    codigo_patrimonial: string;
    correlativo: string;
    codigo_margesi: string | null;
    codigo_unico: string;
    descripcion: string;
    marca: string | null;
    modelo: string | null;
    color: string | null;
    serie: string | null;
    estado: EstadoBien;
    estado_etiqueta?: string;
    estado_nombre?: string;
    fecha_registro: string | null;
    fecha_registro_legible: string | null;
    fecha_entrada?: string | null;
    fecha_entrada_legible?: string | null;
    ubicacion_id: number | null;
    ubicacion_nombre: string | null;
    created_at_fecha?: string | null;
    created_at_legible?: string | null;
    en_baja: boolean;
    doc_baja: string | null;
    fecha_baja: string | null;
    fecha_baja_legible: string | null;
    motivo_baja: string | null;
    motivo_baja_etiqueta?: string | null;
}

export interface BienHistorialItem {
    id: number;
    accion: 'creacion' | 'edicion' | 'cambio_estado' | 'cambio_ubicacion' | 'baja' | 'reactivacion' | 'importacion';
    antes: Record<string, unknown> | null;
    despues: Record<string, unknown> | null;
    motivo: string | null;
    usuario_id: number;
    creado_en: string | null;
}

export interface BienFichaCompleta extends BienItem {
    barcode_data_uri: string;
    historial: BienHistorialItem[];
}

export interface PaginacionBienes {
    data: BienItem[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: SigiPaginationLink[];
}

export interface MetricasBienes {
    total: number;
    activos: number;
    alerta_estado: number;
    en_baja: number;
}

export interface EtiquetaCode128Item {
    bien_id: number;
    copia_indice: number;
    codigo_barras: string;
    codigo_unico: string;
    codigo_patrimonial: string;
    correlativo: string;
    descripcion: string;
    descripcion_corta: string;
    codigo_visible: string;
    /** Líneas ya partidas a la medida de la etiqueta (nunca se recorta texto). */
    diseno: {
        descripcion_lineas: string[];
        descripcion_pt: number;
        ubicacion_lineas: string[];
        meta_pt: number;
        barras_mm: number;
    };
    ubicacion_nombre: string | null;
    ubicacion_etiqueta: string;
    estado: EstadoBien;
    en_baja: boolean;
    estado_etiqueta: string;
    fecha_registro: string;
    barcode_data_uri: string;
}

export interface EtiquetaPruebaEscaner {
    codigo_unico: string;
    descripcion: string;
    es_diagnostico: boolean;
    barcode_data_uri: string;
}

export interface CodigoGuiaEscaner {
    clave: string;
    titulo: string;
    descripcion: string;
    es_predeterminado: boolean;
    recomendado_sigi: boolean;
    etiqueta_paso: string | null;
    imagen_url: string;
}

export interface SubgrupoGuiaEscaner {
    clave: string;
    titulo: string;
    instruccion: string | null;
    pasos?: string[];
    notas_numeradas?: string[];
    codigos: CodigoGuiaEscaner[];
}

export interface SeccionGuiaEscaner {
    clave: string;
    numero: number;
    titulo: string;
    resumen: string;
    subgrupos: SubgrupoGuiaEscaner[];
}

export interface SesionInventarioResumen {
    id: number;
    ubicacion_id: number | null;
    ubicacion_nombre: string;
    tipo_etiqueta: string;
    nombre: string;
    estado: 'abierta' | 'cerrada';
    iniciada_en: string | null;
    cerrada_en: string | null;
    observacion: string | null;
    encontrados_count?: number;
    faltantes_count?: number;
    desubicados_count?: number;
    no_registrados_count?: number;
}

export interface SesionInventarioItemFila {
    id: number;
    bien_id: number | null;
    codigo_leido: string;
    codigo_patrimonial: string | null;
    descripcion: string;
    marca: string | null;
    modelo: string | null;
    serie: string | null;
    resultado: 'encontrado' | 'faltante' | 'desubicado' | 'no_registrado';
    ubicacion_esperada_id: number | null;
    ubicacion_esperada_nombre: string | null;
    estado_bien: string | null;
    en_baja: boolean;
    escaneado_en: string | null;
}

export interface SesionInventarioDetalle {
    sesion: SesionInventarioResumen;
    resumen: {
        total_evaluados: number;
        encontrados: number;
        faltantes: number;
        desubicados: number;
        no_registrados: number;
        estado_bueno: number;
        estado_regular: number;
        estado_malo: number;
        en_baja: number;
    };
    items: SesionInventarioItemFila[];
}

export interface CambioDetectadoImportacion {
    campo: string;
    antes: string;
    despues: string;
}

export interface UbicacionPendienteEmparejar {
    clave: string;
    texto_original: string;
    cantidad_filas: number;
    sugerencia_id: number | null;
    sugerencia_nombre: string | null;
}

export interface FilaPrevisualizacionBien {
    fila: number;
    accion: 'crear' | 'actualizar';
    grupo: 'nuevo' | 'actualizar' | 'error';
    es_conflicto?: boolean;
    bien_existente_id: number | null;
    valido: boolean;
    errores: string[];
    cambios_detectados?: CambioDetectadoImportacion[];
    ubicacion_texto_original: string | null;
    ubicacion_resuelta_nombre: string;
    origen_ubicacion: 'existente' | 'nueva' | 'defecto' | 'ninguna';
    fecha_registro_legible?: string | null;
    fecha_baja_legible?: string | null;
    datos: {
        codigo_patrimonial: string;
        correlativo: string;
        codigo_margesi: string | null;
        codigo_unico: string;
        descripcion: string;
        marca: string | null;
        modelo: string | null;
        color: string | null;
        serie: string | null;
        estado: EstadoBien;
        estado_etiqueta?: string;
        fecha_registro: string | null;
        ubicacion_id: number | null;
        ubicacion_nombre_pendiente: string | null;
        en_baja: boolean;
        doc_baja: string | null;
        fecha_baja: string | null;
        motivo_baja: string | null;
        motivo_baja_etiqueta?: string | null;
    };
}

export interface PrevisualizacionImportacionBienes {
    lote_id: string;
    nombre_archivo: string;
    fila_encabezados?: number;
    ubicacion_defecto_id?: number | null;
    ubicacion_defecto_nombre?: string | null;
    generado_en: string;
    total_filas: number;
    validas: number;
    con_errores: number;
    nuevos: number;
    actualizaciones: number;
    ubicaciones_por_alias: number;
    ubicaciones_por_defecto?: number;
    ubicaciones_nuevas: string[];
    ubicaciones_pendientes_emparejar?: UbicacionPendienteEmparejar[];
    filas: FilaPrevisualizacionBien[];
}
