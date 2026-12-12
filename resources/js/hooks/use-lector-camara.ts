import { useCallback, useEffect, useRef, useState } from 'react';

interface DetectedBarcode {
    rawValue?: string;
}

interface BarcodeDetectorInstance {
    detect(source: HTMLVideoElement): Promise<DetectedBarcode[]>;
}

declare global {
    interface Window {
        BarcodeDetector?: new (options?: { formats: string[] }) => BarcodeDetectorInstance;
    }
}

export function useLectorCamara(onCodigoDetectado: (codigo: string) => void) {
    const videoRef = useRef<HTMLVideoElement | null>(null);
    const streamRef = useRef<MediaStream | null>(null);
    const timerRef = useRef<number | null>(null);
    const ultimoCodigoRef = useRef<{ codigo: string; instante: number }>({ codigo: '', instante: 0 });

    const [activa, setActiva] = useState(false);
    const [errorCamara, setErrorCamara] = useState<string | null>(null);

    const detener = useCallback(() => {
        if (timerRef.current !== null) {
            window.clearInterval(timerRef.current);
            timerRef.current = null;
        }
        if (streamRef.current) {
            streamRef.current.getTracks().forEach((t) => t.stop());
            streamRef.current = null;
        }
        setActiva(false);
    }, []);

    const iniciar = useCallback(async () => {
        setErrorCamara(null);

        if (typeof navigator === 'undefined' || !navigator.mediaDevices?.getUserMedia) {
            setErrorCamara('Este navegador o contexto no permite abrir la cámara directamente. Use el lector HID Bluetooth/USB o digite el código.');
            return;
        }

        if (typeof window === 'undefined' || !window.BarcodeDetector) {
            setErrorCamara(
                'Su navegador móvil no incluye BarcodeDetector nativo (disponible en Chrome/Edge Android). Puede usar el escáner HBAPOS U2-B por Bluetooth/USB o el lector del teclado móvil.',
            );
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            streamRef.current = stream;
            setActiva(true);

            requestAnimationFrame(() => {
                if (videoRef.current) {
                    videoRef.current.srcObject = stream;
                    void videoRef.current.play();
                }
            });

            const detector = new window.BarcodeDetector({
                formats: ['code_128', 'code_39', 'ean_13', 'qr_code'],
            });

            timerRef.current = window.setInterval(async () => {
                const videoEl = videoRef.current;
                if (!videoEl || videoEl.readyState < 2) {
                    return;
                }
                try {
                    const hallazgos = await detector.detect(videoEl);
                    const valor = hallazgos[0]?.rawValue?.trim();
                    if (!valor) {
                        return;
                    }
                    const ahora = Date.now();
                    if (ultimoCodigoRef.current.codigo === valor && ahora - ultimoCodigoRef.current.instante < 1800) {
                        return;
                    }
                    ultimoCodigoRef.current = { codigo: valor, instante: ahora };
                    onCodigoDetectado(valor);
                } catch {
                    // Continuar ciclo de lectura en siguiente fotograma
                }
            }, 320);
        } catch {
            setErrorCamara('No se pudo acceder a la cámara trasera. Verifique los permisos del navegador o utilice el escáner HID.');
            detener();
        }
    }, [detener, onCodigoDetectado]);

    useEffect(() => {
        return () => {
            detener();
        };
    }, [detener]);

    return {
        videoRef,
        camaraActiva: activa,
        errorCamara,
        iniciarCamara: iniciar,
        detenerCamara: detener,
    };
}
