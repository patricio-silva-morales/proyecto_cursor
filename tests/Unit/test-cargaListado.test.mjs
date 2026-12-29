import assert from 'node:assert/strict';
import test from 'node:test';
import { crearControlCargaListado } from '../../src/lib/cargaListado.js';

function esperar(ms) {
    return new Promise((resolve) => {
        setTimeout(resolve, ms);
    });
}

await test('L1 dos lecturas solapadas con retardo invertido — gana la consulta reciente', async () => {
    const control = crearControlCargaListado();
    let filasMostradas = [];
    let cargando = false;

    const primera = control.ejecutar(
        async () => {
            await esperar(40);
            return { ok: true, data: [{ id: 1, codigo: 'VIEJA' }], meta: null };
        },
        {
            onStart: () => {
                cargando = true;
            },
            onFinally: () => {
                cargando = false;
            },
            onResult: (resultado) => {
                filasMostradas = resultado.data;
            },
        },
    );

    await esperar(5);

    const segunda = control.ejecutar(
        async () => {
            await esperar(5);
            return { ok: true, data: [{ id: 2, codigo: 'NUEVA' }], meta: null };
        },
        {
            onStart: () => {
                cargando = true;
            },
            onFinally: () => {
                cargando = false;
            },
            onResult: (resultado) => {
                filasMostradas = resultado.data;
            },
        },
    );

    await Promise.all([primera, segunda]);

    assert.deepEqual(filasMostradas, [{ id: 2, codigo: 'NUEVA' }]);
    assert.equal(cargando, false);
});

await test('L1b abort no deja cargando true ni aplica error de consulta abortada', async () => {
    const control = crearControlCargaListado();
    let cargando = false;
    let errorListado = 'inicial';
    let filas = [{ id: 0 }];

    const lenta = control.ejecutar(
        async () => {
            await esperar(50);
            return {
                ok: false,
                kind: 'connection',
                message: 'No se pudo conectar con el servidor.',
            };
        },
        {
            onStart: () => {
                cargando = true;
                errorListado = '';
            },
            onFinally: () => {
                cargando = false;
            },
            onResult: (resultado) => {
                filas = [];
                errorListado = resultado.message;
            },
        },
    );

    await esperar(5);

    await control.ejecutar(
        async () => ({ ok: true, data: [{ id: 9 }], meta: null }),
        {
            onStart: () => {
                cargando = true;
                errorListado = '';
            },
            onFinally: () => {
                cargando = false;
            },
            onResult: (resultado) => {
                filas = resultado.data;
                errorListado = '';
            },
        },
    );

    await lenta;

    assert.deepEqual(filas, [{ id: 9 }]);
    assert.equal(errorListado, '');
    assert.equal(cargando, false);
});

await test('F1–F2 patrón guardar: fallo conserva valores y un solo reintento manual', async () => {
    const valores = { codigo: 'ADM-99', nombre: 'Prueba' };
    let guardando = false;
    let errorOperacion = '';
    let mensajeExito = '';
    let formularioCerrado = false;
    let llamadas = 0;
    let reintento = null;

    async function guardar() {
        guardando = true;
        errorOperacion = '';
        mensajeExito = '';
        reintento = null;

        llamadas += 1;
        const resultado =
            llamadas === 1
                ? {
                      ok: false,
                      kind: 'http',
                      status: 500,
                      message: 'Error HTTP 500.',
                  }
                : { ok: true, data: { id: 1, ...valores } };

        if (!resultado.ok) {
            guardando = false;
            errorOperacion = resultado.message;
            reintento = () => guardar();
            return;
        }

        mensajeExito = 'Unidad creada.';
        formularioCerrado = true;
        guardando = false;
    }

    await guardar();

    assert.equal(llamadas, 1);
    assert.equal(guardando, false);
    assert.equal(mensajeExito, '');
    assert.equal(formularioCerrado, false);
    assert.match(errorOperacion, /500/);
    assert.equal(typeof reintento, 'function');

    await reintento();

    assert.equal(llamadas, 2);
    assert.equal(mensajeExito, 'Unidad creada.');
    assert.equal(formularioCerrado, true);
});
