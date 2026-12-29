import { terminoBusqueda } from '../unidades.js';
import { requestJson } from './httpClient.js';

export { requestJson as requestUnidades };

export function listarUnidades(q = '', opciones = {}) {
    const params = new URLSearchParams();
    const termino = terminoBusqueda(q);
    const estado = opciones.estado || 'todas';
    const page = opciones.page || 1;
    const perPage = opciones.perPage || 10;
    const { signal } = opciones;

    if (termino !== '') {
        params.set('q', termino);
    }

    params.set('estado', estado);
    params.set('page', String(page));
    params.set('per_page', String(perPage));

    return requestJson(
        `/api/unidades?${params.toString()}`,
        signal ? { signal } : {},
    );
}

export function crearUnidad(payload) {
    return requestJson('/api/unidades', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });
}

export function actualizarUnidad(id, payload) {
    return requestJson(`/api/unidades/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });
}

export function cambiarEstadoUnidad(id, activa) {
    return requestJson(`/api/unidades/${id}/estado`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ activa }),
    });
}
