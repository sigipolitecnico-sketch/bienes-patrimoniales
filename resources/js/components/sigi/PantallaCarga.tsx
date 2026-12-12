import { useEffect, useState } from 'react';

/** Barras de un código de barras (anchos relativos) que se dibujan una a una. */
const BARRAS = [3, 1, 2, 1, 1, 3, 1, 2, 2, 1, 1, 2, 3, 1, 1, 2, 1, 3, 2, 1, 1, 1, 2, 3, 1, 2, 1, 1, 3, 1, 2, 2];
const DURACION_MS = 2600;

/**
 * Pantalla de carga: aparece cada vez que se abre o se recarga la página (no al navegar dentro
 * del sistema). Caja patrimonial trazada en línea, etiqueta con código de barras que se dibuja
 * barra por barra y línea de progreso. Sobria, sin emojis ni íconos en cajas (SISTEMA_DISENO.md).
 * Se monta una sola vez junto a la aplicación (app.tsx) y se desvanece encima de la página.
 */
export function PantallaCarga() {
    const [fase, setFase] = useState<'visible' | 'saliendo' | 'oculta'>('visible');

    useEffect(() => {
        const reducido = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        const t1 = window.setTimeout(() => setFase('saliendo'), reducido ? 400 : DURACION_MS);
        const t2 = window.setTimeout(() => setFase('oculta'), (reducido ? 400 : DURACION_MS) + 450);
        return () => {
            window.clearTimeout(t1);
            window.clearTimeout(t2);
        };
    }, []);

    if (fase === 'oculta') return null;

    let x = 0;
    const barras = BARRAS.map((ancho, i) => {
        const barra = { x, ancho, i };
        x += ancho + (i % 3 === 0 ? 2 : 1.5);
        return barra;
    });
    const anchoTotal = x;

    return (
        <>
            <style>{`
                @keyframes bp-trazo { to { stroke-dashoffset: 0; } }
                @keyframes bp-barra { from { transform: scaleY(0); opacity: 0; } to { transform: scaleY(1); opacity: 1; } }
                @keyframes bp-aparecer { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
                @keyframes bp-progreso { from { transform: scaleX(0); } to { transform: scaleX(1); } }
                .bp-trazo { stroke-dasharray: 620; stroke-dashoffset: 620; animation: bp-trazo 1.1s cubic-bezier(.65,0,.35,1) forwards; }
                .bp-barra { transform-origin: bottom; transform: scaleY(0); animation: bp-barra .28s ease-out forwards; }
                .bp-aparecer { opacity: 0; animation: bp-aparecer .6s ease-out forwards; }
                .bp-progreso { transform-origin: left; transform: scaleX(0); animation: bp-progreso ${DURACION_MS - 300}ms cubic-bezier(.4,0,.2,1) forwards; }
                @media (prefers-reduced-motion: reduce) {
                    .bp-trazo, .bp-barra, .bp-aparecer, .bp-progreso { animation-duration: 1ms !important; animation-delay: 0ms !important; }
                }
            `}</style>

            <div
                className={`bg-shell text-ink fixed inset-0 z-[100] flex flex-col items-center justify-center px-6 transition-opacity duration-[450ms] select-none ${fase === 'saliendo' ? 'pointer-events-none opacity-0' : 'opacity-100'}`}
                aria-busy="true"
                role="status"
            >
                <svg width="220" height="190" viewBox="0 0 220 190" fill="none" role="img" aria-label="Bienes Patrimoniales">
                    {/* Caja patrimonial en perspectiva */}
                    <path
                        className="bp-trazo"
                        d="M30 62 L110 28 L190 62 L190 150 L110 184 L30 150 Z"
                        stroke="currentColor"
                        strokeWidth="1.6"
                        strokeLinejoin="round"
                    />
                    <path
                        className="bp-trazo"
                        style={{ animationDelay: '.25s' }}
                        d="M30 62 L110 96 L190 62 M110 96 L110 184"
                        stroke="currentColor"
                        strokeWidth="1.6"
                        strokeLinejoin="round"
                        opacity=".55"
                    />

                    {/* Etiqueta con código de barras sobre la cara frontal */}
                    <g transform="translate(46 104) skewY(23)">
                        <rect
                            className="bp-trazo"
                            style={{ animationDelay: '.55s' }}
                            x="0"
                            y="0"
                            width="52"
                            height="34"
                            rx="2"
                            stroke="#0070F3"
                            strokeWidth="1.3"
                        />
                    </g>
                    <g transform={`translate(${50} 108) skewY(23) scale(${44 / anchoTotal} 1)`}>
                        {barras.map((b) => (
                            <rect
                                key={b.i}
                                className="bp-barra"
                                style={{ animationDelay: `${0.85 + b.i * 0.025}s` }}
                                x={b.x}
                                y="0"
                                width={b.ancho}
                                height="22"
                                fill="currentColor"
                            />
                        ))}
                        {/* Línea de lectura: animación SVG nativa para que siga la inclinación de la etiqueta */}
                        <rect x="-2" y="-2" width="2.4" height="26" fill="#0070F3" opacity="0">
                            <animate attributeName="x" from="-2" to={anchoTotal} begin="1.55s" dur="1.2s" fill="freeze" />
                            <animate attributeName="opacity" values="0;1;1;0" keyTimes="0;0.15;0.85;1" begin="1.55s" dur="1.2s" fill="freeze" />
                        </rect>
                    </g>
                </svg>

                <div className="bp-aparecer mt-6 text-center" style={{ animationDelay: '.9s' }}>
                    <h1 className="text-[22px] font-semibold tracking-tight">Bienes Patrimoniales</h1>
                    <p className="text-mute mt-1 text-[13px]">I.E. Politécnico Rafael Santiago Loayza Guevara</p>
                </div>

                <div className="bg-line mt-8 h-[2px] w-48 overflow-hidden rounded-full" aria-hidden="true">
                    <div className="bp-progreso h-full w-full bg-[#0070F3]" />
                </div>
                <p className="bp-aparecer text-mute mt-3 text-[12px]" style={{ animationDelay: '1.2s' }}>
                    Preparando el inventario…
                </p>
            </div>
        </>
    );
}
