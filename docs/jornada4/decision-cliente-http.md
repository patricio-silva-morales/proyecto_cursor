# Decisión: módulo `httpClient.js` y `requestJson`

**Jornada 4 · Bloque 10 (documentación) · Implementación prevista Bloque 11**  
Rama de trabajo: `j4/calidad-modernizacion`. Contexto Bloque 8: commit `648e0f3` (`protocol`). CI j4: commit `9bc0cca`.

## Contexto

El laboratorio concentra el transporte JSON de las tres APIs de catálogo en una función exportada como **`requestUnidades`** desde `src/services/unidadesApi.js`, aunque también la usan **responsables** y **solicitudes**. Eso resolvió DRY en j3 pero generó deuda de **nombrado y ubicación** (**H-03**, prioridad **P2** en [`informe-auditor-inicial.md`](informe-auditor-inicial.md)).

Bloque 8 corrigió la semántica de éxito (`kind: 'protocol'`) sin mover archivos ([`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md)). Bloque 11 aborda solo la **extracción estructural** con paridad de comportamiento.

## Decisión

| Aspecto         | Elección                                                              | Motivo                                                                                                                                               |
| --------------- | --------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| Archivo         | `src/services/httpClient.js`                                          | Nombre explícito: capa de transporte, no dominio «unidades». Vive junto a `*Api.js` sin nueva carpeta ni paquete.                                    |
| Función pública | `requestJson(path, options)`                                          | Describe la operación (petición + parseo JSON + resultado normalizado), independiente del recurso REST.                                              |
| APIs de dominio | Siguen en `unidadesApi.js`, `responsablesApi.js`, `solicitudesApi.js` | URLs, query y bodies son responsabilidad de cada módulo; el cliente no conoce reglas de negocio.                                                     |
| Transición      | `requestUnidades` reexportado desde `unidadesApi.js`                  | Compatibilidad con tests (`test-unidadesApi.test.mjs`) y docs que aún citan el nombre legacy; evita un solo commit que rompa todos los importadores. |

### Alternativas consideradas y descartadas

| Alternativa                                | Por qué no                                                                                                     |
| ------------------------------------------ | -------------------------------------------------------------------------------------------------------------- |
| `apiClient.js`                             | Válido; se prefirió `httpClient` para no confundir con «cliente de la API REST completa» ni con capas backend. |
| Renombrar en caliente solo en consumidores | Rompe trazabilidad en docs j3 y aumenta diff en paneles sin beneficio.                                         |
| Mantener todo en `unidadesApi.js`          | Deja H-03 abierto; cambios en 422/protocolo siguen asociados al módulo equivocado.                             |

## Qué **no** se hace en Bloque 11

1. **No** se añade **axios**, **ky**, **ofetch** ni dependencias npm/composer para HTTP.
2. **No** se crea una capa genérica de negocio (servicios «Application», repositorios, hooks de caché).
3. **No** se centralizan URLs de los tres dominios en el cliente HTTP (cada `*Api.js` conserva sus rutas).
4. **No** se amplía el contrato de éxito a **204** ni cuerpos vacíos; sigue la exclusión de [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md).
5. **No** se cambian contratos Laravel ni la forma de los errores 422.
6. **No** se introduce `src/utils/http*.js` paralelo al cliente (utilidades sueltas fuera de `httpClient.js`).

## Compatibilidad H-03 y P2

| Elemento                              | Antes (H-03)                                         | Después (Bloque 11)                                                                          |
| ------------------------------------- | ---------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| Punto único de cambio para `kind`     | `requestUnidades` en `unidadesApi.js`                | `requestJson` en `httpClient.js`                                                             |
| Consumidores responsables/solicitudes | `import { requestUnidades } from './unidadesApi.js'` | `import { requestJson } from './httpClient.js'` (recomendado) o import vía reexport temporal |
| Pruebas de transporte                 | U6 / U6b en `test-unidadesApi.test.mjs`              | Mismos casos verdes; nombre de import según [`plan-modernizacion.md`](plan-modernizacion.md) |
| Paneles Vue                           | `resultado.ok`, `resultado.kind`                     | Sin cambio de forma del objeto                                                               |

H-03 queda **cerrado** cuando el transporte vive en `httpClient.js` y los `*Api.js` solo orquestan dominio. P2 en auditoría citaba `apiClient.js` como nombre orientativo; la decisión operativa del proyecto es **`httpClient.js`** + **`requestJson`** (mini-spec Bloque 11).

## Reversión

Si el Bloque 11 ya está integrado en un commit dedicado (p. ej. mensaje tipo «j4: extraer httpClient / modernización HTTP»):

### Pasos

1. Identificar el commit de implementación Bloque 11 (`git log --oneline` en `j4/calidad-modernizacion`).
2. Revertir sin reescribir historia publicada:  
   `git revert <sha-bloque-11> -m 1`  
   (ajustar si el commit es merge; en commit simple, omitir `-m`).
3. Resolver conflictos si hubo cambios posteriores tocando los mismos archivos.
4. Verificar: `node --test tests/Unit/*.test.mjs`, `composer ci:check`, `npm run build`.

### Archivos típicamente afectados por el refactor (referencia pre/post)

| Archivo                                | Efecto del revert                                                     |
| -------------------------------------- | --------------------------------------------------------------------- |
| `src/services/httpClient.js`           | Eliminado (vuelve lógica a `unidadesApi.js`)                          |
| `src/services/unidadesApi.js`          | Restaura `requestUnidades` inline y exports de dominio                |
| `src/services/responsablesApi.js`      | Import de `requestUnidades` desde `unidadesApi.js`                    |
| `src/services/solicitudesApi.js`       | Idem                                                                  |
| `tests/Unit/test-unidadesApi.test.mjs` | Imports / suite según estado pre-Bloque 11                            |
| `tests/Unit/test-httpClient.test.mjs`  | Eliminado si se creó en Bloque 11                                     |
| `docs/arquitectura.md`                 | Restaurar párrafo que apuntaba solo a `unidadesApi` (si se actualizó) |

**No** se revierten en bloque los commits `648e0f3` (protocol) ni `9bc0cca` (CI) salvo que el revert de Bloque 11 entre en conflicto; la semántica `protocol` debe permanecer tras un revert estructural correcto.

## Documentos relacionados

- [`AGENTS.md`](../../AGENTS.md) — SQLite, sin paquetes nuevos, sin `migrate:fresh`.
- [`mini-spec-modernizacion-http-j4.md`](../especificaciones/mini-spec-modernizacion-http-j4.md) — contrato del hito.
- [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md) — semántica `kind` y exclusión 204.
- [`plan-modernizacion.md`](plan-modernizacion.md) — orden de implementación Bloque 11.
