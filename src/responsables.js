export const LONGITUD_NOMBRE = 100;

export function etiquetaActividad(activo) {
    return activo ? 'Activo' : 'Inactivo';
}

export function etiquetaResponsableSolicitud(responsable) {
    if (!responsable) {
        return 'Sin asignar';
    }

    return responsable.nombre;
}
