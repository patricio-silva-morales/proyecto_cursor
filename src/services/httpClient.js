const JSON_HEADERS = {
    Accept: 'application/json',
};

function validationResult(body) {
    return {
        ok: false,
        kind: 'validation',
        status: 422,
        message: body?.message || 'Los datos enviados no son válidos.',
        errors: body?.errors || {},
    };
}

function httpResult(response, body) {
    return {
        ok: false,
        kind: 'http',
        status: response.status,
        message: body?.message || `Error HTTP ${response.status}.`,
        errors: null,
    };
}

function connectionResult() {
    return {
        ok: false,
        kind: 'connection',
        status: null,
        message: 'No se pudo conectar con el servidor.',
        errors: null,
    };
}

function protocolResult(response) {
    return {
        ok: false,
        kind: 'protocol',
        status: response.status,
        message: 'La respuesta del servidor no tiene el formato esperado.',
        errors: null,
    };
}

export async function requestJson(path, options = {}) {
    let response;

    try {
        response = await fetch(path, {
            ...options,
            headers: {
                ...JSON_HEADERS,
                ...options.headers,
            },
        });
    } catch (error) {
        if (error?.name === 'AbortError') {
            return {
                ok: false,
                kind: 'aborted',
                status: null,
                message: '',
                errors: null,
            };
        }

        return connectionResult();
    }

    let body = null;

    try {
        body = await response.json();
    } catch {
        body = null;
    }

    if (response.ok) {
        if (
            body === null ||
            typeof body !== 'object' ||
            !Object.hasOwn(body, 'data')
        ) {
            return protocolResult(response);
        }

        return {
            ok: true,
            status: response.status,
            data: body.data,
            meta: body.meta ?? null,
        };
    }

    if (response.status === 422) {
        return validationResult(body);
    }

    return httpResult(response, body);
}
