import { SigiAlert, SigiButton, SigiCodeBadge, SigiConfirmModal, SigiInput, SigiModal, SigiSearchableSelect, SigiSelect } from '@/components/sigi';
import { sigiFetch } from '@/lib/sigi-fetch';
import { useForm } from '@inertiajs/react';
import { AlertCircle, Edit3, Save } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import { BienItem, CATALOGO_CAUSALES_BAJA, CATALOGO_ESTADOS_BIEN, EstadoBien, formatearEstadoBien, UbicacionOpcion } from '../types/bienes';

export interface ModalGuardarBienProps {
    open: boolean;
    onClose: () => void;
    bienEditar: BienItem | null;
    codigoSugerido?: string | null;
    ubicaciones: UbicacionOpcion[];
    fechaSugeridaHoy?: string;
    onGuardado?: () => void;
}

function isoADdMmAaaa(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso.trim());
    if (m) {
        return `${m[3]}/${m[2]}/${m[1]}`;
    }
    return iso;
}

export function ModalGuardarBien({
    open,
    onClose,
    bienEditar,
    codigoSugerido = null,
    ubicaciones,
    fechaSugeridaHoy,
    onGuardado,
}: ModalGuardarBienProps) {
    const hoyIso = fechaSugeridaHoy ?? new Date().toISOString().slice(0, 10);
    const hoyDdMmAaaa = isoADdMmAaaa(hoyIso);

    const [bienObjetivoEditar, setBienObjetivoEditar] = useState<BienItem | null>(bienEditar);
    const [duplicadoDetectado, setDuplicadoDetectado] = useState<BienItem | null>(null);
    const [verificandoDuplicado, setVerificandoDuplicado] = useState(false);
    const [confirmarBajaNuevaAbierto, setConfirmarBajaNuevaAbierto] = useState(false);

    const form = useForm({
        codigo_patrimonial: '',
        correlativo: '',
        codigo_margesi: '',
        descripcion: '',
        marca: '',
        modelo: '',
        color: '',
        serie: '',
        estado: 'B' as EstadoBien,
        fecha_registro: '',
        ubicacion_id: '' as string | number,
        doc_baja: '',
        fecha_baja: '',
        motivo_baja: '',
    });

    const opcionesAmbientes = useMemo(
        () =>
            ubicaciones.map((u) => ({
                value: String(u.id),
                label: u.nombre,
                keywords: (u.alias ?? []).join(' '),
            })),
        [ubicaciones],
    );

    const normalizarCorrelativoUi = (valor: string): string => {
        const limpio = valor.trim();
        if (/^\d+$/.test(limpio) && limpio.length >= 1 && limpio.length <= 4) {
            return limpio.padStart(4, '0');
        }
        return limpio;
    };

    const cargarBienEnFormulario = (objetivo: BienItem) => {
        form.clearErrors();
        form.setData({
            codigo_patrimonial: objetivo.codigo_patrimonial ?? '',
            correlativo: objetivo.correlativo ?? '',
            codigo_margesi: objetivo.codigo_margesi ?? '',
            descripcion: objetivo.descripcion ?? '',
            marca: objetivo.marca ?? '',
            modelo: objetivo.modelo ?? '',
            color: objetivo.color ?? '',
            serie: objetivo.serie ?? '',
            estado: (objetivo.estado ?? 'B') as EstadoBien,
            fecha_registro: objetivo.fecha_registro_legible ?? isoADdMmAaaa(objetivo.fecha_registro),
            ubicacion_id: objetivo.ubicacion_id ? String(objetivo.ubicacion_id) : '',
            doc_baja: objetivo.doc_baja ?? '',
            fecha_baja: objetivo.fecha_baja_legible ?? isoADdMmAaaa(objetivo.fecha_baja),
            motivo_baja: objetivo.motivo_baja ?? '',
        });
    };

    useEffect(() => {
        if (!open) {
            setDuplicadoDetectado(null);
            setConfirmarBajaNuevaAbierto(false);
            return;
        }

        setBienObjetivoEditar(bienEditar);
        setDuplicadoDetectado(null);
        setConfirmarBajaNuevaAbierto(false);
        form.clearErrors();

        if (bienEditar) {
            cargarBienEnFormulario(bienEditar);
        } else {
            const sugerido = (codigoSugerido ?? '').trim();
            const match12 = /^(\d{8})-?(\d{1,4})$/.exec(sugerido);
            form.setData({
                codigo_patrimonial: match12 ? match12[1] : /^\d{8}$/.test(sugerido) ? sugerido : '',
                correlativo: match12 ? normalizarCorrelativoUi(match12[2]) : '',
                codigo_margesi: !match12 && sugerido && !/^\d{8}$/.test(sugerido) ? sugerido : '',
                descripcion: '',
                marca: '',
                modelo: '',
                color: '',
                serie: '',
                estado: 'B',
                fecha_registro: hoyDdMmAaaa,
                ubicacion_id: ubicaciones[0]?.id ? String(ubicaciones[0].id) : '',
                doc_baja: '',
                fecha_baja: '',
                motivo_baja: '',
            });
        }
    }, [open, bienEditar, codigoSugerido, hoyDdMmAaaa]);

    const consultarSiExistePar = async (pat: string, corr: string): Promise<BienItem | null> => {
        const patLimpio = pat.trim();
        const corrNorm = normalizarCorrelativoUi(corr);
        if (!/^\d{8}$/.test(patLimpio) || !/^\d{4}$/.test(corrNorm)) {
            return null;
        }

        setVerificandoDuplicado(true);
        try {
            const resp = await sigiFetch(
                route('bienes.verificar-duplicado', {
                    codigo_patrimonial: patLimpio,
                    correlativo: corrNorm,
                    excluir_id: bienObjetivoEditar?.id ?? undefined,
                }),
            );
            if (!resp.ok) {
                return null;
            }
            const json = (await resp.json()) as { existe: boolean; bien: BienItem | null };
            return json.existe && json.bien ? json.bien : null;
        } catch {
            return null;
        } finally {
            setVerificandoDuplicado(false);
        }
    };

    const manejarBlurCorrelativo = async () => {
        const corrNorm = normalizarCorrelativoUi(form.data.correlativo);
        if (corrNorm !== form.data.correlativo) {
            form.setData('correlativo', corrNorm);
        }
        if (!bienObjetivoEditar && /^\d{8}$/.test(form.data.codigo_patrimonial.trim()) && /^\d{4}$/.test(corrNorm)) {
            const existente = await consultarSiExistePar(form.data.codigo_patrimonial, corrNorm);
            if (existente) {
                setDuplicadoDetectado(existente);
            }
        }
    };

    const ejecutarGuardadoServidor = () => {
        const corrNorm = normalizarCorrelativoUi(form.data.correlativo);
        form.transform((data) => ({
            ...data,
            codigo_patrimonial: data.codigo_patrimonial.trim(),
            correlativo: corrNorm,
        }));

        if (bienObjetivoEditar) {
            form.put(route('bienes.update', bienObjetivoEditar.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setConfirmarBajaNuevaAbierto(false);
                    onGuardado?.();
                    onClose();
                },
            });
        } else {
            form.post(route('bienes.store'), {
                preserveScroll: true,
                onSuccess: () => {
                    setConfirmarBajaNuevaAbierto(false);
                    onGuardado?.();
                    onClose();
                },
            });
        }
    };

    const enviar = async (e: FormEvent) => {
        e.preventDefault();
        const corrNorm = normalizarCorrelativoUi(form.data.correlativo);
        if (corrNorm !== form.data.correlativo) {
            form.setData('correlativo', corrNorm);
        }

        if (!bienObjetivoEditar) {
            const existente = await consultarSiExistePar(form.data.codigo_patrimonial, corrNorm);
            if (existente) {
                setDuplicadoDetectado(existente);
                return;
            }
        }

        const tieneCamposBaja = form.data.doc_baja.trim() !== '' || form.data.fecha_baja.trim() !== '' || form.data.motivo_baja.trim() !== '';

        const pasaABaja = tieneCamposBaja && !(bienObjetivoEditar?.en_baja ?? false);
        if (pasaABaja) {
            setConfirmarBajaNuevaAbierto(true);
            return;
        }

        ejecutarGuardadoServidor();
    };

    const codigoStickerVistaPrevia =
        /^\d{8}$/.test(form.data.codigo_patrimonial.trim()) && /^\d{1,4}$/.test(form.data.correlativo.trim())
            ? `${form.data.codigo_patrimonial.trim()}${normalizarCorrelativoUi(form.data.correlativo)}`
            : null;

    const errores = form.errors as Partial<Record<string, string>>;

    return (
        <>
            <SigiModal
                open={open}
                onClose={onClose}
                title={
                    bienObjetivoEditar
                        ? `Editar bien · ${bienObjetivoEditar.codigo_patrimonial}-${bienObjetivoEditar.correlativo}`
                        : 'Registrar bien patrimonial'
                }
                footer={
                    <>
                        <SigiButton variant="secondary" onClick={onClose}>
                            Cancelar
                        </SigiButton>
                        <SigiButton
                            type="submit"
                            form="form-guardar-bien"
                            variant="primary"
                            icon={Save}
                            loading={form.processing || verificandoDuplicado}
                        >
                            {bienObjetivoEditar ? 'Guardar cambios' : 'Registrar bien'}
                        </SigiButton>
                    </>
                }
            >
                <form id="form-guardar-bien" onSubmit={enviar} className="space-y-6">
                    {/* Bloque 1: Identificacion (Campos 1, 2 y 3) */}
                    <section className="space-y-4">
                        <div className="border-line flex flex-wrap items-center justify-between gap-2 border-b pb-2">
                            <h3 className="text-ink text-[14px] font-semibold">1. Identificación del bien</h3>
                            {codigoStickerVistaPrevia && (
                                <span className="text-mute inline-flex items-center gap-1.5 text-[12px]">
                                    Sticker Code 128 (12 dígitos):
                                    <SigiCodeBadge>{codigoStickerVistaPrevia}</SigiCodeBadge>
                                </span>
                            )}
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <SigiInput
                                label="1. Código patrimonial *"
                                value={form.data.codigo_patrimonial}
                                maxLength={8}
                                inputMode="numeric"
                                onChange={(e) => form.setData('codigo_patrimonial', e.target.value.replace(/\D/g, '').slice(0, 8))}
                                placeholder="Ej: 74089950"
                                hint="8 dígitos SBN (identifica el tipo de bien)."
                                error={errores.codigo_patrimonial}
                                required
                            />

                            <SigiInput
                                label="2. Correlativo *"
                                value={form.data.correlativo}
                                maxLength={4}
                                inputMode="numeric"
                                onChange={(e) => form.setData('correlativo', e.target.value.replace(/\D/g, '').slice(0, 4))}
                                onBlur={manejarBlurCorrelativo}
                                placeholder="Ej: 0001"
                                hint="4 dígitos con ceros a la izquierda (ej. 1 → 0001)."
                                error={errores.correlativo}
                                required
                            />

                            <SigiInput
                                label="3. Código Margesí"
                                value={form.data.codigo_margesi}
                                onChange={(e) => form.setData('codigo_margesi', e.target.value)}
                                placeholder="Opcional (asignado por UGEL)"
                                hint="Único en la UGEL; puede quedar vacío en bienes nuevos."
                                error={errores.codigo_margesi}
                            />
                        </div>
                    </section>

                    {/* Bloque 2: Detalle tecnico (Campos 4 al 8) */}
                    <section className="space-y-4">
                        <div className="border-line border-b pb-2">
                            <h3 className="text-ink text-[14px] font-semibold">2. Características físicas</h3>
                        </div>

                        <SigiInput
                            label="4. Descripción *"
                            value={form.data.descripcion}
                            onChange={(e) => form.setData('descripcion', e.target.value)}
                            placeholder="Ej: Computadora de escritorio Core i5 16GB RAM"
                            error={errores.descripcion}
                            required
                        />

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                            <SigiInput
                                label="5. Marca"
                                value={form.data.marca}
                                onChange={(e) => form.setData('marca', e.target.value)}
                                placeholder="Ej: HP"
                                error={errores.marca}
                            />
                            <SigiInput
                                label="6. Modelo"
                                value={form.data.modelo}
                                onChange={(e) => form.setData('modelo', e.target.value)}
                                placeholder="Ej: ProDesk 400 G7"
                                error={errores.modelo}
                            />
                            <SigiInput
                                label="7. Color"
                                value={form.data.color}
                                onChange={(e) => form.setData('color', e.target.value)}
                                placeholder="Ej: Negro"
                                error={errores.color}
                            />
                            <SigiInput
                                label="8. Serie"
                                value={form.data.serie}
                                onChange={(e) => form.setData('serie', e.target.value)}
                                placeholder="Ej: MXL20499A1"
                                error={errores.serie}
                            />
                        </div>
                    </section>

                    {/* Bloque 3: Estado, Fecha de registro y Ubicacion (Campos 9, 10 y 11 en orden exacto) */}
                    <section className="space-y-4">
                        <div className="border-line border-b pb-2">
                            <h3 className="text-ink text-[14px] font-semibold">3. Estado, fecha de registro y ubicación</h3>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <SigiSelect
                                label="9. Estado *"
                                value={form.data.estado}
                                onChange={(e) => form.setData('estado', e.target.value as EstadoBien)}
                                options={CATALOGO_ESTADOS_BIEN.map((opt) => ({
                                    value: opt.value,
                                    label: opt.label,
                                }))}
                                hint="Guarda únicamente la letra oficial (N, B, R, M, X, Y)."
                                error={errores.estado}
                            />

                            <SigiInput
                                label="10. Fecha de registro (DD/MM/AAAA)"
                                value={form.data.fecha_registro}
                                onChange={(e) => form.setData('fecha_registro', e.target.value)}
                                placeholder="DD/MM/AAAA"
                                hint="Fecha de ingreso al colegio (opcional si no consta)."
                                error={errores.fecha_registro}
                            />

                            <SigiSearchableSelect
                                label="11. Ubicación *"
                                options={opcionesAmbientes}
                                value={form.data.ubicacion_id}
                                onChange={(val) => form.setData('ubicacion_id', val)}
                                placeholder="Seleccione un ambiente..."
                                searchPlaceholder="Buscar ambiente físico..."
                                hint="Conectado al catálogo de Ambientes (sin abreviaturas)."
                                error={errores.ubicacion_id}
                            />
                        </div>
                    </section>

                    {/* Bloque 4: Control de bajas en bloque (Campos 12, 13 y 14) */}
                    <section className="border-line bg-tint/40 space-y-4 rounded-xl border p-4 sm:p-5">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 className="text-ink text-[14px] font-semibold">4. Control de baja institucional (opcional en bloque)</h3>
                                <p className="text-mute text-[12px]">
                                    Déjelos vacíos si el bien está activo. Para dar de baja complete los 3 campos juntos (independiente del Estado
                                    físico).
                                </p>
                            </div>

                            {(form.data.doc_baja || form.data.fecha_baja || form.data.motivo_baja) && (
                                <SigiButton
                                    type="button"
                                    variant="ghost"
                                    onClick={() =>
                                        form.setData((prev) => ({
                                            ...prev,
                                            doc_baja: '',
                                            fecha_baja: '',
                                            motivo_baja: '',
                                        }))
                                    }
                                >
                                    Limpiar bloque de baja
                                </SigiButton>
                            )}
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <SigiInput
                                label="12. DOC baja"
                                value={form.data.doc_baja}
                                onChange={(e) => form.setData('doc_baja', e.target.value)}
                                placeholder="N.º resolución (ej. RD-0145-2026)"
                                error={errores.doc_baja}
                            />

                            <SigiInput
                                label="13. Fecha de baja (DD/MM/AAAA)"
                                value={form.data.fecha_baja}
                                onChange={(e) => form.setData('fecha_baja', e.target.value)}
                                placeholder="DD/MM/AAAA"
                                error={errores.fecha_baja}
                            />

                            <SigiSelect
                                label="14. Motivo de baja"
                                value={form.data.motivo_baja}
                                onChange={(e) => form.setData('motivo_baja', e.target.value)}
                                options={[
                                    { value: '', label: '— Sin baja (bien activo) —' },
                                    ...CATALOGO_CAUSALES_BAJA.map((c) => ({
                                        value: c.value,
                                        label: c.label,
                                    })),
                                ]}
                                error={errores.motivo_baja}
                            />
                        </div>

                        {(errores.doc_baja || errores.fecha_baja || errores.motivo_baja) && (
                            <SigiAlert tone="deuda" icon={AlertCircle}>
                                Los 3 campos de baja (DOC baja, Fecha de baja en formato DD/MM/AAAA y Motivo de baja) deben completarse juntos o
                                dejarse los tres vacíos.
                            </SigiAlert>
                        )}
                    </section>
                </form>
            </SigiModal>

            {/* Ventana emergente llamativa cuando el bien ya existe al registrar manualmente */}
            <SigiConfirmModal
                open={duplicadoDetectado !== null}
                onClose={() => setDuplicadoDetectado(null)}
                onConfirm={() => {
                    if (duplicadoDetectado) {
                        const encontrado = duplicadoDetectado;
                        setDuplicadoDetectado(null);
                        setBienObjetivoEditar(encontrado);
                        cargarBienEnFormulario(encontrado);
                    }
                }}
                tone="warning"
                icon={Edit3}
                title="Este bien ya se encuentra registrado"
                description={
                    duplicadoDetectado ? (
                        <>
                            La combinación <span className="text-ink font-mono font-semibold">{duplicadoDetectado.codigo_patrimonial}</span> +{' '}
                            <span className="text-ink font-mono font-semibold">{duplicadoDetectado.correlativo}</span> ya está registrada en el
                            sistema. ¿Desea abrir su ficha para actualizar sus datos o estado?
                        </>
                    ) : undefined
                }
                confirmLabel="Actualizar datos del bien"
                cancelLabel="Cancelar"
            >
                {duplicadoDetectado && (
                    <div className="border-line bg-tint/60 rounded-xl border p-3.5 text-[13px]">
                        <p className="text-ink font-medium">{duplicadoDetectado.descripcion}</p>
                        <p className="text-mute mt-1">
                            Estado: <span className="text-ink">{formatearEstadoBien(duplicadoDetectado.estado)}</span> · Ubicación:{' '}
                            <span className="text-ink">{duplicadoDetectado.ubicacion_nombre ?? '—'}</span>
                            {duplicadoDetectado.codigo_margesi ? ` · Margesí: ${duplicadoDetectado.codigo_margesi}` : ''}
                        </p>
                    </div>
                )}
            </SigiConfirmModal>

            {/* Confirmacion modal llamativa al pasar un bien activo a condicion de baja */}
            <SigiConfirmModal
                open={confirmarBajaNuevaAbierto}
                onClose={() => setConfirmarBajaNuevaAbierto(false)}
                onConfirm={ejecutarGuardadoServidor}
                tone="danger"
                loading={form.processing}
                title="¿Confirmar registro de baja patrimonial?"
                description="El bien quedará marcado en condición de baja con su resolución, fecha y causal oficial SBN, conservando intacto su historial."
                confirmLabel="Sí, registrar baja"
                cancelLabel="Revisar datos"
            >
                <div className="border-debt-line bg-debt-soft/50 rounded-xl border p-3.5 text-[13px]">
                    <p className="text-ink font-medium">
                        {form.data.codigo_patrimonial}-{normalizarCorrelativoUi(form.data.correlativo)} · {form.data.descripcion}
                    </p>
                    <p className="text-mute mt-1">
                        DOC: <span className="text-ink font-medium">{form.data.doc_baja || '—'}</span> · Fecha:{' '}
                        <span className="text-ink font-medium">{form.data.fecha_baja || '—'}</span> · Causal:{' '}
                        <span className="text-ink font-medium">{form.data.motivo_baja || '—'}</span>
                    </p>
                </div>
            </SigiConfirmModal>
        </>
    );
}
