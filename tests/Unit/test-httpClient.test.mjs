import assert from 'node:assert/strict';
import test from 'node:test';
import { requestJson } from '../../src/services/httpClient.js';

await test('requestJson devuelve kind aborted ante AbortError sin mensaje de conexión', async () => {
    const originalFetch = globalThis.fetch;

    try {
        globalThis.fetch = async (_path, options) => {
            if (options?.signal) {
                options.signal.throwIfAborted();
            }

            const error = new Error('The operation was aborted.');
            error.name = 'AbortError';
            throw error;
        };

        const controlador = new AbortController();
        controlador.abort();

        const resultado = await requestJson('/api/unidades', {
            signal: controlador.signal,
        });

        assert.equal(resultado.ok, false);
        assert.equal(resultado.kind, 'aborted');
        assert.equal(resultado.message, '');
        assert.notEqual(resultado.kind, 'connection');
    } finally {
        globalThis.fetch = originalFetch;
    }
});

await test('requestJson clasifica 500 y 429 como kind http con mensaje usable', async () => {
    const originalFetch = globalThis.fetch;

    try {
        globalThis.fetch = async () => ({
            ok: false,
            status: 500,
            json: async () => ({ message: 'Error interno del servidor.' }),
        });

        const error500 = await requestJson('/api/unidades', { method: 'POST' });
        assert.equal(error500.ok, false);
        assert.equal(error500.kind, 'http');
        assert.equal(error500.status, 500);
        assert.equal(error500.message, 'Error interno del servidor.');

        globalThis.fetch = async () => ({
            ok: false,
            status: 429,
            json: async () => null,
        });

        const error429 = await requestJson('/api/unidades');
        assert.equal(error429.ok, false);
        assert.equal(error429.kind, 'http');
        assert.equal(error429.status, 429);
        assert.equal(error429.message, 'Error HTTP 429.');
    } finally {
        globalThis.fetch = originalFetch;
    }
});

await test('listarUnidades reenvía signal al fetch', async () => {
    const originalFetch = globalThis.fetch;
    const { listarUnidades } =
        await import('../../src/services/unidadesApi.js');

    try {
        let signalRecibido = null;

        globalThis.fetch = async (_path, options) => {
            signalRecibido = options.signal;
            return {
                ok: true,
                status: 200,
                json: async () => ({ data: [] }),
            };
        };

        const controlador = new AbortController();
        await listarUnidades('', { signal: controlador.signal });

        assert.equal(signalRecibido, controlador.signal);
    } finally {
        globalThis.fetch = originalFetch;
    }
});
