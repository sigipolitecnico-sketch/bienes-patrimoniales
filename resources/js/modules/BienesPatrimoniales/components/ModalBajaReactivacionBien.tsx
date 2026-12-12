import { SigiButton, SigiCodeBadge, SigiConfirmModal, SigiInput, SigiModal, SigiSearchableSelect, SigiSelect, SigiTextarea } from '@/components/sigi';
import { useForm } from '@inertiajs/react';
import { Archive, RotateCcw } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import { BienItem, CATALOGO_CAUSALES_BAJA, CATALOGO_ESTADOS_BIEN, EstadoBien, formatearCausalBaja, UbicacionOpcion } from '../types/bienes';

export type ModoEstadoBienModal =
    | { tipo: 'baja_individual'; bien: BienItem }
    | { tipo: 'baja_lote'; bienes: BienItem[] }
    | { tipo: 'reactivar'; bien: BienItem };

export interface ModalBajaReactivacionBienProps {
    modo: ModoEstadoBienModal | null;
    onClose: () => void;
    fechaSugeridaHoy: string;
    ubicaciones: UbicacionOpcion[];
    onCompletado?: () => void;
}

function isoADdMmAaaa(iso: string): string {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso.trim());
    return m ? `${m[3]}/${m[2]}/${m[1]}` : iso;
}

export function ModalBajaReactivacionBien({ modo, onClose, fechaSugeridaHoy, ubicaciones, onCompletado }: ModalBajaReactivacionBienProps) {
    const [confirmacionFinalAbierta, setConfirmacionFinalAbierta] = useState(false);

    const formBaja = useForm<{
        bien_ids: number[];
        doc_baja: string;
        fecha_baja: string;
        motivo_baja: string;
        nota: string;
    }>({
        bien_ids: [],
        doc_baja: '',
        fecha_baja: isoADdMmAaaa(fechaSugeridaHoy),
        motivo_baja: 'O',
        nota: '',
    });

    const formReactivar = useForm<{
        estado: EstadoBien;
        ubicacion_id: string | number;
        motivo: string;
    }>({
        estado: 'B',
        ubicacion_id: '',
        motivo: '',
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

    useEffect(() => {
        if (!modo) {
            setConfirmacionFinalAbierta(false);
            return;
        }
        setConfirmacionFinalAbierta(false);
        formBaja.clearErrors();
        formReactivar.clearErrors();

        if (modo.tipo === 'baja_individual') {
            formBaja.setData({
                bien_ids: [modo.bien.id],
                doc_baja: '',
                fecha_baja: isoADdMmAaaa(fechaSugeridaHoy),
                motivo_baja: 'O',
                nota: '',
            });
        } else if (modo.tipo === 'baja_lote') {
            formBaja.setData({
                bien_ids: modo.bienes.map((b) => b.id),
                doc_baja: '',
                fecha_baja: isoADdMmAaaa(fechaSugeridaHoy),
                motivo_baja: 'O',
                nota: '',
            });
        } else {
            formReactivar.setData({
                estado: (modo.bien.estado ?? 'B') as EstadoBien,
                ubicacion_id: modo.bien.ubicacion_id ? String(modo.bien.ubicacion_id) : '',
                motivo: '',
            });
        }
    }, [modo, fechaSugeridaHoy]);

    if (!modo) {
        return null;
    }

    const esReactivar = modo.tipo === 'reactivar';

    const abrirConfirmacionPreviaBaja = (e: FormEvent) => {
        e.preventDefault();
        setConfirmacionFinalAbierta(true);
    };

    const ejecutarBajaConfirmada = () => {
        if (modo.tipo === 'baja_individual') {
            formBaja.post(route('bienes.baja', modo.bien.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setConfirmacionFinalAbierta(false);
                    onCompletado?.();
                    onClose();
                },
                onError: () => setConfirmacionFinalAbierta(false),
            });
        } else if (modo.tipo === 'baja_lote') {
            formBaja.post(route('bienes.baja-lote'), {
                preserveScroll: true,
                onSuccess: () => {
                    setConfirmacionFinalAbierta(false);
                    onCompletado?.();
                    onClose();
                },
                onError: () => setConfirmacionFinalAbierta(false),
            });
        }
    };

    const manejarSubmitReactivar = (e: FormEvent) => {
        e.preventDefault();
        if (modo.tipo !== 'reactivar') {
            return;
        }
        formReactivar.post(route('bienes.reactivar', modo.bien.id), {
            preserveScroll: true,
            onSuccess: () => {
                onCompletado?.();
                onClose();
            },
        });
    };

    const titulo =
        modo.tipo === 'baja_individual'
            ? `Dar de baja · ${modo.bien.codigo_patrimonial}-${modo.bien.correlativo}`
            : modo.tipo === 'baja_lote'
              ? `Baja en lote (${modo.bienes.length} bienes)`
              : `Reactivar bien · ${modo.bien.codigo_patrimonial}-${modo.bien.correlativo}`;

    return (
        <>
            <SigiModal
                open={true}
                onClose={onClose}
                title={titulo}
                footer={
                    <>
                        <SigiButton variant="secondary" onClick={onClose}>
                            Cancelar
                        </SigiButton>
                        {esReactivar ? (
                            <SigiButton
                                type="submit"
                                form="form-reactivar-bien"
                                variant="primary"
                                icon={RotateCcw}
                                loading={formReactivar.processing}
                            >
                                Confirmar reactivación
                            </SigiButton>
                        ) : (
                            <SigiButton type="submit" form="form-baja-bien" variant="danger" icon={Archive} loading={formBaja.processing}>
                                {modo.tipo === 'baja_lote' ? `Continuar con baja de ${modo.bienes.length} bienes` : 'Continuar con baja'}
                            </SigiButton>
                        )}
                    </>
                }
            >
                {esReactivar ? (
                    <form id="form-reactivar-bien" onSubmit={manejarSubmitReactivar} className="space-y-4">
                        <div className="border-line bg-tint text-ink rounded-lg border p-3.5 text-[13px]">
                            <span className="font-medium">{modo.bien.descripcion}</span>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <SigiSelect
                                label="Estado del bien"
                                value={formReactivar.data.estado}
                                onChange={(e) => formReactivar.setData('estado', e.target.value as EstadoBien)}
                                options={CATALOGO_ESTADOS_BIEN.map((opt) => ({
                                    value: opt.value,
                                    label: opt.label,
                                }))}
                                error={formReactivar.errors.estado}
                            />

                            <SigiSearchableSelect
                                label="Ubicación"
                                options={opcionesAmbientes}
                                value={formReactivar.data.ubicacion_id}
                                onChange={(val) => formReactivar.setData('ubicacion_id', val)}
                                placeholder="Seleccione un ambiente..."
                                error={formReactivar.errors.ubicacion_id}
                            />
                        </div>

                        <SigiTextarea
                            label="Nota opcional"
                            rows={2}
                            value={formReactivar.data.motivo}
                            onChange={(e) => formReactivar.setData('motivo', e.target.value)}
                            placeholder="Opcional: rectificación de baja..."
                            error={formReactivar.errors.motivo}
                        />
                    </form>
                ) : (
                    <form id="form-baja-bien" onSubmit={abrirConfirmacionPreviaBaja} className="space-y-4">
                        {modo.tipo === 'baja_individual' ? (
                            <div className="border-line bg-tint rounded-lg border p-3.5 text-[13px]">
                                <div className="flex flex-wrap items-center gap-2">
                                    <SigiCodeBadge>
                                        {modo.bien.codigo_patrimonial}-{modo.bien.correlativo}
                                    </SigiCodeBadge>
                                    <span className="text-ink font-medium">{modo.bien.descripcion}</span>
                                </div>
                                <p className="text-mute mt-1 text-[12px]">
                                    El estado físico actual ({modo.bien.estado_etiqueta ?? modo.bien.estado}) se conserva sin bloqueo.
                                </p>
                            </div>
                        ) : (
                            <div className="border-line bg-tint max-h-36 overflow-y-auto rounded-lg border p-3">
                                <div className="flex flex-wrap gap-1.5">
                                    {modo.bienes.map((b) => (
                                        <SigiCodeBadge key={b.id}>
                                            {b.codigo_patrimonial}-{b.correlativo}
                                        </SigiCodeBadge>
                                    ))}
                                </div>
                            </div>
                        )}

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <SigiInput
                                label="12. DOC baja *"
                                value={formBaja.data.doc_baja}
                                onChange={(e) => formBaja.setData('doc_baja', e.target.value)}
                                placeholder="Ej: RD-0145-2026"
                                error={formBaja.errors.doc_baja}
                                required
                            />

                            <SigiInput
                                label="13. Fecha de baja (DD/MM/AAAA) *"
                                value={formBaja.data.fecha_baja}
                                onChange={(e) => formBaja.setData('fecha_baja', e.target.value)}
                                placeholder="DD/MM/AAAA"
                                error={formBaja.errors.fecha_baja}
                                required
                            />

                            <SigiSelect
                                label="14. Motivo de baja *"
                                value={formBaja.data.motivo_baja}
                                onChange={(e) => formBaja.setData('motivo_baja', e.target.value)}
                                options={CATALOGO_CAUSALES_BAJA.map((c) => ({
                                    value: c.value,
                                    label: c.label,
                                }))}
                                error={formBaja.errors.motivo_baja}
                            />
                        </div>
                    </form>
                )}
            </SigiModal>

            {/* Ventana modal centrada y llamativa antes de confirmar la baja */}
            <SigiConfirmModal
                open={confirmacionFinalAbierta}
                onClose={() => setConfirmacionFinalAbierta(false)}
                onConfirm={ejecutarBajaConfirmada}
                tone="danger"
                loading={formBaja.processing}
                title={
                    modo.tipo === 'baja_lote' ? `¿Dar de baja ${modo.bienes.length} bienes patrimoniales?` : '¿Confirmar baja patrimonial del bien?'
                }
                description="Esta acción registrará la resolución de baja, fecha y causal oficial SBN sin eliminar el registro ni su historial."
                confirmLabel="Sí, confirmar baja"
                cancelLabel="Volver"
            >
                <div className="border-debt-line bg-debt-soft/50 rounded-xl border p-3.5 text-[13px]">
                    <p className="text-ink">
                        <span className="font-semibold">DOC baja:</span> {formBaja.data.doc_baja || '—'}
                    </p>
                    <p className="text-ink mt-1">
                        <span className="font-semibold">Fecha:</span> {formBaja.data.fecha_baja || '—'} ·{' '}
                        <span className="font-semibold">Causal:</span> {formatearCausalBaja(formBaja.data.motivo_baja)}
                    </p>
                </div>
            </SigiConfirmModal>
        </>
    );
}
