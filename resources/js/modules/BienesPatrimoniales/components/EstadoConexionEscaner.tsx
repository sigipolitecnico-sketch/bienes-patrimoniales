import { SigiButton, SigiCodeBadge, SigiStatusText } from '@/components/sigi';
import { Link } from '@inertiajs/react';
import { BookOpen, CheckCircle2, Radio, ScanBarcode } from 'lucide-react';
import { EstadoSesionEscaner } from '../hooks/use-escaner-hid';

export interface EstadoConexionEscanerProps {
    estado: EstadoSesionEscaner;
    mostrarEnlaceVerificar?: boolean;
    onIrAVerificar?: () => void;
}

export function EstadoConexionEscaner({ estado, mostrarEnlaceVerificar = true, onIrAVerificar }: EstadoConexionEscanerProps) {
    const ultima = estado.ultimaLectura;

    return (
        <div className="border-line bg-surface flex flex-col gap-3 rounded-xl border px-4 py-3 shadow-2xs sm:flex-row sm:items-center sm:justify-between print:hidden">
            <div className="flex items-center gap-2.5">
                {estado.conectado ? (
                    <CheckCircle2 size={18} strokeWidth={1.75} className="text-ok shrink-0" />
                ) : (
                    <Radio size={18} strokeWidth={1.75} className="text-pend shrink-0" />
                )}
                <div className="text-[13px]">
                    {estado.conectado && ultima ? (
                        <div className="flex flex-wrap items-center gap-2">
                            <SigiStatusText tone="ok">Escáner activo</SigiStatusText>
                            <span className="text-mute">Última lectura ({ultima.hora}):</span>
                            <SigiCodeBadge>{ultima.codigoNormalizado}</SigiCodeBadge>
                        </div>
                    ) : (
                        <div className="flex flex-wrap items-center gap-2">
                            <SigiStatusText tone="pendiente">Escáner listo para disparo</SigiStatusText>
                            <span className="text-mute">Dispare su lector USB/Bluetooth sin hacer clic previo.</span>
                        </div>
                    )}
                </div>
            </div>

            <div className="flex shrink-0 flex-wrap items-center gap-1.5">
                <Link href={route('bienes.escaner.guia')}>
                    <SigiButton variant="ghost" icon={BookOpen}>
                        Guía QR
                    </SigiButton>
                </Link>
                {mostrarEnlaceVerificar &&
                    (onIrAVerificar ? (
                        <SigiButton variant="secondary" icon={ScanBarcode} onClick={onIrAVerificar}>
                            {estado.conectado ? 'Diagnóstico' : 'Probar escáner'}
                        </SigiButton>
                    ) : (
                        <Link href={route('bienes.escaner.index', { modo: 'verificar' })}>
                            <SigiButton variant="secondary" icon={ScanBarcode}>
                                {estado.conectado ? 'Diagnóstico' : 'Probar escáner'}
                            </SigiButton>
                        </Link>
                    ))}
            </div>
        </div>
    );
}
