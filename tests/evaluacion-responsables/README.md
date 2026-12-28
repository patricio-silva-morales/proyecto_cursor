# Evaluación archivada: responsables

Estos casos sirvieron de referencia. La suite activa está en:

- `tests/Feature/test-ResponsableApiTest.php`
- `tests/Feature/test-SolicitudApiTest.php`
- `tests/Unit/test-responsablesApi.test.mjs`

## Estado

Promovidos o reescritos en la suite activa, con un ajuste de contrato:

- `RL1` archivado esperaba **404** `Listado no válido.`
- La mini-spec vigente (`docs/especificaciones/mini-spec-responsables.md`) pide **422** con `message` y `errors` para parámetros de listado inválidos.

No se debilitó ese criterio al promover. Los archivos de esta carpeta se conservan como archivo histórico; PHPUnit no los ejecuta (`phpunit.xml` solo incluye `tests/Unit` y `tests/Feature`).
