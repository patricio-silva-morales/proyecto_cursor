# Instrucciones del proyecto

## Arquitectura (evolución incremental)

El proyecto escala como **monolito modular Laravel**: conservar **Inertia + Vue** para rutas y layout, y el **API JSON** (`/api/*`) que consumen los paneles con `fetch` en el mismo origen. No reescribir a SPA completo ni separar microservicios salvo decisión explícita fuera de este documento.

- **Reglas de negocio no triviales**: centralizar en **Actions** de aplicación; el controlador orquesta y no duplica reglas.
- **HTTP**: validar con **Form Requests**; responder con **Resources**; mantener contratos 422/404 y `data`/`meta` de las mini-specs.
- **Autenticación y autorización** (cuando aplique el incremento): proteger rutas con middleware Laravel (`auth`, `sanctum` o sesión según spec); permisos por recurso con **Policies/Gates**; no repetir la misma regla solo en el frontend.
- **Cliente HTTP**: un módulo común de `fetch` (errores, JSON, 401/403 cuando exista auth); servicios por dominio (`*Api.js`), sin acoplar nombres de un módulo a todo el proyecto.
- **Frontend**: componentes por módulo (`*Panel`, tablas, selectores); utilidades transversales (`confirmacion.js`, menú) deben extenderse al agregar rutas, no bifurcar flujos.
- **Nuevos dominios**: catálogos o integraciones como módulos acotados (modelo, requests, controller, resource, pantalla); agrupar PHP por dominio cuando el árbol `app/` lo pida, sin paquetes nuevos salvo que el usuario lo autorice.
- **Efectos secundarios futuros** (historial, notificaciones): preferir **eventos/listeners** o acciones invocadas desde un solo lugar, no lógica dispersa en controladores.
- **Persistencia**: SQLite en laboratorio; valorar motor cliente-servidor antes de producción multiusuario intensa.

## Reglas

- Laboratorio local con datos ficticios
- Conservar Laravel 13, Vue e Inertia.
- La base de datos es SQLite.
- Al retomar trabajo, consultar docs/continuidad.md
- Validar reglas en Laravel
- No agregar paquetes ni modificar secretos.
- No usar migrate:fresh, reset ni borrar datos.
- Pruebas de API en SQLite aislado.
- No utilizar window.alert, window.confirm ni windows.prompt. Usar confirmación propia cuando sea necesario.
- Cancelar conserva datos y vuelve a control del cual surgió.
- Impedir doble envío cuando corresponda.
