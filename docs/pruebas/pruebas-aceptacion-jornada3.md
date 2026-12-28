# Aceptación del incremento Responsables (jornada 3)

Informe consolidado a partir de la corrida **A5** en worktree `j3-calidad` (28 dic 2026) y revalidación **A1** en `j3/integracion`. Contratos normativos: `docs/especificaciones/mini-spec-responsables.md`, `contexto-j3/especificaciones/mini-spec-solicitudes.md` (incremento: listados inválidos → **422**). Plan detallado: [`test-responsables.md`](test-responsables.md).

No se modificó producción. Las verificaciones de pantalla del recorrido A1–A12 **no** se declararon ejecutadas en la corrida A5.

## Comprobaciones ejecutadas (A5, `j3-calidad`)

| Conjunto                            | Resultado                                                             |
| ----------------------------------- | --------------------------------------------------------------------- |
| `php artisan test`                  | 124 ejecutadas, **118 aprobadas**, **6 fallidas** (SQLite `:memory:`) |
| `node --test tests/Unit/*.test.mjs` | **33/33** aprobadas                                                   |
| Recorrido manual A1–A12             | **No ejecutado** (sin `serve`/`dev`/navegador)                        |
| `composer ci:check`                 | **No ejecutado** en esa aceptación                                    |

### Aprobado en API / suite (A5)

- **A1–A7, A9, A10, A12** vía Feature: catálogo, validación, estado con asociaciones, asignación, inactivo y cerrada, reasignación, filtros combinados, filtro por inactivo, carrera antes de guardar.
- **A11 / S9:** regresión solicitudes S1–S7 y unidades en la misma corrida Pest.
- Contratos adicionales en verde: POST 201; PATCH estado 404; `data`/`meta`; `q`, orden, `activo`, paginación; `responsable` objeto o `null`; POST solicitud ignora `responsable_id`; cuerpo inválido 422; solicitud 404; `responsable=otro|0` → 422.
- Rutas Inertia: `GET /responsables` → `Responsables`; `/`, `/unidades`, `/responsables`, `/solicitudes` → 200.

### Fallido — contratos (A5, bloquean cierre en `j3-calidad`)

| Caso               | Esperado                 | Obtenido en `j3-calidad`           | Área                                  |
| ------------------ | ------------------------ | ---------------------------------- | ------------------------------------- |
| **RL1**            | 422 + `message`/`errors` | 404                                | Listado `/api/responsables`           |
| **RF2 / L9 / L10** | 422                      | 404                                | Listado `/api/solicitudes`            |
| **RA2b**           | 404                      | 422 («no existe o no está activo») | PATCH asignación                      |
| **RF1b**           | 422                      | 200                                | Filtro `responsable=<id>` inexistente |

**Clasificación:** contrato + implementación. Las mini-specs en `docs/especificaciones/` y `contexto-j3/especificaciones/` describen **422** en listados inválidos. Las pruebas activas en `j3/integracion` siguen ese contrato.

## Seguimiento A1 (`j3/integracion`, 28 dic 2026)

Contratos HTTP corregidos en capa A3 (Form Requests + controladores): validación de listados → 422; responsable inexistente en PATCH → 404; filtro por id inexistente → 422.

| Conjunto                            | Resultado revalidado       |
| ----------------------------------- | -------------------------- |
| `php artisan test`                  | **124/124**                |
| `node --test tests/Unit/*.test.mjs` | **33/33**                  |
| Casos RL1, RF2, RA2b, RF1b          | **Aprobados** en esta rama |

Integrar o alinear el worktree `j3-calidad` con `j3/integracion` antes de declarar cierre de contratos en todas las copias.

## Pendiente — no declarar aprobado

- **UI A1–A12**, en especial **A8** (cancelar confirmación), **S8** en navegador, menú renderizado, query al volver del detalle, doble envío en pantalla, **375 px**, teclado.
- Persistencia manual sobre `database/jornada3.sqlite` (SA1; Feature usa `:memory:`).
- Tests Node de interfaz: lectura de fuentes (`AppMenu.vue`, `confirmacion.js`, paneles); **no sustituyen** recorrido visual.
- Alinear `docs/especificaciones/mini-spec-solicitudes.md` con 422 en listados inválidos (decisión de documentación; norma de incremento ya en `contexto-j3`).
- `composer ci:check` completo tras Pest verde en la rama de integración definitiva.

## Cierre

| Hito                                   | Estado                                         |
| -------------------------------------- | ---------------------------------------------- |
| API + Pest plan `test-responsables.md` | **Verde** en `j3/integracion`                  |
| Aceptación interfaz A1–A12             | **Pendiente** (manual)                         |
| Informe A5 en `j3-calidad`             | **6 contratos en rojo** hasta merge/alineación |
