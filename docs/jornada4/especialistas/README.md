# Especialistas jornada 4 (reproducible)

Copias de las definiciones que viven en `.cursor/agents/` para recrear la orquestación sin depender de configuración local.

| Archivo local (Cursor)               | Espejo en docs                               |
| ------------------------------------ | -------------------------------------------- |
| `.cursor/agents/j4-implementador.md` | [`j4-implementador.md`](j4-implementador.md) |
| `.cursor/agents/j4-auditor.md`       | [`j4-auditor.md`](j4-auditor.md)             |
| `.cursor/agents/j4-documentador.md`  | [`j4-documentador.md`](j4-documentador.md)   |

## Instalación

Desde la raíz del repo:

```powershell
New-Item -ItemType Directory -Force -Path .cursor\agents
Copy-Item docs\jornada4\especialistas\j4-*.md .cursor\agents\
```

La carpeta `/.cursor` está en `.gitignore`; **no** versionar toda `.cursor` — solo este espejo en `docs/jornada4/`.

## Modelo obligatorio

Todos los especialistas se ejecutan con **Composer 2.5** (`composer-2.5` en la herramienta Task del orquestador). Los archivos `.md` no fijan modelo en el frontmatter; el orquestador debe pasarlo al delegar.

## Invocación

- **Orquestador (esta conversación):** coordina orden, auditorías sobre revisión estable y commits.
- **Subagentes:** vía Task (`subagent_type`: `generalPurpose` para Implementador/Documentador; Auditor con prompt de solo lectura) **o** agentes de proyecto `j4-*` si el cliente Cursor los expone en el selector de agentes.
