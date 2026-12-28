import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import {
    etiquetaActividad,
    etiquetaResponsableSolicitud,
} from '../../src/responsables.js';
import {
    cambiarEstadoResponsable,
    crearResponsable,
    listarResponsables,
} from '../../src/services/responsablesApi.js';
import { asignarResponsableSolicitud } from '../../src/services/solicitudesApi.js';

await test('RU1 listarResponsables sends q, activo, page and per_page with defaults', async () => {
    const urls = [];

    globalThis.fetch = async (url) => {
        urls.push(url instanceof Request ? url.url : `${url}`);

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: [], meta: {} }),
        };
    };

    await listarResponsables();
    await listarResponsables(' demo ', {
        activo: 'activos',
        page: 2,
        perPage: 25,
    });

    assert.equal(urls[0], '/api/responsables?activo=todos&page=1&per_page=10');
    assert.equal(
        urls[1],
        '/api/responsables?q=demo&activo=activos&page=2&per_page=25',
    );
});

await test('RU2 crearResponsable posts JSON with nombre', async () => {
    const llamadas = [];

    globalThis.fetch = async (url, options) => {
        llamadas.push({
            url: url instanceof Request ? url.url : `${url}`,
            options,
        });

        return {
            ok: true,
            status: 201,
            json: async () => ({ data: { id: 1 } }),
        };
    };

    await crearResponsable({ nombre: 'Responsable Demo' });

    assert.equal(llamadas[0].url, '/api/responsables');
    assert.equal(llamadas[0].options.method, 'POST');
    assert.deepEqual(JSON.parse(llamadas[0].options.body), {
        nombre: 'Responsable Demo',
    });
});

await test('RU3 cambiarEstadoResponsable patches activo', async () => {
    const llamadas = [];

    globalThis.fetch = async (url, options) => {
        llamadas.push({
            url: url instanceof Request ? url.url : `${url}`,
            options,
        });

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: { id: 2, activo: false } }),
        };
    };

    await cambiarEstadoResponsable(2, false);

    assert.equal(llamadas[0].url, '/api/responsables/2/estado');
    assert.equal(llamadas[0].options.method, 'PATCH');
    assert.deepEqual(JSON.parse(llamadas[0].options.body), {
        activo: false,
    });
});

await test('RU4 asignarResponsableSolicitud patches responsable_id', async () => {
    const llamadas = [];

    globalThis.fetch = async (url, options) => {
        llamadas.push({
            url: url instanceof Request ? url.url : `${url}`,
            options,
        });

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: { id: 5 } }),
        };
    };

    await asignarResponsableSolicitud(5, 3);

    assert.equal(llamadas[0].url, '/api/solicitudes/5/responsable');
    assert.equal(llamadas[0].options.method, 'PATCH');
    assert.deepEqual(JSON.parse(llamadas[0].options.body), {
        responsable_id: 3,
    });
});

await test('RU5 listarResponsables can request only inactive records', async () => {
    const urls = [];

    globalThis.fetch = async (url) => {
        urls.push(url instanceof Request ? url.url : `${url}`);

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: [], meta: {} }),
        };
    };

    await listarResponsables('', { activo: 'inactivos', perPage: 50 });

    assert.equal(
        urls[0],
        '/api/responsables?activo=inactivos&page=1&per_page=50',
    );
});

await test('RU6 etiquetaResponsableSolicitud shows Sin asignar or nombre', () => {
    assert.equal(etiquetaResponsableSolicitud(null), 'Sin asignar');
    assert.equal(
        etiquetaResponsableSolicitud({
            id: 1,
            nombre: 'Ana',
            activo: true,
        }),
        'Ana',
    );
    assert.equal(
        etiquetaResponsableSolicitud({
            id: 2,
            nombre: 'Luis',
            activo: false,
        }),
        'Luis',
    );
    assert.equal(etiquetaActividad(true), 'Activo');
    assert.equal(etiquetaActividad(false), 'Inactivo');
});

await test('RU7 ResponsablesPanel registers searches filters and confirms deactivate', () => {
    const fuente = readFileSync(
        new URL('../../src/components/ResponsablesPanel.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /Nuevo responsable/);
    assert.match(fuente, /listarResponsables/);
    assert.match(fuente, /filtroActivo/);
    assert.match(fuente, /Paginacion/);
    assert.match(fuente, /Desactivar responsable/);
    assert.match(fuente, /pedirConfirmacion/);
    assert.match(fuente, /pagina\.value = 1/);
    assert.doesNotMatch(fuente, /window\.(alert|confirm|prompt)/);
});

await test('RU8 ResponsablesTable shows nombre estado and toggle action', () => {
    const fuente = readFileSync(
        new URL('../../src/components/ResponsablesTable.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /Nombre/);
    assert.match(fuente, /Estado/);
    assert.match(fuente, /Desactivar/);
    assert.match(fuente, /Activar/);
});

await test('RU9 SelectorResponsables lists only active responsables with search', () => {
    const fuente = readFileSync(
        new URL(
            '../../src/components/SelectorResponsables.vue',
            import.meta.url,
        ),
        'utf8',
    );

    assert.match(fuente, /activo: 'activos'/);
    assert.match(fuente, /listarResponsables/);
    assert.match(fuente, /Paginacion/);
    assert.match(fuente, /terminoBusqueda/);
});

await test('RU10 SolicitudDetalle assigns with confirmation and hides action when closed', () => {
    const fuente = readFileSync(
        new URL('../../src/components/SolicitudDetalle.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /asignarResponsableSolicitud/);
    assert.match(fuente, /Asignar responsable/);
    assert.match(fuente, /Reasignar responsable/);
    assert.match(fuente, /pedirConfirmacion/);
    assert.match(fuente, /admiteAsignacion/);
    assert.match(fuente, /cerrada/);
    assert.match(fuente, /inactivo/);
    assert.match(fuente, /if \(!aceptada\)/);
    assert.doesNotMatch(fuente, /window\.(alert|confirm|prompt)/);
});

await test('RU11 SolicitudesPanel labels inactive responsables and resets page on filter', () => {
    const fuente = readFileSync(
        new URL('../../src/components/SolicitudesPanel.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /filtroResponsable/);
    assert.match(fuente, /sin_asignar/);
    assert.match(fuente, /\(inactivo\)/);
    assert.match(fuente, /pagina\.value = 1/);
    assert.match(fuente, /responsableInicial/);
});

await test('RU12 AppMenu includes Responsables route and section', () => {
    const fuente = readFileSync(
        new URL('../../src/components/AppMenu.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /href: '\/responsables'/);
    assert.match(fuente, /etiqueta: 'Responsables'/);
    assert.match(fuente, /seccion: 'responsables'/);
    assert.match(fuente, /return 'responsables'/);
});

await test('RU13 confirmacion.js treats /responsables as internal navigation', () => {
    const fuente = readFileSync(
        new URL('../../src/confirmacion.js', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /url\.pathname === '\/responsables'/);
});

await test('RU14 ResponsableForm keeps field errors and blocks double submit while saving', () => {
    const fuente = readFileSync(
        new URL('../../src/components/ResponsableForm.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /Guardar responsable/);
    assert.match(fuente, /Guardando\.\.\./);
    assert.match(fuente, /:disabled="guardando"/);
    assert.match(fuente, /mensajeCampo\('nombre'\)/);
    assert.match(fuente, /tieneCambios/);
});
