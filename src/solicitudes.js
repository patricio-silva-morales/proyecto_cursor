export const LONGITUD_TITULO = 50;
export const LONGITUD_DESCRIPCION = 255;

export const ETIQUETAS_TIPO = {
    mantenimiento: 'Mantenimiento',
    insumos: 'Insumos',
};

export const ETIQUETAS_ESTADO = {
    pendiente: 'Pendiente',
    en_proceso: 'En proceso',
    cerrada: 'Cerrada',
};

export function etiquetaTipo(tipo) {
    return ETIQUETAS_TIPO[tipo] ?? tipo;
}

export function etiquetaEstado(estado) {
    return ETIQUETAS_ESTADO[estado] ?? estado;
}

export function consultaListado(busqueda = '') {
    const params = new URLSearchParams(
        busqueda.startsWith('?') ? busqueda.slice(1) : busqueda,
    );
    const estado = params.get('estado') || 'todas';
    const page = Number(params.get('page') || 1);
    const perPage = Number(params.get('per_page') || 10);

    const responsable = params.get('responsable') || 'todos';
    const responsableValido =
        responsable === 'todos' ||
        responsable === 'sin_asignar' ||
        (/^\d+$/.test(responsable) && Number(responsable) >= 1)
            ? responsable
            : 'todos';

    return {
        estado: ['todas', 'pendiente', 'en_proceso', 'cerrada'].includes(estado)
            ? estado
            : 'todas',
        responsable: responsableValido,
        page: Number.isInteger(page) && page >= 1 ? page : 1,
        perPage: [10, 25, 50].includes(perPage) ? perPage : 10,
    };
}

/**
 * Tras conocer el catálogo de responsables, descarta ids de filtro inexistentes
 * (p. ej. bookmark ?responsable=999) hacia `todos`, sin alterar `sin_asignar`.
 *
 * @param {string} responsable
 * @param {number[]} idsEnCatalogo
 */
export function responsableFiltroTrasCatalogo(responsable, idsEnCatalogo) {
    if (responsable === 'todos' || responsable === 'sin_asignar') {
        return responsable;
    }

    if (!/^\d+$/.test(responsable) || Number(responsable) < 1) {
        return 'todos';
    }

    const id = Number(responsable);

    if (!idsEnCatalogo.includes(id)) {
        return 'todos';
    }

    return responsable;
}

export function queryListado({ estado, responsable, page, perPage }) {
    const params = new URLSearchParams();
    params.set('estado', estado || 'todas');
    params.set('responsable', responsable || 'todos');
    params.set('page', String(page || 1));
    params.set('per_page', String(perPage || 10));

    return params.toString();
}
