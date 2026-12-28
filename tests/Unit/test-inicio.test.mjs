import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const welcome = readFileSync(
    new URL('../../resources/js/pages/Welcome.vue', import.meta.url),
    'utf8',
);
const menu = readFileSync(
    new URL('../../src/components/AppMenu.vue', import.meta.url),
    'utf8',
);
const layout = readFileSync(
    new URL('../../src/layouts/AppLayout.vue', import.meta.url),
    'utf8',
);

await test('IU1 Welcome shows the Inicio title, short text and module links', () => {
    assert.match(welcome, /<h1 class="unidades-titulo">Inicio<\/h1>/);
    assert.match(
        welcome,
        /Desde aquí puedes administrar las unidades y consultar las\s+solicitudes\./,
    );
    assert.match(welcome, /href="\/unidades"/);
    assert.match(welcome, /Administrar unidades/);
    assert.match(welcome, /href="\/solicitudes"/);
    assert.match(welcome, /Consultar solicitudes/);
});

await test('IU2 Welcome does not render lists, forms or indicators', () => {
    assert.doesNotMatch(welcome, /<form/);
    assert.doesNotMatch(welcome, /UnidadesTable|SolicitudesTable|UnidadForm/);
    assert.doesNotMatch(welcome, /Nueva unidad|Nueva solicitud/);
    assert.doesNotMatch(welcome, /indicador/i);
});

await test('IU3 AppMenu marks Inicio as the current section on /', () => {
    assert.match(menu, /href: '\/', etiqueta: 'Inicio', seccion: 'inicio'/);
    assert.match(menu, /return 'inicio'/);
    assert.match(menu, /aria-current/);
    assert.match(menu, /Actual/);
});

await test('IU5 AppMenu lists Responsables between Unidades and Solicitudes', () => {
    assert.match(menu, /href: '\/responsables'/);
    assert.match(menu, /etiqueta: 'Responsables'/);
    assert.match(menu, /seccion: 'responsables'/);
    assert.match(
        menu,
        /etiqueta: 'Unidades'[\s\S]*etiqueta: 'Responsables'[\s\S]*etiqueta: 'Solicitudes'/,
    );
});

await test('IU6 Welcome keeps Inicio without a responsables shortcut', () => {
    assert.doesNotMatch(welcome, /href="\/responsables"/);
    assert.doesNotMatch(welcome, /Responsables/);
});

await test('IU4 AppLayout shows the app name, menu and content slot', () => {
    assert.match(layout, /Gestión de Solicitudes/);
    assert.match(layout, /<AppMenu/);
    assert.match(layout, /<slot \/>/);
});
