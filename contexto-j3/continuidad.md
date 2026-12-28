# Continuidad (contexto jornada 3)

Resumen para agentes que trabajan desde `contexto-j3/`. **Estado operativo por worktree:** [`../docs/continuidad.md`](../docs/continuidad.md). Diseño y capas: `arquitectura.md`, [`../docs/diseno.md`](../docs/diseno.md).

Reglas globales: [`AGENTS.md`](AGENTS.md).

## Incremento Responsables (implementado)

- Esquema: `responsables`, `solicitudes.responsable_id` en `database/jornada3.sqlite`.
- Rutas: `/responsables`; APIs `/api/responsables` y `PATCH /api/solicitudes/{id}/responsable`.
- Menú: Inicio → Unidades → **Responsables** → Solicitudes (Inicio sin enlace directo a responsables).
- Contratos: `especificaciones/mini-spec-responsables.md`, `mini-spec-solicitudes.md` (extensión listado/asignación), `reglas-asignacion.md`.
- Plan multiagente: `plan-multiagente.md` (checklist e hitos A1–A5).

## Pruebas y comparación

- Planes: espejo en [`../docs/pruebas/`](../docs/pruebas/) (`test-responsables.md`, etc.).
- **`j3/integracion`:** Pest **124/124**, Node **33/33** (28 dic 2026).
- Individual vs integración: [`../docs/comparacion-jornada3.md`](../docs/comparacion-jornada3.md).

## Pendientes de laboratorio

- Aceptación manual **A1–A12** y **IUS6** (foco/teclado).
- Worktrees y herramientas: [`../docs/preparacion-j3.md`](../docs/preparacion-j3.md).

## Arranque

`php artisan serve --host=127.0.0.1 --port=8000` + `npm run dev` → `http://127.0.0.1:8000/`