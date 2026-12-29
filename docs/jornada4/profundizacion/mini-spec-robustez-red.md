# Mini-spec: robustez UX — red y concurrencia (profundización j4)

Reglas del laboratorio en [`AGENTS.md`](../../../AGENTS.md). Interfaz base: [`mini-spec-ui.md`](../../especificaciones/mini-spec-ui.md). Confirmaciones y conservación al cancelar: [`mini-spec-confirmaciones.md`](../../especificaciones/mini-spec-confirmaciones.md).

**Complemento, no duplicado:** la semántica del cliente (`ok`, `kind`, `protocol`, validación, conexión) y los mocks **200/201 anómalos** están normados en [`mini-spec-calidad-j4.md`](../../especificaciones/mini-spec-calidad-j4.md) y [`mini-spec-modernizacion-http-j4.md`](../../especificaciones/mini-spec-modernizacion-http-j4.md). Este documento fija **criterios en paneles Vue** cuando hay latencia, fallos de red o peticiones que se solapan.

## Objetivo

Que el operador no perciba datos obsoletos, estados de carga “colgados”, éxito falso ni pérdida de lo escrito por un error de red o una respuesta tardía, manteniendo reintento **manual** y mensajes en español.

## Alcance

| Incluye                                                                                                                                     | No incluye                                                                                         |
| ------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------- |
| Listados y formularios Vue del laboratorio (paneles y detalle citados abajo)                                                                | Cambiar rutas `/api/*`, Form Requests ni respuestas 422 del backend                                |
| Comportamiento ante `fetch` fallido, lento o con respuesta fuera de orden respecto a la **consulta vigente** del listado                    | Reintentos automáticos en `POST` / `PATCH` / `PUT` (prohibidos en cliente; ver calidad j4)         |
| Pruebas con **`fetch` simulado** (p. ej. `node:test` + stubs en módulos API o harness acordado)                                             | Carga real contra servicios externos, throttling 429 ni caos de red en producción                  |
| Simular pérdida o retraso **sin escrituras reales** a SQLite (mocks que rechazan o demoran; no depender de borrar datos en BD para validar) | Nuevos paquetes npm, Pest/UI E2E obligatorio en este hito, ni `migrate:fresh`                      |
| Selectores embebidos (`SelectorUnidades`, `SelectorResponsables`) en la medida en que cargan listados vía API                               | Autenticación, multi-pestaña multiusuario (véase A12 en [`aceptacion-ui.md`](../aceptacion-ui.md)) |

### Paneles y componentes de referencia

Sin redefinir layout ni contratos API; solo punto de revisión UX:

| Módulo       | Componentes                                                                                 |
| ------------ | ------------------------------------------------------------------------------------------- |
| Unidades     | `UnidadesPanel.vue`, `UnidadForm.vue`, `UnidadesTable.vue`                                  |
| Responsables | `ResponsablesPanel.vue`, `ResponsableForm.vue`, `ResponsablesTable.vue`                     |
| Solicitudes  | `SolicitudesPanel.vue`, `SolicitudForm.vue`, `SolicitudesTable.vue`, `SolicitudDetalle.vue` |
| Selectores   | `SelectorUnidades.vue`, `SelectorResponsables.vue`                                          |

Patrones ya presentes en varios paneles (`cargando`, `guardando`, `reintento`, `errorListado`, `errorOperacion`) sirven de línea base; este incremento exige que cumplan los criterios siguientes de forma verificable.

## Criterios normativos

| ID     | Criterio                                                                                                                                                                                                               | Notas                                                                                                                                                                  |
| ------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **R1** | Una respuesta **antigua** no debe reemplazar el resultado de la **consulta vigente** (misma pantalla: búsqueda, filtro, paginación o recarga explícita que dispara un nuevo listado).                                  | Típico: primera petición lenta, segunda rápida; la UI debe quedar con datos de la segunda. Si la segunda falla, no debe “resucitar” filas de la primera tras el error. |
| **R2** | El estado de **carga** (`cargando` en listados/selectores; `guardando` en envíos) se **libera** tras éxito, error de API o fallo de red (sin dejar spinner ni controles bloqueados de forma permanente).               | Incluye rechazo de `fetch` y todos los `kind` con `ok: false` según calidad j4.                                                                                        |
| **R3** | Ante error en guardado o acción de formulario, los **datos ingresados** en el formulario visible se **conservan** (valores de campos y errores por campo 422 si aplica).                                               | Cancelar sigue [`mini-spec-confirmaciones.md`](../../especificaciones/mini-spec-confirmaciones.md).                                                                    |
| **R4** | **No éxito ante fallo:** sin mensaje de éxito, sin cierre del formulario por error, sin actualizar el listado como si la operación hubiera persistido cuando `resultado.ok === false` (incluido `protocol`).           | Alineado con A1–A4 de calidad j4 en capa cliente; aquí se exige coherencia en paneles.                                                                                 |
| **R5** | **Sin reintentos automáticos** de escrituras en el cliente.                                                                                                                                                            | Una sola ida por acción del usuario salvo que el usuario pulse reintentar (R6).                                                                                        |
| **R6** | El usuario puede **reintentar manualmente** tras un fallo recuperable (listado o guardado/acción), cuando el panel ya exponga reintento o acción equivalente (p. ej. “Reintentar”, volver a buscar, repetir guardado). | No implica cola ni retry exponencial; una pulsación → una petición.                                                                                                    |
| **R7** | Errores visibles al operador con **mensajes comprensibles en español** (`message` del cliente o texto de UI derivado de `kind`), sin stack ni jerga técnica.                                                           | Validación 422: mensajes de Laravel por campo; conexión/protocolo: texto orientado a usuario.                                                                          |

## Reglas por contexto

### Listados y selectores (lecturas)

- Cada invocación de carga de listado debe poder identificar la **versión vigente** de la consulta (parámetros `q`, filtros, `page`, `per_page`, etc.).
- Al completar una petición, actualizar filas y `meta` **solo** si esa petición corresponde a la consulta vigente al momento de aplicar el resultado.
- En error de listado: mensaje en `errorListado` (o equivalente), opción de reintento manual que vuelve a llamar a la misma consulta vigente.
- **R2:** `cargando` en `false` en todos los caminos (usar `try/finally` o patrón equivalente).

### Formularios y acciones (escrituras y PATCH de estado)

- **R3 / R4:** ramificar con `if (!resultado.ok)` antes de limpiar formulario, mostrar éxito o recargar listado; asignar `erroresCampo` en 422.
- **R2:** `guardando` en `false` tras respuesta o excepción de red.
- **R5:** una llamada API por envío confirmado; impedir doble envío mientras `guardando` (ya en [`mini-spec-ui.md`](../../especificaciones/mini-spec-ui.md)).
- **R6:** registrar acción en `reintento` (o patrón homogéneo entre `UnidadesPanel`, `ResponsablesPanel`, `SolicitudesPanel`) solo tras fallo; el botón de reintento dispara esa acción una vez.

### Detalle de solicitud

- Misma lógica **R2–R4** para carga inicial, cambio de estado y asignación en `SolicitudDetalle.vue`.
- Reintento manual recomendable en fallos de carga o de acción si no existe hoy; si se añade, seguir R6 sin retry automático.

## Pruebas (evidencia)

Objetivo: evidencia reproducible **sin** depender de escrituras reales contra SQLite para simular pérdida de datos.

| Enfoque                             | Qué demostrar                                                                                                                                                                                                                                                                              |
| ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **`fetch` simulado** en `node:test` | Secuencias controladas: rechazo de red, retardo artificial, dos `listar*` con resolución en orden inverso → cumple **R1**. Casos `ok: false` por `kind` → **R4** vía API mockeada (cliente ya cubierto en U6/U6b; paneles pueden probarse inyectando API fake si el harness no monta Vue). |
| **Sin escrituras reales**           | Fallos de guardado simulados con mock que devuelve `connection` / `http` / `protocol` / `validation`; no usar DELETE ni mutaciones en BD para “forzar” error.                                                                                                                              |
| **Informes**                        | Implementador registra salida de comandos en informe bajo [`profundizacion/`](README.md); Auditor marca ejecutado vs pendiente.                                                                                                                                                            |

Casos mínimos sugeridos (etiquetas orientativas):

| Caso   | Criterio                                                                                                                              |
| ------ | ------------------------------------------------------------------------------------------------------------------------------------- |
| **L1** | Dos lecturas solapadas; la que termina última corresponde a la consulta más reciente → UI con datos de la consulta reciente (**R1**). |
| **L2** | `fetch` lanza → `cargando` false, mensaje español, reintento manual disponible donde aplique (**R2**, **R6**, **R7**).                |
| **F1** | Guardado con `ok: false` → campos intactos, sin éxito (**R3**, **R4**).                                                               |
| **F2** | Un solo `POST`/`PATCH` por clic Guardar; sin segundo envío automático tras error (**R5**).                                            |

## Aceptación (checklist)

- [ ] **R1** verificado en al menos un panel de listado del laboratorio (recomendado: unidades o solicitudes).
- [ ] **R2** en listado y en guardado con mock de red y con respuesta HTTP error.
- [ ] **R3–R4** en al menos un formulario de alta/edición con fallo simulado.
- [ ] **R5** coherente con calidad j4 (cliente sin retry).
- [ ] **R6** operable en paneles que ya muestran control de reintento tras error de operación o listado.
- [ ] **R7** revisión manual o aserción sobre texto mostrado al usuario.
- [ ] Pruebas citadas con salida en informe; sin afirmar cierre sin evidencia del Implementador.

## Fuera de alcance

- Redefinir `kind` o mensajes del normalizador en `httpClient.js` (calidad j4).
- Concurrencia de diálogos de confirmación (**H-06**, riesgo aceptado en [`informe-auditoria.md`](../informe-auditoria.md)).
- Reemplazo de SQLite, seeds destructivos o pruebas de carga.

## Trazabilidad

- Carpeta: profundización post j4 — [`README.md`](README.md).
- Relacionado: evaluación E4 en [`calidad-pruebas.md`](calidad-pruebas.md) (protocolo en cliente); hueco citado en [`revision-correcciones.md`](../revision-correcciones.md) (paneles y `kind: 'protocol'` sin prueba Node dedicada).
