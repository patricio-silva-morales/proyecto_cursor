# Evaluación controlada — detección de errores por pruebas

**Fecha:** 2026-12-29  
**Rama:** `j4/calidad-modernizacion` @ `f252206`  
**Entorno:** copia aislada `c:\Proyectos\Cursor-ia\proyecto1-eval-mutaciones` (worktree desechable; `.env` desde `.env.example`; Pest con SQLite en memoria en tests). El árbol principal no recibió mutaciones de comportamiento.

## Metodología

Por cada regla: (1) prueba designada en verde en la copia, (2) una mutación sintácticamente válida que cambia comportamiento, (3) re-ejecución de la prueba acotada, (4) registro de detector o supervivencia, (5) restauración del archivo antes del siguiente caso.

---

## E1 — No asignar responsable inactivo

| Campo                         | Detalle                                                                                                      |
| ----------------------------- | ------------------------------------------------------------------------------------------------------------ |
| **Regla**                     | Una solicitud no puede asignarse a un responsable con `activo = false`.                                      |
| **Código focal**              | `app/Actions/AsignarResponsableSolicitud.php` (comprobación `! $responsable->activo`).                       |
| **Prueba ejecutada**          | `php artisan test tests/Feature/test-ResponsableApiTest.php --filter="A5 rejects assignment to an inactive"` |
| **Modificación (solo copia)** | Comentado el bloque que rechaza responsables inactivos.                                                      |
| **Baseline**                  | PASS                                                                                                         |
| **Tras mutación**             | FAIL — respuesta 200 en lugar de 422.                                                                        |
| **Detector**                  | `it('A5 rejects assignment to an inactive responsable without persisting changes')`                          |
| **Conclusión**                | La regla está bien acotada: el test observa status y persistencia y falla si se elimina el guardia correcto. |

---

## E2 — No asignar en solicitud cerrada

| Campo                                    | Detalle                                                                                                                                                                   |
| ---------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Regla**                                | No se puede asignar responsable cuando la solicitud está en estado `cerrada`.                                                                                             |
| **Código focal**                         | `app/Actions/AsignarResponsableSolicitud.php` (early return `ESTADO_CERRADA` y, en cascada, filtro de estados admisibles).                                                |
| **Prueba ejecutada**                     | `--filter="A6 rejects assignment on a closed"`                                                                                                                            |
| **Modificación (solo copia)**            | Comentado el early return dedicado a solicitud cerrada (L21–25).                                                                                                          |
| **Baseline**                             | PASS                                                                                                                                                                      |
| **Tras mutación (A6 original)**          | **PASS** — sigue 422 vía regla genérica _La solicitud no admite asignación en su estado actual._                                                                          |
| **Detector (original)**                  | **No detectó** la eliminación del early return específico (redundancia entre guardias).                                                                                   |
| **Mejora en proyecto principal**         | A6 reforzado con `assertJsonPath('errors.responsable_id.0', 'No se puede asignar una solicitud cerrada.')`.                                                               |
| **Tras mejora + mutación en copia**      | FAIL — mensaje distinto al esperado.                                                                                                                                      |
| **Verificación código sano (principal)** | A6 PASS (10 aserciones).                                                                                                                                                  |
| **Conclusión**                           | Status + campo de error no bastaban para atar el test al guardia de negocio “cerrada”. La aserción del mensaje aumenta sensibilidad sin duplicar la regla en otro módulo. |

---

## E3 — Filtro `activo=activos` en listado de responsables

| Campo                         | Detalle                                                                                                        |
| ----------------------------- | -------------------------------------------------------------------------------------------------------------- |
| **Regla**                     | Con filtro `activo=activos`, el listado solo incluye responsables activos.                                     |
| **Código focal**              | `app/Http/Controllers/Api/ResponsableController.php` (`when($activo === 'activos', … where('activo', true))`). |
| **Prueba ejecutada**          | `--filter="RL4 filters by activo"`                                                                             |
| **Modificación (solo copia)** | Omitido el `where('activo', true)` en la rama `activos`.                                                       |
| **Baseline**                  | PASS                                                                                                           |
| **Tras mutación**             | FAIL — `meta.total` 13 frente a 11 esperado.                                                                   |
| **Detector**                  | `it('RL4 filters by activo and paginates after the filter')`                                                   |
| **Conclusión**                | El test valida efecto observable (conteo tras filtro), no detalle de implementación interna.                   |

---

## E4 — Respuesta HTTP 2xx anómala en cliente

| Campo                         | Detalle                                                                                                                     |
| ----------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| **Regla**                     | Un 2xx sin cuerpo/`data` utilizable debe tratarse como fallo de protocolo (`kind: 'protocol'`, `ok: false`), no como éxito. |
| **Código focal**              | `src/services/httpClient.js` (validación tras `response.ok`).                                                               |
| **Prueba ejecutada**          | `node --test --test-name-pattern=U6b tests/Unit/test-unidadesApi.test.mjs`                                                  |
| **Modificación (solo copia)** | En rama `response.ok`, devolver `ok: true` sin exigir presencia de `data`.                                                  |
| **Baseline**                  | PASS                                                                                                                        |
| **Tras mutación**             | FAIL — `ok` true cuando se esperaba false.                                                                                  |
| **Detector**                  | **U6b** — `requestUnidades treats invalid JSON and 2xx without data as protocol`                                            |
| **Conclusión**                | La regla de protocolo del cliente está cubierta solo en Node; la mutación clásica pre-j4 queda detectada.                   |

---

## Resumen

| ID  | Regla          | ¿Detectó mutación con prueba designada? | Acción                    |
| --- | -------------- | --------------------------------------- | ------------------------- |
| E1  | Inactivo       | Sí (A5)                                 | Ninguna                   |
| E2  | Cerrada        | No (A6 original); sí tras refuerzo      | Aserción de mensaje en A6 |
| E3  | Filtro activos | Sí (RL4)                                | Ninguna                   |
| E4  | Protocolo 2xx  | Sí (U6b)                                | Ninguna                   |

**Calidad de mensajes (E1, E3, E4):** Los tests ya acotaban comportamiento observable; no se añadieron aserciones suplementarias.

**Cambio en principal (único):** `tests/Feature/test-ResponsableApiTest.php` — refuerzo de A6 (no debilitamiento).

**Copia temporal:** archivos de aplicación restaurados; sin diffs en `app/` ni `src/services/httpClient.js` al cierre.

---

## Pendiente de revisión del auditor

- Confirmar que en el proyecto principal no persisten mutaciones incorrectas en código de aplicación.
- Confirmar que ninguna prueba se debilitó (solo fortalecimiento de A6).
- Validar coherencia de este informe con salidas de comandos archivadas por implementador/orquestador.
