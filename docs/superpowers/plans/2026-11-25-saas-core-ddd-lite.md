# SaaS Core — DDD Lite Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Convertir el diseño aprobado en artefactos DDD Lite durables (mapa de contextos, glosario y checklist) después de estabilizar la fuente de verdad.

**Architecture:** Plan de documentación pura en cuatro fases: Fase 0 elimina la deriva documental y clasifica los checkouts sucios; Fase 1 crea `docs/domain/CONTEXT_MAP.md` y `docs/domain/GLOSSARY.md`; Fase 2 añade el checklist de cinco preguntas a `specs/templates/WORK_ITEM.md`; Fase 3 actualiza los índices y registra la decisión. No hay cambios de código, esquema ni policies.

**Tech Stack:** Markdown, Git, `grep`, Laravel/PHP solo como referencia de símbolos en el glosario.

**Spec:** `/mnt/datos/Development/clientes/saas-core/docs/superpowers/specs/2026-11-25-saas-core-ddd-lite-design.md` (leer junto con este plan; el plan argumenta desde él).

## Global Constraints

Copiadas verbatim de la spec §1, §2 y §4. Aplican a todas las tareas.

- **Sin código:** no modificar `app/`, `tests/`, `database/`, `resources/` ni policies. Ninguna tarea ejecuta `php artisan migrate`.
- **`APROBADO` literal de John** es el único token válido para migraciones o ejecución de esquema (`AGENTS.md:434-435`). Ni `ok`, ni `dale`, ni `procede`. Este plan no ejecuta migraciones.
- **`OK` del propietario** se requiere para crear/editar documentación (spec §2) y para todo `git commit`. Cada tarea termina con un gate de verificación; **no hacer commit sin `OK` explícito**.
- **Sin push:** requiere `OK` + SEC-004 `done`; no aplica en este plan.
- **R-01:** todo negocio vive en `app/Modules/{Modulo}/` (`ARCHITECTURE_MANIFEST.md`). El mapa propone límites, no reestructura código.
- **Zero Redundancy:** documentar términos, no renombrarlos. `Transaction` queda `en revisión` (H2) hasta decisión del propietario.
- **Precedencia:** `specs/` → `AGENTS.md` → `ARCHITECTURE_MANIFEST.md` → `engram.json` → `coordination-hub/`; el chat no es canónico.
- **HEAD observado:** `86ea8ac` en `clientes/saas-core` (igual que `origin/main`); `90fe6c1` en `clientes/saas-core/specs`. Verificar antes de cada tarea; si cambió, documentar la diferencia y no asumir el estado anterior.
- **Prueba para documentación:** el "test que falla" es un comando de verificación que comprueba la ausencia del contenido antes del cambio (p. ej. `test -f archivo` o `grep -q término`). Se ejecuta antes de crear/editar y se repite después.

## File Structure

| Archivo | Responsabilidad | Tarea |
|---|---|---|
| `/mnt/datos/Development/docs/saas-core/README.md` | Índice del hub con el HEAD de saas-core | 1 |
| `/mnt/datos/Development/docs/coordination-hub/Operations-Manual.md` | Manual operativo con la tabla de HEADs | 1 |
| `docs/superpowers/reports/2026-11-25-checkout-classification.md` | Evidencia y disposición propuesta de los checkouts sucios | 2 |
| `docs/superpowers/reports/2026-11-25-project-state-reconciliation.md` | Diagnóstico de los dos `PROJECT_STATE.md` y propuesta de fuente única | 3 |
| `PROJECT_STATE.md` (raíz, 571 líneas) | Se convierte en puntero hacia la salida acordada | 4 |
| `docs/PROJECT_STATE.md` (821 líneas) | Salida legible acordada; cabecera reconciliada desde `engram.json` | 4 |
| `docs/domain/CONTEXT_MAP.md` | 7 contextos candidatos + shared kernel + `Ventas` no existente | 5 |
| `docs/domain/GLOSSARY.md` | Término ↔ símbolo en código + glosario metodológico | 6 |
| `specs/templates/WORK_ITEM.md` | Checklist DDD Lite de 5 preguntas para riesgo medio/alto | 7 |
| `docs/00_INDEX.md` | Navegación: nuevos enlaces y rutas corregidas | 8 |
| `docs/03_SDLC_FEATURE_LIFECYCLE.md` | Referencia al checklist en Fase 1 | 9 |
| `/mnt/datos/Development/docs/coordination-hub/DECISIONS.md` | DEC-0004: adopción de DDD Lite como base documental | 10 |
| `docs/WORKFLOW.md` | Token de autorización alineado con `AGENTS.md` | 11 |

Nota de alcance: las tareas 1 y 10 tocan el repo hub (`/mnt/datos/Development`), distinto de `clientes/saas-core`. Si el propietario prefiere un plan separado para el hub, extraer esas dos tareas sin cambiar las demás.

---

## Fase 0 — Estabilización (condición previa, spec §2)

### Task 1: Corregir la deriva del HEAD en el hub

**Files:**
- Modify: `/mnt/datos/Development/docs/saas-core/README.md:37`
- Modify: `/mnt/datos/Development/docs/coordination-hub/Operations-Manual.md:10`

**Interfaces:**
- Consumes: `git -C /mnt/datos/Development/clientes/saas-core rev-parse --short HEAD` → `86ea8ac`.
- Produces: ambos documentos citan `86ea8ac`; cero ocurrencias de `f90a4ab` en esas dos rutas.

- [ ] **Step 1: Verificar la deriva (falla esperada)**

```bash
grep -n "f90a4ab" '/mnt/datos/Development/docs/saas-core/README.md' '/mnt/datos/Development/docs/coordination-hub/Operations-Manual.md'
```
Expected: `README.md:37:- **HEAD:** \`f90a4ab\`` y `Operations-Manual.md:10:| **saas-core** | main | \`f90a4ab\` | \`f90a4ab\` | Sincronizado |`.

- [ ] **Step 2: Confirmar el HEAD real**

```bash
git -C /mnt/datos/Development/clientes/saas-core rev-parse --short HEAD
git -C /mnt/datos/Development/clientes/saas-core rev-parse --short origin/main
```
Expected: ambas salidas `86ea8ac`. Si difieren, detener y reportar antes de editar.

- [ ] **Step 3: Reemplazar los tres valores**

En `README.md:37`: `- **HEAD:** \`f90a4ab\`` → `- **HEAD:** \`86ea8ac\``.

En `Operations-Manual.md:10`: `| **saas-core** | main | \`f90a4ab\` | \`f90a4ab\` | Sincronizado |` → `| **saas-core** | main | \`86ea8ac\` | \`86ea8ac\` | Sincronizado |`.

No tocar las otras líneas del archivo: el repo hub ya tiene 7 entradas modificadas/borradas en `docs/` (ver `git -C /mnt/datos/Development status --short -- docs`).

- [ ] **Step 4: Verificar la corrección (pasa)**

```bash
grep -rn "f90a4ab" '/mnt/datos/Development/docs/saas-core/README.md' '/mnt/datos/Development/docs/coordination-hub/Operations-Manual.md'; echo "exit=$?"
git -C /mnt/datos/Development diff --check -- docs/saas-core/README.md docs/coordination-hub/Operations-Manual.md
```
Expected: sin coincidencias (`exit=1` del grep) y `diff --check` sin salida.

- [ ] **Step 5: Gate de commit**

```bash
git -C /mnt/datos/Development diff --stat -- docs/saas-core/README.md docs/coordination-hub/Operations-Manual.md
```
Expected: solo 2 archivos, 3 líneas cambiadas. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development add docs/saas-core/README.md docs/coordination-hub/Operations-Manual.md && git -C /mnt/datos/Development commit -m "docs: sincronizar HEAD de saas-core a 86ea8ac"`. No incluir los otros cambios de `docs/` en ese commit.

---

### Task 2: Clasificar los checkouts sucios

**Files:**
- Create: `docs/superpowers/reports/2026-11-25-checkout-classification.md`

**Interfaces:**
- Consumes: salida de `git status --short` en tres checkouts (spec §2, H3, H5).
- Produces: reporte con 3 filas de clasificación y disposición propuesta; ningún archivo revertido.

- [ ] **Step 1: Verificar que el reporte no existe (falla esperada)**

```bash
test -f '/mnt/datos/Development/clientes/saas-core/docs/superpowers/reports/2026-11-25-checkout-classification.md'; echo "exit=$?"
```
Expected: `exit=1`.

- [ ] **Step 2: Capturar la evidencia**

```bash
git -C /mnt/datos/Development/clientes/saas-core status --short
git -C /mnt/datos/Development/clientes/saas-core/specs status --short
git -C /mnt/datos/Development/.worktrees/saas-core-invoice-authorization status --short
```
Expected: 5 modificados + 6 untracked en `saas-core` (incluye `docs/specs/` y `docs/superpowers/`, este último creado después de escribir la spec), 3 modificados en `specs`, 22 modificados + 15 untracked en el worktree (20 policies + 2 providers; 15 untracked). Si los números cambiaron, registrar los reales en el reporte y no asumir estos.

- [ ] **Step 3: Crear el reporte** con este contenido exacto, ajustando solo los conteos si la evidencia difiere:

```markdown
# Clasificación de checkouts sucios (2026-11-25)

> Gate de la Fase 0 según `docs/superpowers/specs/2026-11-25-saas-core-ddd-lite-design.md` §2.
> Regla: no revertir, sobrescribir ni commitear trabajo ajeno sin instrucción explícita del propietario.

| Checkout | Modificados | Untracked | Clasificación observada | Disposición propuesta |
|---|---|---|---|---|
| `clientes/saas-core` (`86ea8ac`) | 5 | 6 | Trabajo de facturación/PDF/feed más documentos nuevos propios (`docs/specs/`, `docs/superpowers/`) | Separar los documentos propios del trabajo de facturación; confirmar disposición con el propietario |
| `clientes/saas-core/specs` (`90fe6c1`) | 3 | 0 | `QUEUE.md`, `HANDOFF.md` y `POS-001-pos-sale-accounting-and-documents.md` | Confirmar y commitear por separado con `OK` |
| `.worktrees/saas-core-invoice-authorization` | 22 | 15 | Policies y providers de autorización de facturas | No tocar; decidir destino del worktree con el propietario |

## Evidencia

Comandos ejecutados el 2026-11-25: `git -C clientes/saas-core status --short`, `git -C clientes/saas-core/specs status --short` y `git -C .worktrees/saas-core-invoice-authorization status --short`. La salida íntegra se pega aquí, sin resumirla, al ejecutar la tarea. Los hallazgos H3 y H5 de la spec documentan el riesgo de esta área.
```

- [ ] **Step 4: Verificar el reporte (pasa)**

```bash
grep -c '^| `clientes\|^| `\.worktrees' '/mnt/datos/Development/clientes/saas-core/docs/superpowers/reports/2026-11-25-checkout-classification.md'
```
Expected: `3`.

- [ ] **Step 5: Gate de commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core diff --check -- docs/superpowers/reports/2026-11-25-checkout-classification.md
```
Expected: sin salida. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core add docs/superpowers/reports/2026-11-25-checkout-classification.md && git -C /mnt/datos/Development/clientes/saas-core commit -m "docs: clasificar checkouts sucios antes de DDD Lite"`.

---

### Task 3: Diagnosticar la duplicidad de `PROJECT_STATE.md`

**Files:**
- Create: `docs/superpowers/reports/2026-11-25-project-state-reconciliation.md`

**Interfaces:**
- Consumes: `engram.json` (entrada canónica, `AGENTS.md:543`), las dos copias de `PROJECT_STATE.md` y `docs/00_INDEX.md:4`.
- Produces: reporte de diagnóstico con la propuesta de fuente única; todavía no modifica ningún `PROJECT_STATE.md`.

- [ ] **Step 1: Verificar que el reporte no existe (falla esperada)**

```bash
test -f '/mnt/datos/Development/clientes/saas-core/docs/superpowers/reports/2026-11-25-project-state-reconciliation.md'; echo "exit=$?"
```
Expected: `exit=1`.

- [ ] **Step 2: Capturar los datos reales**

```bash
wc -l '/mnt/datos/Development/clientes/saas-core/PROJECT_STATE.md' '/mnt/datos/Development/clientes/saas-core/docs/PROJECT_STATE.md'
head -4 '/mnt/datos/Development/clientes/saas-core/PROJECT_STATE.md'
head -4 '/mnt/datos/Development/clientes/saas-core/docs/PROJECT_STATE.md'
head -6 '/mnt/datos/Development/clientes/saas-core/engram.json'
grep -n 'Stack:' '/mnt/datos/Development/clientes/saas-core/docs/00_INDEX.md'
```
Expected: 571 y 821 líneas; raíz `v1.1.92 / 2026-10-14 / PHP ^8.5`; docs `2026-08-26 / PHP ^8.3`; engram `version 1.1.92 / last_updated 2026-10-21 / php 8.5`; `00_INDEX.md:4` declara PostgreSQL 18 mientras ambos estados declaran 16.14.

- [ ] **Step 3: Crear el reporte** con este contenido exacto:

```markdown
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
```

- [ ] **Step 4: Verificar el reporte (pasa)**

```bash
grep -n 'PostgreSQL 18\|engram.json\|requiere `OK`' '/mnt/datos/Development/clientes/saas-core/docs/superpowers/reports/2026-11-25-project-state-reconciliation.md'
```
Expected: 3 coincidencias como mínimo, incluida la línea del conflicto de PostgreSQL 18.

- [ ] **Step 5: Gate de aprobación y commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core diff --check -- docs/superpowers/reports/2026-11-25-project-state-reconciliation.md
```
Expected: sin salida. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core add docs/superpowers/reports/2026-11-25-project-state-reconciliation.md && git -C /mnt/datos/Development/clientes/saas-core commit -m "docs: diagnosticar duplicidad de PROJECT_STATE"`.

---

### Task 4: Aplicar la consolidación de `PROJECT_STATE.md`

**Files:**
- Modify: `docs/PROJECT_STATE.md:1-4`
- Modify: `PROJECT_STATE.md:1-571` (raíz)

**Interfaces:**
- Consumes: el reporte de Task 3 y el `OK` del propietario a la propuesta.
- Produces: una sola salida legible (`docs/PROJECT_STATE.md`) y un puntero en la raíz.

- [ ] **Step 1: Verificar el estado previo (falla esperada)**

```bash
wc -l '/mnt/datos/Development/clientes/saas-core/PROJECT_STATE.md'
grep -n 'PHP \^8\.3\|2026-08-26' '/mnt/datos/Development/clientes/saas-core/docs/PROJECT_STATE.md'
```
Expected: `571 ... PROJECT_STATE.md` y coincidencias en las líneas 3-4 del archivo docs.

- [ ] **Step 2: Obtener `OK` explícito**

Preguntar al propietario: "¿Apruebas conservar `docs/PROJECT_STATE.md` como salida legible y reemplazar la copia raíz por un puntero?". **Si la respuesta no es `OK`, detener la tarea** y dejar ambos archivos intactos.

- [ ] **Step 3: Actualizar la cabecera de `docs/PROJECT_STATE.md`**

Reemplazar exactamente:

```markdown
> Stack: Laravel ^13.8 · PHP ^8.3 · PostgreSQL 16.14 · Filament ^5.6 · RLS Nativo
> Última actualización: 2026-08-26 (SUPERADMIN PANEL — EXPIRY DOWNGRADE + COMPACT DASHBOARD. 505 TESTS, 1153 ASSERTIONS)
```

por:

```markdown
> Stack: Laravel ^13.8 · PHP ^8.5 · PostgreSQL 16.14 · Filament ^5.6 · RLS Nativo
> Última actualización: 2026-10-21 (snapshot canónico: `engram.json` v1.1.92)
```

Conservar el resto de las 821 líneas sin cambios.

- [ ] **Step 4: Reemplazar el archivo raíz por el puntero**

Contenido completo de `PROJECT_STATE.md` (raíz):

```markdown
# PROJECT STATE — ProyectDashboard

> Este archivo fue consolidado. Fuente canónica: [`engram.json`](engram.json). Estado legible: [`docs/PROJECT_STATE.md`](docs/PROJECT_STATE.md).
> Fecha de consolidación: 2026-11-25. No editar esta copia ni restaurar el contenido histórico sin `OK`.
```

- [ ] **Step 5: Verificar la consolidación (pasa)**

```bash
wc -l '/mnt/datos/Development/clientes/saas-core/PROJECT_STATE.md'
grep -n 'PHP \^8\.5\|2026-10-21' '/mnt/datos/Development/clientes/saas-core/docs/PROJECT_STATE.md'
grep -rn 'PHP \^8\.3' '/mnt/datos/Development/clientes/saas-core/PROJECT_STATE.md' '/mnt/datos/Development/clientes/saas-core/docs/PROJECT_STATE.md'; echo "exit=$?"
```
Expected: `4 ... PROJECT_STATE.md`; coincidencias en `docs/PROJECT_STATE.md:3-4`; `exit=1` (sin `^8.3`).

- [ ] **Step 6: Gate de commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core diff --stat -- PROJECT_STATE.md docs/PROJECT_STATE.md
```
Expected: 2 archivos. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core add PROJECT_STATE.md docs/PROJECT_STATE.md && git -C /mnt/datos/Development/clientes/saas-core commit -m "docs: consolidar PROJECT_STATE en una sola fuente"`.

---

## Fase 1 — Mapa y glosario (spec §5.1 y §5.2)

### Task 5: Crear `docs/domain/CONTEXT_MAP.md`

**Files:**
- Create: `docs/domain/CONTEXT_MAP.md`

**Interfaces:**
- Consumes: spec §5.1 (tabla de contextos) y `ARCHITECTURE_MANIFEST.md:14-26` (módulos reales y `Ventas` futuro).
- Produces: archivo con 7 filas de `app/Modules/` y `Ventas` marcado como no existente.

- [ ] **Step 1: Verificar ausencia (falla esperada)**

```bash
test -f '/mnt/datos/Development/clientes/saas-core/docs/domain/CONTEXT_MAP.md'; echo "exit=$?"
```
Expected: `exit=1`.

- [ ] **Step 2: Crear el archivo** con este contenido exacto:

```markdown
# Mapa de contextos — SaaS Core

> Derivado de `docs/superpowers/specs/2026-11-25-saas-core-ddd-lite-design.md` §5.1.
> Estado: propuesta DDD Lite. No autoriza cambios de código ni de esquema.

## Contextos candidatos

Los módulos de `app/Modules/` se tratan como contextos candidatos: el mapa propone límites, no los impone al código (R-01 de `ARCHITECTURE_MANIFEST.md`).

| Contexto candidato | Módulo | Relación prevista |
|---|---|---|
| Talleres | `app/Modules/Talleres` | Núcleo operativo: activos y órdenes de trabajo. |
| Facturación | `app/Modules/Facturacion` | Consume hechos de Talleres; emite transacciones. |
| Inventario | `app/Modules/Inventario` | Provee `Item`; se acopla a Talleres y Facturación. |
| Caja | `app/Modules/Caja` | Consume transacciones de Facturación; movimientos de efectivo. |
| Presupuestos | `app/Modules/Budget` | Contexto de soporte transversal. |
| Plataforma | `app/Modules/Plataforma` | Identidad, tenant y configuración; sirve a todos los contextos. |
| Shared kernel | `app/Modules/Shared` + `Tenant`, `User`, RLS, `DomainException`, `app/Contracts` | Base compartida obligatoria; no es un contexto de negocio. |

## Fuera del mapa

- `Ventas`: aparece como módulo futuro en `ARCHITECTURE_MANIFEST.md:24`, pero **no existe** en `app/Modules/`. No modelar hasta que exista.
- `docs/adr/009-module-architecture-vertical-slice.md`: decisión *Rejected*. No reabrir sin nueva ADR.

## Lenguaje por contexto

Cada contexto usa los términos del [`GLOSSARY.md`](GLOSSARY.md). Cuando un término tenga más de un sentido —actualmente `Transaction`— el glosario lo marca `en revisión` y el mapa lo registra como solapamiento pendiente, no como cambio de nombre.
```

- [ ] **Step 3: Verificar el contenido (pasa)**

```bash
grep -c '^| .*app/Modules/' '/mnt/datos/Development/clientes/saas-core/docs/domain/CONTEXT_MAP.md'
grep -n 'Ventas.*no existe\|Rejected' '/mnt/datos/Development/clientes/saas-core/docs/domain/CONTEXT_MAP.md'
git -C /mnt/datos/Development/clientes/saas-core diff --check -- docs/domain/CONTEXT_MAP.md
```
Expected: `7` filas de tabla con `app/Modules/` en el primer comando; 2 coincidencias en el segundo; sin salida en `diff --check`.

- [ ] **Step 4: Gate de commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core status --short -- docs/domain/CONTEXT_MAP.md
```
Expected: `?? docs/domain/CONTEXT_MAP.md`. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core add docs/domain/CONTEXT_MAP.md && git -C /mnt/datos/Development/clientes/saas-core commit -m "docs: añadir mapa de contextos DDD Lite"`.

---

### Task 6: Crear `docs/domain/GLOSSARY.md`

**Files:**
- Create: `docs/domain/GLOSSARY.md`

**Interfaces:**
- Consumes: spec §5.2 (tabla de términos) y hallazgos H2 (polisemia de `Transaction`) y H8 (ODD vs DDD).
- Produces: tabla de 5 columnas con 7 términos canónicos y 4 entradas metodológicas.

- [ ] **Step 1: Verificar ausencia (falla esperada)**

```bash
test -f '/mnt/datos/Development/clientes/saas-core/docs/domain/GLOSSARY.md'; echo "exit=$?"
```
Expected: `exit=1`.

- [ ] **Step 2: Crear el archivo** con este contenido exacto:

```markdown
# Glosario — SaaS Core

> Derivado de `docs/superpowers/specs/2026-11-25-saas-core-ddd-lite-design.md` §5.2.
> Regla: documentar, no renombrar. Los símbolos de código actuales se conservan.

| Término canónico | Sinónimos prohibidos | Módulo | Símbolo en código | Estado |
|---|---|---|---|---|
| `Asset` | vehicles, machinery | Talleres | `App\Modules\Talleres\Models\Asset` | vigente |
| `Item` | spare_parts, products | Inventario | `App\Modules\Inventario\Models\Item` | vigente |
| `Contact` | clients, suppliers | Plataforma/Shared | `App\Models\Contact` | vigente |
| `Transaction` | invoices, receipts | Facturacion, Caja | `App\Modules\Facturacion\Models\Transaction` | en revisión (H2) |
| `Member` | employees, staff | Plataforma | `App\Models\Member` | vigente |
| `Tenant` | organization, company | Shared kernel | `App\Models\Tenant` | vigente |
| `RLS` | row level security (como nombre de proceso) | Shared kernel | políticas PostgreSQL | vigente |

## Solapamientos pendientes

- `Transaction`: `Facturacion` y `Caja` pueden dar sentidos distintos al mismo término (H2). No renombrar; resolver con el propietario antes de declarar invariantes.

## Shared kernel

La descripción operativa de RLS y del tenant está en [`docs/01_MULTI_TENANT_FLOW.md`](../01_MULTI_TENANT_FLOW.md); este glosario solo fija el término `RLS` y prohíbe usarlo como nombre de proceso.

## Glosario metodológico

| Término | Significado | No confundir con |
|---|---|---|
| ODD | *Organic Driven Development*: enrutador proporcional de trabajo (DEC-0002). | DDD |
| DDD Lite | Arquitectura de dominio por módulos (`ARCHITECTURE_MANIFEST.md` R-01). | ODD, CQRS, Event Sourcing |
| `OK` | Autorización para el plan general y para crear/editar documentación (`AGENTS.md:513`). | `APROBADO` |
| `APROBADO` | Token literal para migraciones y ejecución de esquema (`AGENTS.md:434-435`). | `OK`, `dale`, `procede` |
```

- [ ] **Step 3: Verificar el contenido (pasa)**

```bash
sed -n '5p' '/mnt/datos/Development/clientes/saas-core/docs/domain/GLOSSARY.md'
grep -n 'Transaction.*en revisión\|ODD.*Organic\|APROBADO.*Token literal' '/mnt/datos/Development/clientes/saas-core/docs/domain/GLOSSARY.md'
grep -c '^| `' '/mnt/datos/Development/clientes/saas-core/docs/domain/GLOSSARY.md'
git -C /mnt/datos/Development/clientes/saas-core diff --check -- docs/domain/GLOSSARY.md
```
Expected: cabecera con exactamente 5 columnas; 3 coincidencias; `9` filas que empiezan con término entre backticks (7 canónicos + 2 metodológicos con backticks; `ODD` y `DDD Lite` van sin ellos); sin salida en `diff --check`.

- [ ] **Step 4: Gate de commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core status --short -- docs/domain/GLOSSARY.md
```
Expected: `?? docs/domain/GLOSSARY.md`. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core add docs/domain/GLOSSARY.md && git -C /mnt/datos/Development/clientes/saas-core commit -m "docs: añadir glosario de lenguaje ubicuo"`.

---

## Fase 2 — Gate de trabajo (spec §5.3)

### Task 7: Añadir el checklist DDD Lite a `WORK_ITEM.md`

**Files:**
- Modify: `specs/templates/WORK_ITEM.md:28-33` (insertar entre "Criterios de aceptación" y "Verificación")

**Interfaces:**
- Consumes: spec §5.3 (cinco preguntas) y `docs/domain/GLOSSARY.md` de Task 6.
- Produces: cinco casillas verificables en el template; los work-items existentes no se editan.

- [ ] **Step 1: Verificar ausencia (falla esperada)**

```bash
grep -n 'Checklist DDD Lite' '/mnt/datos/Development/clientes/saas-core/specs/templates/WORK_ITEM.md'; echo "exit=$?"
```
Expected: `exit=1`.

- [ ] **Step 2: Insertar la sección** inmediatamente después de la línea 31 (`- [ ] Criterio verificable 2.`) y antes de `## Verificación`:

```markdown

## Checklist DDD Lite (riesgo medio/alto)

- [ ] El trabajo nombra el contexto o módulo al que pertenece.
- [ ] Usa los términos de `docs/domain/GLOSSARY.md` y evita sinónimos prohibidos.
- [ ] Declara la invariante de negocio que protege.
- [ ] Identifica el evento o efecto observable, aunque no se implemente como evento de dominio.
- [ ] Declara el impacto en RLS/`tenant_id` y en el shared kernel.
```

- [ ] **Step 3: Verificar el contenido (pasa)**

```bash
grep -A6 'Checklist DDD Lite' '/mnt/datos/Development/clientes/saas-core/specs/templates/WORK_ITEM.md'
git -C /mnt/datos/Development/clientes/saas-core/specs diff --check -- templates/WORK_ITEM.md
```
Expected: 5 líneas `- [ ]`; sin salida en `diff --check`. Confirmar que el orden de secciones sigue siendo `Criterios de aceptación` → `Checklist` → `Verificación`.

- [ ] **Step 4: Gate de commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core/specs diff --stat -- templates/WORK_ITEM.md
```
Expected: 1 archivo, +8 líneas. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core/specs add templates/WORK_ITEM.md && git -C /mnt/datos/Development/clientes/saas-core/specs commit -m "docs: añadir checklist DDD Lite al template de work-item"`. No incluir `QUEUE.md`, `HANDOFF.md` ni el work-item POS-001 en ese commit (Task 2 los clasificó por separado).

---

## Fase 3 — Cierre (spec §8)

### Task 8: Actualizar `docs/00_INDEX.md`

**Files:**
- Modify: `docs/00_INDEX.md:16-17`

**Interfaces:**
- Consumes: Tasks 4-6 (archivos ya creados) y spec §3 (acción recomendada para el índice).
- Produces: navegación con los dos artefactos `docs/domain/` y rutas corregidas.

- [ ] **Step 1: Verificar el estado previo (falla esperada)**

```bash
grep -n 'proyect-dashboard/docs\|CONTEXT_MAP' '/mnt/datos/Development/clientes/saas-core/docs/00_INDEX.md'; echo "exit=$?"
```
Expected: 2 coincidencias con `proyect-dashboard/docs` y ninguna con `CONTEXT_MAP`.

- [ ] **Step 2: Reemplazar las dos filas**

Reemplazar exactamente:

```markdown
| `proyect-dashboard/docs/PROJECT_STATE.md` | Todos | Estado actual del proyecto |
| `proyect-dashboard/docs/WORKFLOW.md` | Todos | Cómo operar con agentes IA |
```

por:

```markdown
| `docs/domain/CONTEXT_MAP.md` | Todos | Contextos candidatos y límites DDD Lite |
| `docs/domain/GLOSSARY.md` | Todos | Lenguaje ubicuo: término ↔ símbolo en código |
| `docs/PROJECT_STATE.md` | Todos | Estado legible del proyecto (fuente canónica: `engram.json`) |
| `docs/WORKFLOW.md` | Todos | Cómo operar con agentes IA (`AGENTS.md` prevalece) |
```

- [ ] **Step 3: Verificar (pasa)**

```bash
grep -n 'docs/domain/\|docs/PROJECT_STATE.md\|docs/WORKFLOW.md' '/mnt/datos/Development/clientes/saas-core/docs/00_INDEX.md'
grep -n 'proyect-dashboard/docs' '/mnt/datos/Development/clientes/saas-core/docs/00_INDEX.md'; echo "exit=$?"
```
Expected: 4 rutas nuevas; `exit=1`.

- [ ] **Step 4: Gate de commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core diff --check -- docs/00_INDEX.md
```
Expected: sin salida. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core add docs/00_INDEX.md && git -C /mnt/datos/Development/clientes/saas-core commit -m "docs: enlazar artefactos DDD Lite desde el índice"`.

---

### Task 9: Referenciar el checklist en `03_SDLC_FEATURE_LIFECYCLE.md`

**Files:**
- Modify: `docs/03_SDLC_FEATURE_LIFECYCLE.md:27`

**Interfaces:**
- Consumes: Task 7 (`specs/templates/WORK_ITEM.md` ya tiene la sección).
- Produces: Fase 1 del SDLC apunta al checklist para riesgo medio/alto.

- [ ] **Step 1: Verificar ausencia (falla esperada)**

```bash
grep -n 'Checklist DDD Lite' '/mnt/datos/Development/clientes/saas-core/docs/03_SDLC_FEATURE_LIFECYCLE.md'; echo "exit=$?"
```
Expected: `exit=1`.

- [ ] **Step 2: Insertar el párrafo** justo después de la línea 27 (`Antes de escribir una sola línea de código, el agente o desarrollador debe producir un documento con:`) y antes del bloque `markdown## Feature`:

```markdown

Para trabajo de riesgo medio/alto, completar además el checklist DDD Lite de `specs/templates/WORK_ITEM.md`: contexto, términos del glosario, invariante, efecto observable e impacto en RLS.
```

- [ ] **Step 3: Verificar (pasa)**

```bash
grep -n 'checklist DDD Lite' '/mnt/datos/Development/clientes/saas-core/docs/03_SDLC_FEATURE_LIFECYCLE.md'
git -C /mnt/datos/Development/clientes/saas-core diff --check -- docs/03_SDLC_FEATURE_LIFECYCLE.md
```
Expected: 1 coincidencia en Fase 1; sin salida en `diff --check`.

- [ ] **Step 4: Gate de commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core diff --stat -- docs/03_SDLC_FEATURE_LIFECYCLE.md
```
Expected: 1 archivo, +2 líneas. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core add docs/03_SDLC_FEATURE_LIFECYCLE.md && git -C /mnt/datos/Development/clientes/saas-core commit -m "docs: vincular checklist DDD Lite al SDLC"`.

---

### Task 10: Registrar DEC-0004 en el hub

**Files:**
- Modify: `/mnt/datos/Development/docs/coordination-hub/DECISIONS.md` (añadir al final)

**Interfaces:**
- Consumes: spec §1, §2 y §8; DEC-0002 ya existente en el mismo archivo.
- Produces: decisión `Propuesta` (no aprobada automáticamente) que enlaza la spec.

- [ ] **Step 1: Verificar ausencia (falla esperada)**

```bash
grep -n 'DEC-0004' '/mnt/datos/Development/docs/coordination-hub/DECISIONS.md'; echo "exit=$?"
```
Expected: `exit=1`.

- [ ] **Step 2: Añadir la decisión al final del archivo**

```markdown

## DEC-0004 — DDD Lite como base de dominio de SaaS Core

- **Estado:** Propuesta (requiere aprobación del propietario)
- **Fecha:** 2026-11-25
- **Ámbito:** saas-core; gobernanza transversal solo por la referencia metodológica
- **Decisor:** propietario del producto
- **Contexto:** `ARCHITECTURE_MANIFEST.md` R-01 ya exige negocio dentro de `app/Modules/`; la Fase 5 de `PLAN-ESTABILIZACION-2026-11-22.md` pide mapa, glosario y checklist, pero no se ejecutó. El inventario `docs/superpowers/specs/2026-11-25-saas-core-ddd-lite-design.md` documenta diez hallazgos.
- **Opciones consideradas:** (A) DDD Lite + hallazgos; (B) modelado táctico con agregados/eventos; (C) solo auditoría. Se eligió A en el brainstorming del 2026-11-25.
- **Decisión:** Adoptar `CONTEXT_MAP.md`, `GLOSSARY.md` y el checklist de cinco preguntas como base DDD Lite. No introducir CQRS, Event Sourcing, microservicios ni agregados autorizados sin necesidad observada y aprobación específica.
- **Consecuencias y riesgos:** los términos polisémicos (`Transaction`) quedan `en revisión`; la estabilización de la fuente de verdad es condición previa (spec §2).
- **Límites de autorización:** esta decisión aprueba documentar; no autoriza código, migraciones, renombrados ni commits sin `OK`.
- **Condición de revisión:** cuando exista un work-item de riesgo medio/alto que use el checklist, o antes de modelar agregados.
```

- [ ] **Step 3: Verificar (pasa)**

```bash
grep -n 'DEC-0004\|Estado:\*\* Propuesta' '/mnt/datos/Development/docs/coordination-hub/DECISIONS.md'
git -C /mnt/datos/Development diff --check -- docs/coordination-hub/DECISIONS.md
```
Expected: encabezado `DEC-0004` y su línea de estado; sin salida en `diff --check`.

- [ ] **Step 4: Gate de commit**

```bash
git -C /mnt/datos/Development diff --stat -- docs/coordination-hub/DECISIONS.md
```
Expected: 1 archivo, +13 líneas (blank inicial + encabezado + blank + 10 viñetas). **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development add docs/coordination-hub/DECISIONS.md && git -C /mnt/datos/Development commit -m "docs: proponer DEC-0004 de DDD Lite para saas-core"`. No incluir los otros cambios pendientes en `docs/coordination-hub/`.

---

### Task 11: Alinear `WORKFLOW.md` con el token de autorización vigente

**Files:**
- Modify: `docs/WORKFLOW.md:18,141,149`

**Interfaces:**
- Consumes: spec §3 (fila `WORKFLOW.md`, acción recomendada) y §4 (precedencia de `AGENTS.md`); `AGENTS.md:513` y `AGENTS.md:434-435`.
- Produces: `OK` para aprobación de spec/plan; `APROBADO` solo para esquema y migraciones.

- [ ] **Step 1: Verificar el conflicto (falla esperada)**

```bash
grep -n 'APROBADO' '/mnt/datos/Development/clientes/saas-core/docs/WORKFLOW.md'
```
Expected: coincide en 18, 27, 28, 42, 81, 141 y 149. Las de 27, 28, 42 y 81 son correctas (esquema/migración); las de 18, 141 y 149 generalizan el token.

- [ ] **Step 2: Reemplazar exactamente tres líneas**

Línea 18: `TÚ: Revisas → escribes APROBADO` → `TÚ: Revisas → escribes OK`.

Línea 141: `Lo lees, si estás de acuerdo dices **"APROBADO"**, y yo ejecuto todo.` → `Lo lees, si estás de acuerdo dices **"OK"** y yo ejecuto el plan aprobado; \`APROBADO\` se pide por separado solo para migraciones o esquema (\`AGENTS.md:434-435\`).`

Línea 149: `2️⃣ "APROBADO"             → Yo ejecuto TODO` → `2️⃣ "OK"                   → Yo ejecuto el plan aprobado`.

No tocar las líneas 27, 28, 42 ni 81: allí `APROBADO` es la regla correcta.

- [ ] **Step 3: Verificar (pasa)**

```bash
grep -n 'escribes OK\|Yo ejecuto el plan\|APROBADO' '/mnt/datos/Development/clientes/saas-core/docs/WORKFLOW.md'
git -C /mnt/datos/Development/clientes/saas-core diff --check -- docs/WORKFLOW.md
```
Expected: `OK` en 18, 141 y 149; `APROBADO` solo en 27, 28, 42, 81 y en la aclaración de 141; `diff --check` sin salida.

- [ ] **Step 4: Gate de commit**

```bash
git -C /mnt/datos/Development/clientes/saas-core diff --stat -- docs/WORKFLOW.md
```
Expected: 1 archivo, 3 líneas modificadas. **No hacer commit sin `OK`.** Con `OK`: `git -C /mnt/datos/Development/clientes/saas-core add docs/WORKFLOW.md && git -C /mnt/datos/Development/clientes/saas-core commit -m "docs: alinear WORKFLOW con el token OK/APROBADO de AGENTS"`.

---

## Verificación final del plan

Tras la Task 11, ejecutar una sola pasada para confirmar que el plan cubre la spec:

```bash
grep -c '^### Task ' '/mnt/datos/Development/clientes/saas-core/docs/superpowers/plans/2026-11-25-saas-core-ddd-lite.md'
ls '/mnt/datos/Development/clientes/saas-core/docs/domain/CONTEXT_MAP.md' '/mnt/datos/Development/clientes/saas-core/docs/domain/GLOSSARY.md' '/mnt/datos/Development/clientes/saas-core/docs/superpowers/reports/2026-11-25-checkout-classification.md' '/mnt/datos/Development/clientes/saas-core/docs/superpowers/reports/2026-11-25-project-state-reconciliation.md'
grep -n -i 'checklist DDD Lite' '/mnt/datos/Development/clientes/saas-core/specs/templates/WORK_ITEM.md' '/mnt/datos/Development/clientes/saas-core/docs/03_SDLC_FEATURE_LIFECYCLE.md'
grep -rn 'f90a4ab' '/mnt/datos/Development/docs/saas-core/README.md' '/mnt/datos/Development/docs/coordination-hub/Operations-Manual.md'; echo "exit=$?"
grep -n 'DEC-0004' '/mnt/datos/Development/docs/coordination-hub/DECISIONS.md'
grep -n -i 'escribes OK\|yo ejecuto el plan' '/mnt/datos/Development/clientes/saas-core/docs/WORKFLOW.md'
git -C /mnt/datos/Development diff --name-only 1e2725a..a22c337
git -C /mnt/datos/Development/clientes/saas-core diff --name-only 86ea8ac..3ef3d83
git -C /mnt/datos/Development/clientes/saas-core/specs diff --name-only 90fe6c1..06f8ad7
git -C /mnt/datos/Development status -sb | head -1
git -C /mnt/datos/Development/clientes/saas-core status -sb | head -1
git -C /mnt/datos/Development/clientes/saas-core/specs status -sb | head -1
git -C /mnt/datos/Development/.worktrees/saas-core-invoice-authorization status --short | wc -l
```

Expected: 11 tareas; 4 archivos nuevos listados; 2 referencias al checklist; `exit=1` en `f90a4ab`; `DEC-0004` presente; 3 coincidencias en `WORKFLOW.md`; las tres listas de archivos contienen SOLO documentación (`docs/`, `PROJECT_STATE.md` o `templates/`), sin `app/`, `tests/`, `database/`, `resources/` ni policies; las ramas están `adelante 4`, `adelante 9` y `adelante 2` (sin push); el worktree de autorización conserva 37 entradas (22 modificados + 15 untracked) y no fue tocado. Los archivos sucios preexistentes en `saas-core` y en el hub son trabajo ajeno: se verifican como intactos, no como ausentes. Si aparece algún archivo de código en las listas de commits, la ejecución se desvió del plan: detener y reportar.
