# Informe auditor inicial — prueba de delegación

- **Fecha:** 2026-12-29
- **Especialista:** Auditor (`j4-auditor`)
- **Delegación:** Tool Task, `subagent_type=generalPurpose`, `model=composer-2.5`
- **Agent ID:** `c77eb919-636d-44c3-ae5b-e91554f198f2`
- **Modo:** solo lectura (sin cambios en el repositorio)

## Resumen ejecutivo

El Auditor devolvió **tres pendientes accionables** alineados con el objetivo j4: brecha de pruebas de seguridad entre APIs, deuda del cliente HTTP centralizado en `unidadesApi.js`, y ausencia de verificación del throttle 429.

## Pendientes

### P1 — Paridad de pruebas de seguridad API

- **Categoría:** pruebas
- **Evidencia:** `VerificarOrigenLaboratorio` en grupo `api` (`bootstrap/app.php`); cobertura en `tests/Feature/test-UnidadSeguridadApiTest.php` únicamente; sin casos equivalentes en `test-ResponsableApiTest.php` / `test-SolicitudApiTest.php`.
- **Impacto:** regresiones CORS/origen en responsables y solicitudes no fallarían en CI.
- **Siguiente:** Implementador — parametrizar o duplicar escenarios (origen foráneo, CORS GET, `%`/`_` en `q`).

### P2 — Cliente HTTP compartido (`requestUnidades`)

- **Categoría:** cliente-http
- **Evidencia:** `requestUnidades` en `src/services/unidadesApi.js`; importado por `responsablesApi.js` y `solicitudesApi.js`; tests de errores U6 solo en `test-unidadesApi.test.mjs`.
- **Impacto:** cambios en 422/403/429 deben tocarse en un módulo mal nombrado; riesgo cruzado.
- **Siguiente:** Implementador — `src/services/apiClient.js` (nombre a acordar); Documentador — `docs/arquitectura.md`.

### P3 — Verificación throttle 120/min (429)

- **Categoría:** pruebas
- **Evidencia:** `AppServiceProvider.php` + `routes/api.php`; sin referencias a `429`/`throttle` en `tests/`; cliente sin `kind` específico para 429.
- **Impacto:** desalineación doc vs comportamiento; UX no distingue saturación.
- **Siguiente:** Implementador — Feature Pest por grupo API; opcional mejorar cliente/UX si mini-spec lo permite.

## Limitaciones declaradas por el Auditor

- No se re-ejecutó `composer ci:check` ni suites Pest/Node en esa pasada.
- No se re-audita integración Responsables ni checklist manual A1–A12 / IUS6.
- `vue-tsc` / cobertura de `src/**` no profundizada.

## JSON recibido (referencia)

```json
{
    "especialista": "Auditor",
    "modelo_reportado": "composer-2.5",
    "pendientes": ["P1", "P2", "P3"],
    "limitaciones_lectura": "Auditoría solo por lectura de archivos; CI no re-ejecutado."
}
```

Versión completa archivada en el mensaje de retorno del subagente en la conversación del orquestador.
