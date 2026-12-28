import { terminoBusqueda } from '../unidades.js';
import { requestUnidades } from './unidadesApi.js';

export function listarResponsables(termino = '', opciones = {}) {
    const params = new URLSearchParams();
    const consulta = terminoBusqueda(termino);

    if (consulta !== '') {
        params.set('q', consulta);
    }

    params.set('activo', opciones.activo || 'todos');
    params.set('page', String(opciones.page || 1));
    params.set('per_page', String(opciones.perPage || 10));

    return requestUnidades(`/api/responsables?${params.toString()}`);
}

export function crearResponsable(payload) {
    return requestUnidades('/api/responsables', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });
}

export function cambiarEstadoResponsable(id, activo) {
    return requestUnidades(`/api/responsables/${id}/estado`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ activo }),
    });
}
