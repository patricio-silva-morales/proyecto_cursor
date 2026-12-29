# Informe — arquitectura de transiciones de estado (Solicitudes)

**Fecha:** 2026-12-29  
**Alcance:** flujo actual `pendiente` → `en_proceso` → `cerrada` (sin nuevos estados, reapertura, historial ni notificaciones).  
**Norma de dominio:** [`docs/especificaciones/mini-spec-solicitudes.md`](../../especificaciones/mini-spec-solicitudes.md) (reglas L27–L28, API `PATCH …/estado`, criterio S6).  
**Fuera de alcance:** mutaciones controladas ([`calidad-pruebas.md`](calidad-pruebas.md)), robustez R1 en listados ([`robustez-red.md`](robustez-red.md)), seguridad `Origin` (documentada en jornada 4).

**Implementación (2026-12-29):** opción B aplicada — ver [`resultado-transiciones-refactor.md`](resultado-transiciones-refactor.md). `TransicionarEstadoSolicitud` en `app/Actions/`; `updateEstado` delega; matriz sin cambio en `puedeTransicionarA`.

---

## 1. Resumen ejecutivo

Las transiciones de estado de solicitudes están implementadas como **cadena lineal corta**: la regla de negocio vive en `Solicitud::puedeTransicionarA`, el alta fija `pendiente` en `SolicitudController::store`, y el único punto de mutación HTTP es `PATCH /api/solicitudes/{id}/estado` → `updateEstado`. La UI (`SolicitudDetalle.vue`) solo ofrece los botones coherentes con el estado actual y pide confirmación al cerrar.

No existe **Action** de dominio para transición (a diferencia de `AsignarResponsableSolicitud` para responsable). La persistencia de cambio de estado es un `update` Eloquent **sin transacción ni `lockForUpdate`**, lo que contrasta con la asignación. No hay comandos Artisan ni `app/Console` de dominio; `routes/console.php` solo registra `inspire`.

La cobertura automática es sólida en API (Pest S6, T6, T7; Unit SU4) y usa `PATCH …/estado` como _setup_ en pruebas de responsables (A6, A12). El frontend no tiene test Node dedicado a `avanzar()` / `cambiarEstadoSolicitud` (RU10 inspecciona asignación y estado cerrado, no los botones de transición).

Si se extrae lógica, el patrón natural es `TransicionarEstadoSolicitud` invokable (como `AsignarResponsableSolicitud`) con `ValidationException` en transiciones inválidas, unificando respuestas 422 con el resto del módulo.

---

## 2. Recorrido usuario → BD

```mermaid
sequenceDiagram
    participant U as Usuario (navegador)
    participant P as Solicitudes.vue + SolicitudDetalle.vue
    participant API as solicitudesApi.js / httpClient
    participant MW as VerificarOrigenLaboratorio + throttle:solicitudes
    participant C as SolicitudController::updateEstado
    participant FR as UpdateSolicitudEstadoRequest
    participant M as Solicitud (puedeTransicionarA)
    participant DB as SQLite solicitudes

    U->>P: Clic "Pasar a en proceso" o "Cerrar"
    opt Cerrar
        P->>P: pedirConfirmacion (sin window.confirm)
    end
    P->>API: cambiarEstadoSolicitud(id, estado) PATCH JSON
    API->>MW: PATCH /api/solicitudes/{id}/estado
    MW->>FR: validar body
    FR->>C: estado ∈ Solicitud::estados()
    C->>M: buscar(id) + puedeTransicionarA(estado)
    alt transición inválida
        C-->>API: 422 errors.estado
    else OK
        C->>DB: UPDATE estado
        C-->>API: 200 data (SolicitudResource)
    end
    API-->>P: resultado.ok / message
    P->>P: solicitud.value = data; mensaje éxito
```

**Pasos equivalentes (numéricos):**

1. Ruta Inertia: `routes/web.php` — listado `/solicitudes` o detalle `/solicitudes/{id}` vía `resources/js/pages/Solicitudes.vue`, que monta `SolicitudDetalle` cuando hay `solicitudId`.
2. Botones visibles según `solicitud.estado` (`pendiente` → en proceso; `en_proceso` → cerrar; `cerrada` → solo lectura).
3. `avanzar(estado)` llama `cambiarEstadoSolicitud` → `requestJson` con `PATCH` y `{ estado }`.
4. Middleware API global: `VerificarOrigenLaboratorio` en `bootstrap/app.php` L28–30; grupo `throttle:solicitudes` en `routes/api.php` L21–27 (`AppServiceProvider` define 120/min por IP).
5. `UpdateSolicitudEstadoRequest` valida presencia y `Rule::in(Solicitud::estados())`.
6. `updateEstado` resuelve fila, aplica `puedeTransicionarA`, persiste `estado`, devuelve `SolicitudResource`.

**Alta inicial (contexto):** `POST /api/solicitudes` → `store()` fuerza `estado => pendiente` dentro de `DB::transaction` (folio incluido); ignora estado enviado por cliente (cubierto por S4).

---

## 3. Mapa de responsabilidades

| Capa                                 | Responsabilidad                                         | Archivo verificado                                                                    |
| ------------------------------------ | ------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| Ruta API                             | `PATCH …/estado`, throttle `solicitudes`                | `routes/api.php`                                                                      |
| Bootstrap API                        | Middleware origen laboratorio en todo `api`             | `bootstrap/app.php`                                                                   |
| Rate limit                           | Limiter `solicitudes` 120/min IP                        | `app/Providers/AppServiceProvider.php`                                                |
| Reglas de transición                 | Matriz `pendiente`→`en_proceso`; `en_proceso`→`cerrada` | `app/Models/Solicitud.php`                                                            |
| Validación HTTP entrada              | `estado` requerido y enum legal                         | `app/Http/Requests/UpdateSolicitudEstadoRequest.php`                                  |
| Formato 422 solicitudes              | `SolicitudFormRequest::failedValidation`                | `app/Http/Requests/SolicitudFormRequest.php`                                          |
| Orquestación HTTP                    | Buscar, regla, `update`, JSON                           | `app/Http/Controllers/Api/SolicitudController.php`                                    |
| Alta `pendiente`                     | `store()` + transacción folio                           | mismo controlador                                                                     |
| Asignación (paralelo, no transición) | Transacción, locks, `ValidationException`               | `app/Actions/AsignarResponsableSolicitud.php`                                         |
| Contrato JSON salida                 | Campo `estado` en `data`                                | `app/Http/Resources/SolicitudResource.php`                                            |
| Cliente API                          | `cambiarEstadoSolicitud`                                | `src/services/solicitudesApi.js`                                                      |
| UI detalle                           | `avanzar`, confirmación cerrar, `v-if` botones          | `src/components/SolicitudDetalle.vue`                                                 |
| Página Inertia                       | Enruta listado vs detalle                               | `resources/js/pages/Solicitudes.vue`                                                  |
| Etiquetas UI listado/detalle         | `etiquetaEstado`                                        | `src/solicitudes.js`                                                                  |
| Spec dominio                         | Transiciones y API                                      | `docs/especificaciones/mini-spec-solicitudes.md`                                      |
| Consola / schedule                   | Sin dominio; solo `inspire`                             | `routes/console.php` (no `app/Console/`)                                              |
| Pruebas regla                        | SU4                                                     | `tests/Unit/test-SolicitudNormalizationTest.php`                                      |
| Pruebas API transición               | S6, T6, T7                                              | `tests/Feature/test-SolicitudApiTest.php`                                             |
| Pruebas uso transición como setup    | A6, A12 (+ A7, RA1, A9, etc.)                           | `tests/Feature/test-ResponsableApiTest.php`                                           |
| Pruebas cliente / UI parcial         | SU6, SU9; RU10 inspección fuente                        | `tests/Unit/test-solicitudesApi.test.mjs`, `tests/Unit/test-responsablesApi.test.mjs` |
| Catálogo pruebas                     | SI6 ≡ comportamiento S6 en Pest                         | `docs/pruebas/test-solicitudes.md`                                                    |

---

## 4. Hallazgos con evidencia

### H1 — Fuente única de verdad para transiciones permitidas

La matriz está centralizada en el modelo:

```90:96:app/Models/Solicitud.php
    public function puedeTransicionarA(string $estado): bool
    {
        return match ($this->estado) {
            self::ESTADO_PENDIENTE => $estado === self::ESTADO_EN_PROCESO,
            self::ESTADO_EN_PROCESO => $estado === self::ESTADO_CERRADA,
            default => false,
        };
    }
```

`UpdateSolicitudEstadoRequest` solo valida que `estado` sea uno de los tres valores legales, **no** que la transición sea válida (eso es intencional: capas distintas).

### H2 — Controlador aplica regla y responde 422 manualmente

```100:125:app/Http/Controllers/Api/SolicitudController.php
    public function updateEstado(UpdateSolicitudEstadoRequest $request, string $solicitud): JsonResponse
    {
        $registro = Solicitud::buscar($solicitud);

        if ($registro === null) {
            return $this->solicitudNoEncontrada();
        }

        $estado = $request->validated('estado');

        if (! $registro->puedeTransicionarA($estado)) {
            return response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => [
                    'estado' => ['La transición de estado no está permitida.'],
                ],
            ], 422);
        }

        $registro->update([
            'estado' => $estado,
        ]);

        return response()->json([
            'data' => (new SolicitudResource($registro->refresh()->load(['unidad', 'responsable'])))->resolve(),
        ]);
    }
```

El mensaje genérico y la forma `errors.estado` **coinciden** con `SolicitudFormRequest::failedValidation`, pero la vía es respuesta manual, no `ValidationException` (contrasta con `AsignarResponsableSolicitud`).

### H3 — Asimetría de persistencia: alta y asignación vs transición

| Operación                                           | Transacción            | `lockForUpdate`              |
| --------------------------------------------------- | ---------------------- | ---------------------------- |
| `store()`                                           | Sí (`DB::transaction`) | No                           |
| `updateResponsable` → `AsignarResponsableSolicitud` | Sí                     | Sí (solicitud y responsable) |
| `updateEstado`                                      | No                     | No                           |

Riesgo de laboratorio: dos `PATCH` concurrentes al mismo id podrían intercalarse; no hay prueba de concurrencia para transición (distinto foco de P2 robustez en unidades).

### H4 — Lectura en `cerrada` repartida en tres capas (coherente, no duplicación de transición)

- **Modelo:** `puedeTransicionarA` → `default => false` impide salir de `cerrada`.
- **Action asignación:** rechaza si `estado === cerrada` (`AsignarResponsableSolicitud.php` L21–25).
- **UI:** `admiteAsignacion` solo `pendiente`/`en_proceso`; botones de avance ocultos en `cerrada` (`SolicitudDetalle.vue` L43–47, L277–301).

No hay duplicación de la **matriz de transición** fuera del modelo; sí hay **repetición del concepto** “cerrada = no asignable” entre Action y UI (esperado por capas).

### H5 — Dependencia del frontend respecto al backend

La UI envía destinos fijos (`en_proceso`, `cerrada`) acordes al estado actual; no calcula el grafo. Un cliente malicioso podría intentar saltos; el backend los rechaza (S6).

Confirmación al cerrar solo en cliente:

```65:77:src/components/SolicitudDetalle.vue
async function avanzar(estado) {
    if (estado === 'cerrada') {
        const aceptada = await pedirConfirmacion({
            titulo: 'Cerrar solicitud',
            ...
        });
        if (!aceptada) {
            return;
        }
    }
```

`guardando` deshabilita botones durante el PATCH (`:disabled="guardando"`), alineado con AGENTS.md (evitar doble envío en la medida del componente).

### H6 — Pruebas: transición bien cubierta en API; hueco en UI de avance

- **S6** (`test-SolicitudApiTest.php` L126–152): saltos, retrocesos, mismo estado desde `cerrada`.
- **T6** (L531–544): `estado` ausente o ilegal → 422; fila sigue `pendiente`.
- **SU4** (`test-SolicitudNormalizationTest.php` L72–84): unitario sobre `puedeTransicionarA`.
- **A6 / A12** usan dos `PATCH` estado para llegar a `cerrada` antes de probar asignación (L311–312, L583–584).
- **RU10** no asserta `cambiarEstadoSolicitud`, `avanzar` ni textos “Pasar a en proceso”; solo asignación y `cerrada`.
- **SU6** verifica query de listado; **SU9** etiquetas de estado en `solicitudes.js`.

### H7 — Sin reutilización batch/console hoy

No existe `app/Console/`. `routes/console.php` L6–8 solo define `inspire`. Cualquier futuro job que cierre solicitudes **no** puede reutilizar un servicio compartido sin duplicar la lógica del controlador o invocar HTTP interno (no implementado).

---

## 5. Tarea programada / Artisan: ¿reutiliza operación sin HTTP?

| Pregunta                             | Estado actual                                                                                                              |
| ------------------------------------ | -------------------------------------------------------------------------------------------------------------------------- |
| ¿Hay schedule o comandos de dominio? | **No** (`app/Console` ausente; `routes/console.php` plantilla).                                                            |
| ¿Operación reutilizable sin HTTP?    | **No** — lógica solo en `SolicitudController::updateEstado`.                                                               |
| Action análoga existente             | **`AsignarResponsableSolicitud`** — patrón invokable + `DB::transaction` + `ValidationException`; **no** cubre transición. |

**Evaluación Action propuesta (acotada): `TransicionarEstadoSolicitud`**

Firma sugerida (documental, sin implementar aquí):

- `__invoke(Solicitud $solicitud, string $estadoNuevo): Solicitud`
- Validar con `$solicitud->puedeTransicionarA($estadoNuevo)`; si falla, `ValidationException::withMessages(['estado' => ['La transición de estado no está permitida.']])` (mismo texto que hoy).
- Persistencia: `$solicitud->update(['estado' => $estadoNuevo])`; opcionalmente alinear con asignación (`DB::transaction` + `lockForUpdate` en la fila solicitud) **solo si** se acuerda requisito de concurrencia.
- **No** duplicar `AsignarResponsableSolicitud` ni mezclar asignación con transición.

**Consecuencias si se introduce:**

| Consumidor                          | Cambio esperado                                                                                                                                                       |
| ----------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `SolicitudController::updateEstado` | Resolver solicitud + delegar en Action; capturar `ValidationException` vía handler Laravel (JSON 422 estándar) o dejar que suba (ya JSON en API).                     |
| Futuro Artisan / job                | Inyectar y llamar Action con modelos cargados; mismas reglas que HTTP.                                                                                                |
| Tests                               | S6/T6 siguen vía HTTP; opcional test unitario del Action; A6/A12 sin cambio de comportamiento.                                                                        |
| Scheduler                           | Requeriría **nuevo** comando + registro en `routes/console.php` o clase en `app/Console` — **fuera del alcance actual** y sin spec de negocio para cierre automático. |

Reutilizar `AsignarResponsableSolicitud` para transiciones sería **incorrecto** (responsabilidad y reglas distintas).

---

## 6. Alternativas

| Opción                                                                     | Descripción                                              | Pros                                                                     | Contras                                                           |
| -------------------------------------------------------------------------- | -------------------------------------------------------- | ------------------------------------------------------------------------ | ----------------------------------------------------------------- |
| **A — Mantener status quo**                                                | Regla en modelo; orquestación en controlador             | Mínimo dif; pruebas verdes                                               | Sin reuso para CLI; 422 manual; sin lock                          |
| **B — Action `TransicionarEstadoSolicitud`** (recomendada si hay refactor) | Invokable estilo asignación                              | Un solo punto para HTTP y futuro Artisan; `ValidationException` uniforme | Migrar controlador; decidir locks/transacción                     |
| **C — Solo extraer servicio estático en modelo**                           | p.ej. `$solicitud->transicionarA($estado)` con excepción | Menos archivos                                                           | Mezcla persistencia en modelo; diverge del patrón Action ya usado |
| **D — Policy / Gate Laravel**                                              | Autorización por transición                              | Idiomático si hubiera roles                                              | Laboratorio sin auth; sobredimensionado                           |
| **E — Invocar ruta API desde comando**                                     | `Http::patch` interno                                    | Sin extraer dominio                                                      | Acopla batch a HTTP, middleware origen/throttle; frágil           |

---

## 7. Recomendaciones

1. **Si el orquestador prioriza consistencia arquitectónica:** implementar **B** con mensajes idénticos a S6/T6; no tocar reglas de transición ni mini-spec.
2. **Decisión explícita sobre locks:** o documentar “aceptado en lab” (como otras asimetrías) o añadir transacción + `lockForUpdate` solo en solicitud en el Action, **sin** copiar locks de responsable.
3. **Unificar 422 de negocio:** preferir `ValidationException` en Action para alinear con `updateResponsable` y `SolicitudFormRequest`.
4. **No** fusionar transición con `AsignarResponsableSolicitud`; mantener validaciones de estado en Action de asignación como defensa en profundidad.
5. **Documentación:** este informe sustituye análisis ad hoc; no modificar mini-spec salvo cambio de contrato (no previsto).
6. **Frontend (opcional, bajo prioridad):** test Node tipo RU10 para `avanzar` / confirmación cerrar / ausencia de botones en `cerrada`; no sustituye S6.
7. **Scheduler:** posponer hasta existir requisito de negocio; entonces comando + Action, no HTTP interno.

---

## 8. Pruebas necesarias antes de refactorización

Ejecutar y mantener en verde (evidencia mínima antes de extraer Action):

| ID             | Archivo                                          | Qué protege                                              |
| -------------- | ------------------------------------------------ | -------------------------------------------------------- |
| SU4            | `tests/Unit/test-SolicitudNormalizationTest.php` | Matriz `puedeTransicionarA`                              |
| S6             | `tests/Feature/test-SolicitudApiTest.php`        | Transiciones API y 422 en saltos/retrocesos              |
| T6             | mismo                                            | Validación entrada `estado`                              |
| T7             | mismo                                            | 404 solicitud inexistente en transición                  |
| S4             | mismo                                            | Alta siempre `pendiente` (no regresión al tocar `store`) |
| A6, A12        | `tests/Feature/test-ResponsableApiTest.php`      | Setup `cerrada` vía PATCH estado + reglas asignación     |
| Suite completa | `composer ci:check` (o Pest + Node del proyecto) | No romper integración                                    |

**Tras extraer Action (adición sugerida, no obligatoria en primer commit):**

- Test unitario/feature directo del invokable: transición válida persiste; inválida lanza `ValidationException` con clave `estado`.
- Si se añaden locks: caso opcional con dos invocaciones concurrentes (solo si se invierte en concurrencia).

**No repetir:** matriz de mutaciones E1/E2 de [`calidad-pruebas.md`](calidad-pruebas.md) salvo que el refactor toque `AsignarResponsableSolicitud`.

---

## Referencias cruzadas

- Índice profundización: [`README.md`](README.md)
- Orquestación P3: [`../estado-orquestacion.md`](../estado-orquestacion.md)
- Arquitectura global (throttle, origen): [`../../arquitectura.md`](../../arquitectura.md)
