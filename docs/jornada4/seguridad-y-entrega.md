## Metadatos de delegación

- Auditor j4, comando audit ejecutado (composer/npm) sin fixes
- Orquestador verificó SEC-02 en VerificarOrigenLaboratorio y dependabot.yml

---

# Seguridad y entrega — Jornada 4 (BLOQUE 5)

**Repositorio:** `c:\Proyectos\Cursor-ia\proyecto1`  
**Rama revisada:** `j4/calidad-modernizacion` @ `6fc8203`  
**Fecha auditoría:** 2026-12-29  
**Modo:** solo lectura + `composer audit` / `npm audit` (sin mostrar `.env` ni aplicar updates).

---

## Resumen ejecutivo

El laboratorio mantiene **controles de borde** coherentes con `docs/continuidad.md`: CORS acotado a orígenes locales, middleware de origen en mutaciones, throttle **120 req/min por IP** en los tres grupos API, escape de comodines `LIKE` en búsquedas `q`, y **Form Requests** con validación 422 estructurada. Las **reglas de asignación** están centralizadas en `AsignarResponsableSolicitud` y cubiertas por pruebas feature extensas en `test-ResponsableApiTest.php`.

**No hay autenticación ni autorización por usuario:** cualquier cliente que alcance la API puede leer y mutar datos. Eso es **intencional** para el lab local con SQLite ficticio; **no** debe interpretarse como sustituto de controles de acceso en entornos con datos reales.

**Diseño aceptado y probado:** las mutaciones **sin** cabecera `Origin` (ni `Referer` utilizable) **no** son bloqueadas; hay prueba explícita en `test-UnidadSeguridadApiTest.php`. No se recomienda “cerrar” ese comportamiento en silencio sin acordar impacto en clientes documentados del laboratorio.

**Brechas de entrega y comprobación:** CI en GitHub solo dispara en `main`; `composer ci:check` no incluye `node --test` ni auditorías de dependencias; Dependabot solo actualiza **GitHub Actions**; pruebas de seguridad (origen/CORS/LIKE/throttle) están **concentradas en unidades**.

---

## Controles de laboratorio

| Control                    | Ámbito                              | Implementación (evidencia)                                                           | Comprobación automatizada                                                              |
| -------------------------- | ----------------------------------- | ------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------- |
| CORS API                   | `api/*`                             | Lista cerrada en `config/cors.php` L9–L16; sin `*`                                   | Parcial: `test-UnidadSeguridadApiTest.php` L61–L72                                     |
| Origen en mutaciones       | POST/PUT/PATCH API                  | `VerificarOrigenLaboratorio` L16–L28; registro en `bootstrap/app.php` L28–L30        | Parcial: mismas pruebas unidades L26–L58                                               |
| Sin `Origin` en mutaciones | Clientes sin cabecera               | Si origen inferido es `null`, pasa (`VerificarOrigenLaboratorio.php` L20–L28)        | **Sí:** `test-UnidadSeguridadApiTest.php` L26–L33                                      |
| Throttle 120/min           | unidades, responsables, solicitudes | `AppServiceProvider.php` L31–L41; `routes/api.php` L8–L27                            | **No** (sin aserciones 429 en `tests/`)                                                |
| Escape `LIKE` (`q`)        | Unidades, responsables              | `UnidadController.php` L26–L30, L111–L117; `ResponsableController.php` L25–L26, L87+ | Unidades: L5–L23 `test-UnidadSeguridadApiTest.php`; responsables: **sin** caso `%`/`_` |
| Validación entrada         | APIs                                | Form Requests (`*FormRequest.php` → 422 JSON)                                        | Amplia cobertura Pest por módulo                                                       |
| Reglas asignación          | `PATCH …/responsable`               | `AsignarResponsableSolicitud.php` L21–L50                                            | `test-ResponsableApiTest.php` (múltiples casos ~L267+)                                 |
| Aislamiento BD en tests    | PHPUnit                             | `phpunit.xml` L26–L28 `sqlite` `:memory:` `force="true"`                             | Config fija (no depende de `.env` local)                                               |
| BD laboratorio manual      | Dev local                           | `config/database.php` L20; `docs/continuidad.md` cita `database/jornada3.sqlite`     | Fuera de alcance CI (datos ficticios locales)                                          |

**Nota:** Estos controles mitigan abuso casual y errores de integración en **127.0.0.1**; **no** identifican ni autorizan usuarios.

---

## Autenticación y autorización (ausencia intencional)

- **No hay login, sesiones de usuario aplicadas a la API ni middleware `auth`** en `routes/api.php` ni `routes/web.php` (solo rutas Inertia públicas, `web.php` L6–L14).
- Los Form Requests devuelven `authorize(): true` de forma sistemática (p. ej. `SolicitudFormRequest.php` L11–L14, `UnidadFormRequest.php` L11–L14): correcto **solo** porque no existe modelo de permisos.
- El proyecto arrastra **dependencias de autenticación** del starter (Fortify, passkeys en `composer.json` / `package.json`, modelo `User` con traits Fortify) **sin** rutas de registro/login expuestas en las rutas revisadas → superficie latente, no activa en el flujo del lab.

**Implicación:** exponer este stack en red pública o con datos reales sería **bloqueo de datos reales** hasta añadir authN/authZ; los controles de la tabla anterior **no** cubren confidencialidad ni integridad frente a un atacante con acceso HTTP.

---

## Hallazgos de seguridad (SEC)

| ID         | Severidad                                  | Clasificación            | Hallazgo                                                                                                                                                                                 | Evidencia                                                                                  | Rol sugerido                                                                                           |
| ---------- | ------------------------------------------ | ------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------ |
| **SEC-01** | Bloqueante (si datos reales / red abierta) | `bloqueo_datos_reales`   | API y UI web sin autenticación: cualquier cliente puede listar y mutar unidades, responsables y solicitudes.                                                                             | Sin `auth` en rutas; `authorize(): true` en Form Requests                                  | Documentador (aclarar en continuidad/entrega); Implementador solo si se pide auth                      |
| **SEC-02** | Importante (lab) / esperado                | `riesgo_aceptado`        | Mutaciones **sin** `Origin` ni `Referer` válido **permitidas** para clientes documentados del laboratorio.                                                                               | `VerificarOrigenLaboratorio.php` L20–L28; prueba L26–L33 `test-UnidadSeguridadApiTest.php` | Documentador: dejar explícito en este informe y continuidad; **no** cambiar comportamiento sin acuerdo |
| **SEC-03** | Importante                                 | `defecto` (cobertura)    | Pruebas de origen foráneo, CORS y sin `Origin` **solo** en `/api/unidades`; responsables y solicitudes comparten middleware global pero **no** tienen casos equivalentes.                | `bootstrap/app.php` L28–L30; único archivo `test-UnidadSeguridadApiTest.php`               | Implementador (pruebas)                                                                                |
| **SEC-04** | Mejora                                     | `comprobacion_pendiente` | Escape `LIKE` en responsables implementado pero **sin** prueba de comodines `%`/`_` (sí existe en unidades).                                                                             | `ResponsableController.php` L25–L26; ausencia en `test-ResponsableApiTest.php`             | Implementador                                                                                          |
| **SEC-05** | Mejora                                     | `comprobacion_pendiente` | Throttle 120/min configurado; **ningún** test feature fuerza **429** en los tres limiters.                                                                                               | `AppServiceProvider.php` L31–L41; sin `429` en `tests/`                                    | Implementador                                                                                          |
| **SEC-06** | Importante (entrega)                       | `defecto`                | Dependabot **solo** `package-ecosystem: github-actions` en `/`; **no** Composer ni npm.                                                                                                  | `.github/dependabot.yml` L3–L12                                                            | Implementador / Documentador (ampliar alcance acordado)                                                |
| **SEC-07** | Importante (entrega)                       | `defecto`                | CI no ejecuta `composer audit` ni `npm audit`; `composer ci:check` no incluye `node --test` (contrato documentado en continuidad).                                                       | `composer.json` L64–L68; `.github/workflows/tests.yml` L37–L38                             | Implementador                                                                                          |
| **SEC-08** | Mejora (lab local)                         | `defecto`                | `composer audit` reporta **8** advisories en **5** paquetes transitivos (Carbon, commonmark, nette/utils, etc.); impacto limitado en API CRUD local sin superficies afectadas expuestas. | Ejecutado 2025-12-29, exit code 5                                                          | Implementador (actualizar lock cuando el equipo lo priorice; sin urgencia en lab)                      |
| **SEC-09** | Mejora                                     | `comprobacion_pendiente` | Fallback de origen vía `Referer` (`VerificarOrigenLaboratorio.php` L39–L57) sin prueba; diseño auxiliar para navegadores, no sustituto de auth.                                          | Mismo middleware                                                                           | Implementador (prueba opcional) o Documentador (documentar)                                            |
| **SEC-10** | Importante (si se despliega)               | `bloqueo_datos_reales`   | `.env.example` deja `APP_DEBUG=true` (L5) y SQLite por defecto: adecuado para lab; inadecuado tal cual para producción.                                                                  | `.env.example` L3–L5, L23–L24                                                              | Documentador (checklist entrega)                                                                       |

_(Máximo priorizado: 10 ítems SEC.)_

**Validaciones y asignación (sin hallazgo SEC prioritario adicional):**

- POST solicitudes ignora `responsable_id` (`StoreSolicitudRequest.php` L23).
- Asignación: estados abiertos, activo, cerrada → 422 (`AsignarResponsableSolicitud.php` L21–L41) con pruebas en `test-ResponsableApiTest.php` (p. ej. cerrada ~L582–L594).

---

## Auditorías de dependencias

### Composer (`composer audit`)

- **Resultado:** 8 advisories en 5 paquetes (**sin CVE** en varios avisos; GHSA recientes dic-2025).
- **Paquetes citados:** `egulias/email-validator`, `league/commonmark`, `nesbot/carbon`, `nette/utils`, `spomky-labs/pki-framework`.
- **Aviso Composer:** cliente Composer local desactualizado (warning Packagist); no implica vulnerabilidad del proyecto.
- **Perspectiva lab:** dependencias mayormente del stack Laravel/starter; el laboratorio no expone render Markdown arbitrario ni validación de email de terceros en flujos de negocio. **Seguimiento recomendado** en ciclo de mantenimiento, no alarma operativa en SQLite local.

### npm (`npm audit --audit-level=moderate`)

- **Resultado:** `found 0 vulnerabilities` (2025-12-29).

---

## Entrega CI y Dependabot

### `.github/workflows/tests.yml`

- **Trigger:** `push` a `main` y `pull_request` (L3–L7) → la rama `j4/calidad-modernizacion` **no** dispara CI por push salvo PR hacia base que ejecute el workflow.
- **Job:** Ubuntu, PHP 8.3, Node 22, `composer setup` (install, `.env`, key, **migrate --force**, npm build), luego `composer ci:check` (L34–L38).
- **Paridad:** `ci:check` = `npm run check` + `npm run types:check` + `@test` (Pest, Pint, PHPStan) — **no** `node --test tests/Unit/*.test.mjs`.
- **Pins:** acciones con SHA fijo (checkout v7, setup-php, setup-node) — alineado con Dependabot Actions.

### `composer.json` — script `ci:check`

```64:68:c:\\Proyectos\\Cursor-ia\\proyecto1\\composer.json
        "ci:check": [
            "Composer\\Config::disableProcessTimeout",
            "npm run check",
            "npm run types:check",
            "@test"
        ],
```

### Dependabot (`.github/dependabot.yml`)

| Ecosystem        | Directorio | Frecuencia                | Observación     |
| ---------------- | ---------- | ------------------------- | --------------- |
| `github-actions` | `/`        | semanal + cooldown 5 días | Grupo único `*` |
| Composer         | —          | **no configurado**        | SEC-06          |
| npm              | —          | **no configurado**        | SEC-06          |

---

## Comprobaciones pendientes

1. **Implementador:** replicar pruebas de `test-UnidadSeguridadApiTest.php` (origen, CORS, sin `Origin`) para al menos un mutador en `/api/responsables` y `/api/solicitudes` (SEC-03).
2. **Implementador:** test LIKE `%`/`_` en `/api/responsables?q=` (SEC-04).
3. **Implementador:** test 429 por exceso de peticiones en cada limiter (SEC-05).
4. **Implementador:** valorar añadir `node --test tests/Unit/*.test.mjs` a `ci:check` o al workflow (SEC-07; alineación con `docs/continuidad.md`).
5. **Implementador / equipo:** ampliar Dependabot a `composer` (`/`) y `npm` (`/`) si se desea entrega continua de parches (SEC-06).
6. **Implementador:** opcional `composer audit` / `npm audit` en CI (fallo o advisory-only) (SEC-07).
7. **Documentador:** explicitar en documentación de entrega que **SEC-02** es comportamiento contractual del lab, no bug (ya probado).
8. **Orquestador / manual:** ejecutar `composer ci:check` y `node --test` en el commit `6fc8203` si se requiere evidencia runtime en esta rama (esta pasada ejecutó auditorías npm/composer, no la suite completa).

---

## Limitaciones

- Auditoría basada en **lectura de código y configs** en la rama indicada, más `composer audit` y `npm audit`; **no** se ejecutó `php artisan test`, `composer ci:check` ni `node --test` en esta pasada.
- **No** se leyeron valores de `.env` ni secretos.
- **No** se evaluó despliegue en producción ni hardening de servidor (TLS, firewall, bind a localhost).
- Controles de origen/CORS **no** equivalen a CSRF token en API JSON: el modelo asume lab local y clientes de confianza en la misma máquina o orígenes listados.
