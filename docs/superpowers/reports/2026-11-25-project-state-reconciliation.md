# Reconciliación de PROJECT_STATE.md

> Entrada canónica: `engram.json` (spec §4 y `AGENTS.md:543`). Salida acordada: `docs/PROJECT_STATE.md` (tras la Fase 0).

| Archivo | Líneas | Fecha declarada | Stack declarado | Observación |
|---|---|---|---|---|
| `PROJECT_STATE.md` (raíz) | 571 | 2026-10-14 (v1.1.92) | PHP ^8.5, PostgreSQL 16.14 | Más reciente en fecha |
| `docs/PROJECT_STATE.md` | 821 | 2026-08-26 | PHP ^8.3, PostgreSQL 16.14 | Más extenso; contiene la sección 8 "Arquitectura Modular (DDD Lite)" |
| `engram.json` | — | 2026-10-21 (v1.1.92) | PHP 8.5, PostgreSQL 16.14 | Snapshot canónico; gana sobre ambos según la spec §4 |

## Conflicto adicional

`docs/00_INDEX.md:4` declara PostgreSQL 18; `PROJECT_STATE.md` y `engram.json` declaran 16.14. Se aplica la precedencia de la spec §4 (`engram.json`) y queda registrado para el propietario. No se cambia `00_INDEX.md` en esta tarea (ver Task 8).

## Propuesta (requiere `OK`)

1. Conservar `docs/PROJECT_STATE.md` como salida legible y actualizar su cabecera con los valores de `engram.json` (PHP ^8.5, 2026-10-21, v1.1.92).
2. Reemplazar `PROJECT_STATE.md` (raíz) por un puntero de cuatro líneas hacia `engram.json` y `docs/PROJECT_STATE.md`.
3. No borrar contenido histórico sin revisión del propietario.
