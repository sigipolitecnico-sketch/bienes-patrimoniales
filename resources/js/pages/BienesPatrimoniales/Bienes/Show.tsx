import { ModuloClave, SigiButton, SigiLayout, SigiPageHeader } from '@/components/sigi';
import { useSigiPermisos } from '@/hooks/use-sigi-permisos';
import { FichaPatrimonialBien, HistorialBienTabla } from '@/modules/BienesPatrimoniales/components/FichaBien';
import { ModalBajaReactivacionBien, ModoEstadoBienModal } from '@/modules/BienesPatrimoniales/components/ModalBajaReactivacionBien';
import { ModalGuardarBien } from '@/modules/BienesPatrimoniales/components/ModalGuardarBien';
import { BienFichaCompleta, UbicacionOpcion } from '@/modules/BienesPatrimoniales/types/bienes';
import { Link } from '@inertiajs/react';
import { Archive, Edit3, Package, Printer, RotateCcw } from 'lucide-react';
import { useState } from 'react';

interface ShowBienProps {
    moduloActual: ModuloClave;
    bien: BienFichaCompleta;
    ubicacionesActivas: UbicacionOpcion[];
    fechaSugeridaHoy: string;
}

export default function Show({ moduloActual, bien, ubicacionesActivas, fechaSugeridaHoy }: ShowBienProps) {
    const { can } = useSigiPermisos();
    const [editarAbierto, setEditarAbierto] = useState(false);
    const [modoEstado, setModoEstado] = useState<ModoEstadoBienModal | null>(null);

    return (
        <SigiLayout title={`Bien ${bien.codigo_patrimonial}-${bien.correlativo}`} moduloActual={moduloActual} esModuloAnual={false}>
            <SigiPageHeader
                backHref={route('bienes.catalogo')}
                backLabel="Catálogo de Bienes"
                icon={Package}
                title={bien.descripcion}
                actions={
                    <>
                        {can('bienes.etiquetas') && (
                            <Link href={route('bienes.etiquetas.imprimir', { ids: bien.id })}>
                                <SigiButton variant="secondary" icon={Printer}>
                                    Etiqueta
                                </SigiButton>
                            </Link>
                        )}
                        {can('bienes.editar') && (
                            <SigiButton variant="secondary" icon={Edit3} onClick={() => setEditarAbierto(true)}>
                                Editar ficha
                            </SigiButton>
                        )}
                        {bien.en_baja
                            ? can('bienes.reactivar') && (
                                  <SigiButton variant="primary" icon={RotateCcw} onClick={() => setModoEstado({ tipo: 'reactivar', bien })}>
                                      Reactivar bien
                                  </SigiButton>
                              )
                            : can('bienes.baja') && (
                                  <SigiButton variant="danger" icon={Archive} onClick={() => setModoEstado({ tipo: 'baja_individual', bien })}>
                                      Dar de baja
                                  </SigiButton>
                              )}
                    </>
                }
            />

            <section className="border-line bg-surface rounded-xl border p-5">
                <FichaPatrimonialBien bien={bien} />
            </section>

            <section>
                <HistorialBienTabla historial={bien.historial} />
            </section>

            <ModalGuardarBien
                open={editarAbierto}
                onClose={() => setEditarAbierto(false)}
                bienEditar={bien}
                ubicaciones={ubicacionesActivas}
                fechaSugeridaHoy={fechaSugeridaHoy}
            />

            <ModalBajaReactivacionBien
                modo={modoEstado}
                onClose={() => setModoEstado(null)}
                fechaSugeridaHoy={fechaSugeridaHoy}
                ubicaciones={ubicacionesActivas}
            />
        </SigiLayout>
    );
}
