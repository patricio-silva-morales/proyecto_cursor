# Plan de correcciones — cliente HTTP (Bloque 8)

**Repositorio:** `c:\Proyectos\Cursor-ia\proyecto1`  
**Rama prevista:** `j4/calidad-modernizacion`  
**Documentador:** Bloque 7  
**Implementador:** Bloque 8  
**Auditor:** revisión del plan (Bloque 7) y del diff + pruebas (tras Bloque 8)

---

## Objetivo

Corregir el defecto por el cual HTTP **200/201** con cuerpo no JSON o sin propiedad `data` se devuelve al consumidor como **`ok: true`**, según [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md).

**No** cambiar contratos del servidor (422, rutas, Resources). **No** extraer cliente común en este hito (reservado Bloque 11).

---

## Defecto demostrado

**Archivo:** `src/services/unidadesApi.js`  
**Función:** `requestUnidades`  
**Importadores:** `responsablesApi.js`, `solicitudesApi.js` (misma función).

Tras `response.json()` (o `body = null` si falla el parse), cualquier `response.ok` devuelve éxito aunque no haya `data`:

```60:66:src/services/unidadesApi.js
    if (response.ok) {
        return {
            ok: true,
            status: response.status,
            data: body?.data,
            meta: body?.meta ?? null,
        };
    }
```

| Escenario                                   | Comportamiento actual         | Comportamiento esperado (mini-spec) |
| ------------------------------------------- | ----------------------------- | ----------------------------------- |
| 200, `json()` falla → `body === null`       | `ok: true`, `data: undefined` | `ok: false`, `kind: 'protocol'`     |
| 201, JSON `{ "message": "..." }` sin `data` | `ok: true`                    | `ok: false`, `kind: 'protocol'`     |
| 200, `{ data: [...] }`                      | `ok: true`                    | Sin cambio                          |

**Evidencia j4:** U6 en `tests/Unit/test-unidadesApi.test.mjs` cubre éxito, 422, HTTP y conexión; **no** cubre JSON inválido ni 2xx sin `data`. Hallazgo **H-03** en [`auditoria-inicial.md`](auditoria-inicial.md) (deuda del cliente compartido): este Bloque 8 ataca la **falsa positividad en 2xx**; **no** confundir con renombrar/mover a `apiClient.js` (P2 / Bloque 11).

---

## Pasos ordenados (Implementador)

| Paso | Acción                                                                                                                                                                                                             | Criterio de salida                                                                                                                |
| ---- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------- |
| 1    | **Tests primero:** ampliar U6 o añadir casos en `test-unidadesApi.test.mjs` (JSON inválido, 2xx sin `data`, éxito con `data`, regresión 422/http/connection)                                                       | `node --test tests/Unit/test-unidadesApi.test.mjs` **falla** en casos nuevos antes del fix                                        |
| 2    | **Fix mínimo** en `requestUnidades`: si `response.ok` y (`body === null` o falta `data` cuando corresponde contrato Resource estándar), devolver objeto `protocol` en español; si hay `data`, mantener rama actual | Tests del paso 1 **verdes**                                                                                                       |
| 3    | **Verificar consumidores** sin cambiar firmas: `unidadesApi.js` (exportaciones), `responsablesApi.js`, `solicitudesApi.js` — solo pasan por `requestUnidades`                                                      | No requiere diff en APIs salvo import roto; ejecutar tests Node de responsables/solicitudes si existen                            |
| 4    | **Paneles Vue** (`UnidadesPanel`, `ResponsablesPanel`, `SolicitudesPanel`, detalle, selectores): **solo** si tras el fix queda un camino con `ok: true` incorrecto o mensaje vacío                                 | Bloque 4 [`aceptacion-ui.md`](aceptacion-ui.md) no reportó fallo UI por protocolo; expectativa: paneles ya tratan `!resultado.ok` |
| 5    | Actualizar fila U6 en [`docs/pruebas/test-unidades.md`](../pruebas/test-unidades.md) si se documentan subcasos `protocol`                                                                                          | Coherencia con mini-spec                                                                                                          |
| 6    | Redactar [`resultado-correcciones.md`](resultado-correcciones.md) con salidas de prueba pegadas                                                                                                                    | Trazabilidad ejecutada vs pendiente                                                                                               |

**Prohibido en este hito:** nuevo módulo cliente común; tocar `routes/api.php`, Form Requests, migraciones; `migrate:fresh` / reset; paquetes nuevos (`AGENTS.md`).

---

## Verificaciones

| Verificación                                       | Obligatoria              | Notas                                                            |
| -------------------------------------------------- | ------------------------ | ---------------------------------------------------------------- |
| `node --test tests/Unit/test-unidadesApi.test.mjs` | Sí                       | Casos nuevos + regresión U6                                      |
| `node --test tests/Unit/*.test.mjs`                | Recomendada              | Suite Node documentada (33 casos en línea base j4)               |
| `php artisan test`                                 | Opcional                 | No debería verse afectado (solo cliente JS)                      |
| `composer ci:check`                                | Opcional si tiempo       | Puede seguir en rojo por formato `docs/jornada4/*.md` (Bloque 2) |
| Migraciones                                        | No ejecutar destructivas | SQLite laboratorio intacto                                       |

---

## UI — alcance acotado

| Tema                                            | Decisión                                                                                                   |
| ----------------------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| Conservación de formularios al cancelar / error | Ya especificado en mini-spec confirmaciones; Bloque 4 no falló en esto                                     |
| Éxito falso con 200 sin `data`                  | Hueco en **cliente**; corregir `requestUnidades` suele bastar porque componentes usan `if (!resultado.ok)` |
| Mensaje al usuario para `protocol`              | Reutilizar patrón existente de `resultado.message` en paneles; sin `window.alert`                          |

---

## Entregables Bloque 8

| Entregable                                               | Responsable                 | Contenido                                                                                                   |
| -------------------------------------------------------- | --------------------------- | ----------------------------------------------------------------------------------------------------------- |
| Código + tests                                           | Implementador               | `unidadesApi.js`, `test-unidadesApi.test.mjs`, opcional `test-unidades.md`                                  |
| [`resultado-correcciones.md`](resultado-correcciones.md) | Implementador               | Objetivo, diff resumido, salida Node (y otras si corrió), limitaciones                                      |
| [`revision-correcciones.md`](revision-correcciones.md)   | Auditor                     | Conformidad con mini-spec, defecto cerrado, pruebas **ejecutadas** vs **pendientes**, observaciones menores |
| Commit local                                             | Orquestador (tras revisión) | Mensaje acorde al repositorio; **no** push salvo acuerdo                                                    |

Este plan **no** incluye commit (Bloque 7 solo documenta).

---

## Checklist Auditor — revisión del plan (antes Bloque 8)

- [ ] El fix propuesto no altera contrato 422 ni rutas API.
- [ ] `kind: 'protocol'` documentado con `errors: null`.
- [ ] 204 y cliente común quedan explícitamente fuera.
- [ ] Orden tests → fix → regresión es TDD acotado.
- [ ] H-03: se distingue corrección semántica vs modernización Bloque 11.

---

## Checklist Auditor — revisión post-implementación

- [ ] Casos JSON inválido y sin `data` en 2xx cubiertos y verdes.
- [ ] U6 original (422, http, connection, éxito) sin regresión.
- [ ] `responsablesApi` / `solicitudesApi` siguen delegando en `requestUnidades` sin duplicar lógica.
- [ ] Informe distingue pruebas corridas de no corridas.
- [ ] Sin alcance creep (refactor cliente, backend, migraciones).

---

## Trazabilidad

| Referencia                                                               | Relación                                               |
| ------------------------------------------------------------------------ | ------------------------------------------------------ |
| H-03 [`auditoria-inicial.md`](auditoria-inicial.md)                      | Cliente compartido; tests U6 solo en unidades          |
| P2 [`plan-orquestacion.md`](plan-orquestacion.md)                        | Modernización módulo — **posterior** a este plan       |
| Bloque 4 [`aceptacion-ui.md`](aceptacion-ui.md)                          | Sin fallo UI que obligue cambios de panel en este hito |
| [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md) | Contrato normativo del incremento                      |
