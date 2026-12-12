import { SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

/**
 * Bienes Patrimoniales es local y de un solo usuario: no hay login, roles ni permisos.
 * Se conserva la misma forma (can / canAny) para que las pantallas no cambien: todo está habilitado.
 */
export function useSigiPermisos() {
    const { flash } = usePage<SharedData>().props;

    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    const can = useCallback((_permiso: string): boolean => true, []);
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    const canAny = useCallback((_permisos: string[]): boolean => true, []);

    return { flash, can, canAny };
}
