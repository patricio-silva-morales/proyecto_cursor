/**
 * Serializa cargas de listado: aborta la petición anterior y descarta
 * resultados obsoletos (R1) sin dejar cargando colgado (R2).
 */
export function crearControlCargaListado() {
    let generation = 0;
    let abortController = null;

    /**
     * @param {(signal: AbortSignal) => Promise<unknown>} fetcher
     * @param {{
     *   onStart?: () => void,
     *   onFinally?: () => void,
     *   onResult?: (resultado: unknown) => void,
     * }} [hooks]
     * @returns {Promise<{ aplicado: boolean, resultado?: unknown }>}
     */
    async function ejecutar(fetcher, hooks = {}) {
        if (abortController) {
            abortController.abort();
        }

        const gen = ++generation;
        abortController = new AbortController();
        const { signal } = abortController;

        hooks.onStart?.();

        try {
            const resultado = await fetcher(signal);

            if (gen !== generation) {
                return { aplicado: false };
            }

            if (
                resultado &&
                typeof resultado === 'object' &&
                resultado.ok === false &&
                resultado.kind === 'aborted'
            ) {
                return { aplicado: false };
            }

            hooks.onResult?.(resultado);
            return { aplicado: true, resultado };
        } finally {
            if (gen === generation) {
                hooks.onFinally?.();
            }
        }
    }

    return { ejecutar };
}
