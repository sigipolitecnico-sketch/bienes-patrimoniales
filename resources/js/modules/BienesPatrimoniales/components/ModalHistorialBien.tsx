import { SigiButton, SigiModal, SigiStatusText } from '@/components/sigi';
import { useSigiPermisos } from '@/hooks/use-sigi-permisos';
import { Link } from '@inertiajs/react';
import { ExternalLink, Printer } from 'lucide-react';
import { BienFichaCompleta } from '../types/bienes';
import { FichaPatrimonialBien, HistorialBienTabla } from './FichaBien';

export interface ModalHistorialBienProps {
    open: boolean;
    onClose: () => void;
    ficha: BienFichaCompleta | null;
    cargando?: boolean;
}

/** Ventana "Ficha del bien": primero la ficha completa de 14 campos y debajo su historial. */
export function ModalHistorialBien({ open, onClose, ficha, cargando = false }: ModalHistorialBienProps) {
    const { can } = useSigiPermisos();

    return (
        <SigiModal
            open={open}
            onClose={onClose}
            maxWidthClass="max-w-5xl"
            title={ficha ? ficha.descripcion : 'Cargando ficha del bien...'}
            subtitle={ficha ? `Ficha del bien ${ficha.codigo_patrimonial}-${ficha.correlativo}` : undefined}
            footer={
                <div className="flex w-full flex-wrap items-center justify-between gap-2">
                    <div className="flex flex-wrap items-center gap-2">
                        {ficha && can('bienes.etiquetas') && (
                            <Link href={route('bienes.etiquetas.imprimir', { ids: ficha.id })}>
                                <SigiButton variant="secondary" icon={Printer}>
                                    Etiqueta
                                </SigiButton>
                            </Link>
                        )}
                        {ficha && (
                            <Link href={route('bienes.show', ficha.id)}>
                                <SigiButton variant="ghost" icon={ExternalLink}>
                                    Abrir en página
                                </SigiButton>
                            </Link>
                        )}
                    </div>
                    <SigiButton variant="primary" onClick={onClose}>
                        Cerrar
                    </SigiButton>
                </div>
            }
        >
            {cargando || !ficha ? (
                <p className="text-mute py-8 text-center text-[14px]">Consultando la ficha del bien...</p>
            ) : (
                <div className="space-y-6">
                    {ficha.en_baja && <SigiStatusText tone="deuda">Bien dado de baja · {ficha.doc_baja}</SigiStatusText>}
                    <FichaPatrimonialBien bien={ficha} />
                    <div className="border-line border-t pt-5">
                        <HistorialBienTabla historial={ficha.historial} />
                    </div>
                </div>
            )}
        </SigiModal>
    );
}
