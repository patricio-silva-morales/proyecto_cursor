# Plan multiagente: módulo Responsables

Incremento sobre la base jornada 3 (`database/jornada3.sqlite`). Contrato normativo: `especificaciones/mini-spec-responsables.md` (y mini-specs enlazadas: solicitudes, navegación, ui, confirmaciones). **No sustituye** esas specs; los agentes deben leerlas.

## Reglas de colaboración

- Cada especialista **lee** archivos de dependencias; **solo escribe** en su propiedad (salvo integración explícita en el orden de la sección final, coordinada por A1 en archivos reservados).
- Sin paquetes nuevos, sin `migrate:fresh`, sin tocar secretos (`AGENTS.md`).
- Rutas HTTP reales actuales: Inertia `/`, `/unidades`, `/responsables`, `/solicitudes`, `/solicitudes/{solicitud}`; API `/api/unidades/*`, `/api/responsables/*`, `/api/solicitudes/*` (`routes/web.php`, `routes/api.php`).

### Herramienta para crear especialistas (A1–A5)

- Cada agente del plan (**A1** … **A5**) debe **crearse y ejecutarse con el modelo Composer 2.5** en Cursor (Agent / subagente / tarea dedicada según el flujo del laboratorio).
- **No** usar otros modelos (Claude, GPT, Grok, Gemini, Auto u otros slugs) para encarnar A1–A5: evita divergencias de estilo, de contrato HTTP y de propiedad de archivos entre hitos.
- El coordinador humano o el agente raíz que **abra** un especialista debe fijar explícitamente **Composer 2.5** antes de pasar el alcance (`docs/plan-multiagente.md` + rol Ax + lista de archivos permitidos).
- Si un hito se reabre o se delega de nuevo, repetir la misma regla; no sustituir el modelo a mitad de integración sin acuerdo explícito fuera de este plan.

---

## Agentes y responsabilidades

| Agente | Rol                                                                                                                                                          |
| ------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **A1** | Integración transversal: rutas Laravel, menú, confirmaciones de navegación, throttle, documentación operativa, regeneración Wayfinder tras cambios de rutas. |
| **A2** | Dominio y persistencia: modelo `Responsable`, migraciones, relación en `Solicitud`, **Action** de asignación.                                                |
| **A3** | Capa HTTP JSON: Form Requests, controladores API, Resources; extensión del contrato de solicitudes (listado, detalle, assign).                               |
| **A4** | Cliente Vue/Inertia: página, paneles, selector, servicios `fetch`, ajustes en solicitudes (columna, filtro, detalle).                                        |
| **A5** | Pruebas Pest/Node, plan `docs/pruebas/test-responsables.md`, promoción desde `tests/evaluacion-responsables/`, aceptación A1–A12 y regresión S9.             |

---

## Propiedad de archivos

### A1 — exclusivo (incluye **compartidos reservados**)

| Archivo                                           | Notas                                                                                  |
| ------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `routes/web.php`                                  | Añadir `/responsables` → `Responsables`.                                               |
| `routes/api.php`                                  | Grupo `throttle:responsables` y rutas a controladores (referencias que implementa A3). |
| `app/Providers/AppServiceProvider.php`            | `RateLimiter::for('responsables', …)`.                                                 |
| `src/components/AppMenu.vue`                      | Entrada Responsables y detección de sección.                                           |
| `src/confirmacion.js`                             | Ruta interna `/responsables` en navegación protegida.                                  |
| `docs/continuidad.md`                             | Estado del módulo, BD, pruebas.                                                        |
| `docs/arquitectura.md`                            | Diagrama, capas, tercera API.                                                          |
| `docs/README.md`                                  | Índice de planes de prueba.                                                            |
| `resources/js/routes/*`, `resources/js/actions/*` | Solo vía `php artisan wayfinder:generate` tras merge de rutas.                         |

**Lectura permitida, sin editar:** resto del repo.

### A2 — exclusivo

| Archivo                                                                                                                |
| ---------------------------------------------------------------------------------------------------------------------- |
| `app/Models/Responsable.php`                                                                                           |
| `app/Actions/AsignarResponsableSolicitud.php` (nombre acordado)                                                        |
| `database/migrations/*_create_responsables_table.php`                                                                  |
| `database/migrations/*_add_responsable_id_to_solicitudes_table.php`                                                    |
| Cambios en `app/Models/Solicitud.php` (`responsable_id`, relación `responsable()`, eager load en `buscar()` si aplica) |

### A3 — exclusivo

| Archivo                                                                                     |
| ------------------------------------------------------------------------------------------- |
| `app/Http/Controllers/Api/ResponsableController.php`                                        |
| `app/Http/Requests/StoreResponsableRequest.php`                                             |
| `app/Http/Requests/IndexResponsableRequest.php`                                             |
| `app/Http/Requests/ResponsableFormRequest.php` (si se factoriza)                            |
| `app/Http/Requests/UpdateResponsableEstadoRequest.php`                                      |
| `app/Http/Requests/UpdateSolicitudResponsableRequest.php`                                   |
| `app/Http/Resources/ResponsableResource.php`                                                |
| Cambios en `app/Http/Controllers/Api/SolicitudController.php`                               |
| Cambios en `app/Http/Requests/IndexSolicitudRequest.php`                                    |
| Cambios en `app/Http/Requests/StoreSolicitudRequest.php` (ignorar `responsable_id` en alta) |
| Cambios en `app/Http/Resources/SolicitudResource.php`                                       |

### A4 — exclusivo

| Archivo                                                                                |
| -------------------------------------------------------------------------------------- |
| `resources/js/pages/Responsables.vue`                                                  |
| `src/responsables.js`                                                                  |
| `src/services/responsablesApi.js`                                                      |
| `src/components/ResponsablesPanel.vue`                                                 |
| `src/components/ResponsablesTable.vue`                                                 |
| `src/components/ResponsableForm.vue`                                                   |
| `src/components/SelectorResponsables.vue`                                              |
| Cambios en `resources/js/pages/Solicitudes.vue`                                        |
| Cambios en `src/components/SolicitudesPanel.vue`                                       |
| Cambios en `src/components/SolicitudesTable.vue`                                       |
| Cambios en `src/components/SolicitudDetalle.vue`                                       |
| Cambios en `src/services/solicitudesApi.js`                                            |
| Cambios en `src/solicitudes.js` (`consultaListado` / `queryListado` con `responsable`) |

**No tocar:** `AppMenu.vue`, `confirmacion.js` (A1).

### A5 — exclusivo

| Archivo                                                                                                                                         |
| ----------------------------------------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/test-ResponsableApiTest.php` (promovido o reescrito desde evaluación)                                                            |
| `tests/Feature/test-SolicitudApiTest.php` (solo casos SA*/SI* de responsables)                                                                  |
| `tests/Unit/test-responsablesApi.test.mjs`                                                                                                      |
| Ampliaciones en `tests/Unit/test-solicitudesApi.test.mjs`, `test-inicio.test.mjs`, `test-SolicitudNormalizationTest.php`, `test-InicioTest.php` |
| `docs/pruebas/test-responsables.md`                                                                                                             |
| Actualización de tablas en `docs/pruebas/test-solicitudes.md`                                                                                   |
| `tests/evaluacion-responsables/README.md` (estado “promovido” o vaciado de duplicados)                                                          |

**Lectura:** `tests/evaluacion-responsables/**` como referencia; no borrar hasta promover.

### Compartidos — solo A1 escribe

`routes/web.php`, `routes/api.php`, `AppServiceProvider.php`, `AppMenu.vue`, `confirmacion.js`, `docs/continuidad.md`, `docs/arquitectura.md`, `docs/README.md`, artefactos Wayfinder generados.

---

## Firmas e interfaces entre agentes

### A2 → A3

```text
Responsable::buscar(mixed $id): ?Responsable
Solicitud::responsable(): BelongsTo
AsignarResponsableSolicitud::__invoke(Solicitud $solicitud, Responsable $responsable): Solicitud
  // Lanza ValidationException (422) si estado cerrado, responsable inactivo o regla incumplida; no persiste en rechazo.
```

Esquema tras migrar: tabla `responsables`; `solicitudes.responsable_id` nullable, FK sin cascade delete.

### A3 → A4 (contrato JSON estable)

```text
GET  /api/responsables?q&activo&page&per_page  → { data: Responsable[], meta }
POST /api/responsables { nombre }               → 201 { data: Responsable }
PATCH /api/responsables/{id}/estado { activo }  → { data: Responsable }
PATCH /api/solicitudes/{id}/responsable { responsable_id } → { data: Solicitud }
GET  /api/solicitudes?estado&responsable&page&per_page → { data: Solicitud[], meta }

Responsable: { id, nombre, activo }
Solicitud (ampliada): campos actuales + responsable: Responsable | null
Listados inválidos: 422 { message, errors }; recurso URL inexistente: 404
```

A4 implementa en `responsablesApi.js` / `solicitudesApi.js` las mismas rutas relativas que hoy (`requestUnidades` en `unidadesApi.js`).

### A1 → todos

- Rutas registradas y nombres de controlador/action alineados con A3.
- Menú y `confirmacion.js` listos antes o en el mismo hito que A4 despliegue `/responsables`.

### A5 → cierre

- `composer ci:check` en verde; casos archivados en `tests/evaluacion-responsables/` cubiertos en suite activa o documentados como obsoletos.

---

## Dependencias

```mermaid
flowchart TD
  A1r[A1 rutas throttle menú docs]
  A2[A2 modelos migraciones Action]
  A3[A3 HTTP Resources]
  A4[A4 Vue servicios]
  A5[A5 pruebas]
  A2 --> A3
  A3 --> A4
  A1r --> A3
  A1r --> A4
  A3 --> A5
  A4 --> A5
```

| Agente | Depende de               | Puede empezar en paralelo          |
| ------ | ------------------------ | ---------------------------------- |
| A1     | Specs, rutas objetivo    | Sí (stubs de ruta hacia clases A3) |
| A2     | —                        | Sí                                 |
| A3     | A2, registro de rutas A1 | Tras A2                            |
| A4     | Contrato A3, menú A1     | Tras A3 (o mocks acordados)        |
| A5     | A3, A4, A1               | Tras integración E2E local         |

---

## Orden de integración (entregas)

1. **Hito 1 — A2:** migraciones + modelos + Action; `php artisan migrate` en `jornada3.sqlite` (sin fresh).
2. **Hito 2 — A3:** API responsables y extensión solicitudes; rutas ya cableadas por **A1** en `routes/api.php`.
3. **Hito 3 — A1:** menú, confirmaciones, docs, Wayfinder; **sin** lógica de negocio en controladores.
4. **Hito 4 — A4:** UI catálogo + integración en solicitudes; Inertia `Responsables.vue`.
5. **Hito 5 — A5:** promover pruebas, plan `test-responsables.md`, regresión completa.

Integración manual sugerida: `php artisan serve`, `npm run dev`, recorrido `/responsables` y flujos A4–A8 en solicitudes.

---

## Condiciones de aceptación por entrega

### A1

- [ ] `GET /responsables` responde 200 (Inertia) con build o Vite activo.
- [ ] `GET/POST/PATCH` bajo `/api/responsables` alcanzan `ResponsableController` (aunque A3 aún no complete lógica).
- [ ] Menú: Inicio, Unidades, **Responsables**, Solicitudes; Inicio sin enlace extra a responsables.
- [ ] `confirmacion.js` incluye `/responsables`.
- [ ] `continuidad.md` y `arquitectura.md` coherentes con tres APIs.
- [ ] Wayfinder regenerado sin rutas huérfanas.

### A2

- [ ] Migraciones aplican en BD vacía de laboratorio sin borrar datos ajenos.
- [ ] `Responsable` y `Solicitud` con relación; solicitudes existentes con `responsable_id` null.
- [ ] Action centraliza reglas de asignación; controlador sin duplicar reglas.
- [ ] PHPStan nivel 7 sin errores en archivos A2.

### A3

- [ ] Endpoints de catálogo y `PATCH …/responsable` cumplen códigos 200/201/422/404 de las mini-specs.
- [ ] Listado solicitudes con `responsable` y filtros; alta ignora `responsable_id`.
- [ ] `SolicitudResource` incluye `responsable` anidado o `null`.
- [ ] Pest de API (responsables + integración) pasan con BD en memoria.

### A4

- [ ] `/responsables`: alta, búsqueda, filtro actividad, paginación, activar/desactivar con confirmación.
- [ ] Solicitudes: columna, filtro, detalle, selector solo activos, confirmar asignar/reasignar; query conservada al volver.
- [ ] Sin `alert`/`confirm`/`prompt`; doble envío bloqueado.
- [ ] `vue-tsc` y lint frontend sin regresiones.

### A5

- [ ] `composer ci:check` en verde.
- [ ] `node --test tests/Unit/*.test.mjs` incluye responsables y ajustes solicitudes/inicio.
- [ ] Plan `docs/pruebas/test-responsables.md` publicado; criterios A1–A12 trazables a tests.
- [ ] S9 / regresión unidades verificada en suite.

---

## Fuera de alcance del plan multiagente

Implementación en este documento, despliegue, auth, historial, desasignación, edición de nombre de responsable, cambios a `Welcome.vue` (Inicio permanece como está).
