import { requestJson } from './httpClient.js';

export function listarSolicitudes(opciones = {}) {
    const params = new URLSearchParams();
    params.set('estado', opciones.estado || 'todas');
    params.set('responsable', opciones.responsable || 'todos');
    params.set('page', String(opciones.page || 1));
    params.set('per_page', String(opciones.perPage || 10));

    return requestJson(`/api/solicitudes?${params.toString()}`);
}

export function obtenerSolicitud(id) {
    return requestJson(`/api/solicitudes/${id}`);
}

export function crearSolicitud(payload) {
    return requestJson('/api/solicitudes', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });
}

export function cambiarEstadoSolicitud(id, estado) {
    return requestJson(`/api/solicitudes/${id}/estado`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ estado }),
    });
}

export function asignarResponsableSolicitud(id, responsableId) {
    return requestJson(`/api/solicitudes/${id}/responsable`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ responsable_id: responsableId }),
    });
}
