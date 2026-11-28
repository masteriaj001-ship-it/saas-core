# SaaS Core — Especificación de diseño: inventario de procesos y DDD Lite

> Fecha: 2026-11-25
> Estado: propuesta aprobada en brainstorming; pendiente de revisión humana
> Repo: `/mnt/datos/Development/clientes/saas-core`
> HEAD observado: `86ea8ac` (`main`, igual que `origin/main`)
> Tipo: documento de diseño. No autoriza código, migraciones ni policies.

---

## 1. Propósito y no-goals

**Propósito.** Producir una fuente única de análisis para SaaS Core que:

1. Inventaríe el manual de procesos vigente y clasifique cada pieza por estado.
2. Establezca la base de **DDD Lite** para todo el producto, respetando la regla R-01 de `ARCHITECTURE_MANIFEST.md` (`Todo el código de negocio vive dentro de app/Modules/{Modulo}/`).
3. Documente los hallazgos de lo que se pasó por alto y las mejoras que DDD permite, como observaciones con evidencia, no como cambios autorizados.

**Alcance.** Los siete módulos presentes en `app/Modules/` (`Talleres`, `Facturacion`, `Inventario`, `Caja`, `Budget`, `Plataforma`, `Shared`), la gobernanza de `AGENTS.md`, `ARCHITECTURE_MANIFEST.md`, `docs/`, `specs/` y la capa transversal de `/mnt/datos/Development/docs/coordination-hub/`. El worktree `fix/invoice-authorization-immutability` se usa como entrada de hallazgos, no como objetivo de implementación.

**No-goals explícitos.**

- No crear ni ejecutar migraciones.
- No modificar código de aplicación, policies, models ni tests.
- No introducir CQRS, Event Sourcing, microservicios ni Vertical Slice (ADR-009 la rechaza).
- No declarar agregados ni eventos de dominio como autorizados; aparecen solo en el apéndice de hallazgos.
- No renombrar términos del código ni de la base de datos.
- No hacer commit ni push sin `OK` del propietario.

---

## 2. Gate y política de aprobación

La spec es documentación de análisis, pero hereda la matriz de autorizaciones vigente:

| Acción | Token requerido | Aplicación en esta spec |
|---|---|---|
| Crear/editar este archivo de diseño | `OK` del propietario | Solicitado y aprobado para la creación; el commit posterior requiere `OK`. |
| Crear `docs/domain/CONTEXT_MAP.md` y `GLOSSARY.md` | `OK` del propietario | Queda para el plan de implementación; no se ejecuta aquí. |
| Editar `specs/templates/WORK_ITEM.md` | `OK` del propietario | Queda para el plan de implementación. |
| Ejecutar cualquier migración o `php artisan migrate` | `APROBADO` literal de John | Prohibido en esta fase. Ni `ok`, ni `dale`, ni `procede`. |
| Push de `saas-core` | `OK` + SEC-004 `done` | No aplica en esta fase. |

**Condición previa a cualquier implementación futura.** El plan de estabilización (`/mnt/datos/Development/docs/coordination-hub/PLAN-ESTABILIZACION-2026-11-22.md`, §8) ordena hacer durable la fuente de verdad antes de añadir metodología o DDD. Por tanto, el plan de implementación derivado de esta spec debe comenzar con una Fase 0 de estabilización:

- Resolver la deriva entre el HEAD real `86ea8ac` y las referencias `f90a4ab` en `docs/saas-core/README.md` y `coordination-hub/Operations-Manual.md`.
- Consolidar las dos copias de `PROJECT_STATE.md` (raíz y `docs/`).
- Clasificar y confirmar los checkouts sucios: 5 modificados y 5 untracked en `clientes/saas-core`, 3 modificados en `clientes/saas-core/specs`, y ~20 policies + ~17 untracked en el worktree de autorización.
- No mezclar ese trabajo con cambios de modelo de dominio.

---

## 3. Inventario del manual de procesos

Estados usados: `vigente` (autoridad actual), `derivado` (copia o resumen de otra fuente), `histórico` (no vigente), `en conflicto` (contradice a otra fuente), `no versionado` (existe en disco sin seguimiento).

| Documento | Ruta | Estado | Audiencia | Acción recomendada |
|---|---|---|---|---|
| `00_INDEX.md` | `docs/00_INDEX.md` | vigente | Todos | Mantener como portal; añadir enlaces a `docs/domain/` cuando existan y corregir la ruta de `PROJECT_STATE.md`. |
| `01_MULTI_TENANT_FLOW.md` | `docs/01_MULTI_TENANT_FLOW.md` | vigente | Todos | Vincular desde el glosario como descripción del shared kernel RLS. |
| `02_ELOQUENT_AND_MIGRATIONS.md` | `docs/02_ELOQUENT_AND_MIGRATIONS.md` | vigente | Devs | Sin cambios en esta fase; recordar que cualquier migración exige `APROBADO`. |
| `03_SDLC_FEATURE_LIFECYCLE.md` | `docs/03_SDLC_FEATURE_LIFECYCLE.md` | vigente | Todos | Añadir referencia al checklist DDD Lite en Fase 1; conservar la “Regla absoluta #0”. |
| `WORKFLOW.md` | `docs/WORKFLOW.md` | en conflicto | Todos | Alinear con `AGENTS.md`: `OK` para plan general, `APROBADO` solo para esquema/migración (`WORKFLOW.md` generaliza `APROBADO`); no eliminar el archivo sin `OK`. |
| `PIPELINE.md` | `docs/PIPELINE.md` | vigente | Devs | Mantener como procedimiento del pipeline headless; vincular al gate `Plan+OK`. |
| `LEARNING_GUIDE.md` | `docs/LEARNING_GUIDE.md` | derivado | Todos | No duplicar contenido; apuntar al índice y a `specs/`. |
| `AGENTS.md` | `AGENTS.md` | vigente | Agentes IA | Autoridad operativa: gates, RLS, tests y `APROBADO`. |
| `ARCHITECTURE_MANIFEST.md` | `ARCHITECTURE_MANIFEST.md` | vigente | Arquitectos | Autoridad arquitectónica: R-01…R-05; prevalece en decisiones de arquitectura. |
| `specs/README.md` | `specs/README.md` | vigente | Agentes/PM | Fuente canónica de tareas; orden de lectura `README → QUEUE → HANDOFF → work-item`. |
| `specs/QUEUE.md` | `specs/QUEUE.md` | vigente | Agentes/PM | Estados `draft/ready/approved/in_progress/blocked/review/done`; actualmente modificado sin commit. |
| `specs/HANDOFF.md` | `specs/HANDOFF.md` | vigente | Agentes/PM | Consolidar entregas con evidencia real; contiene refs históricas `9ab285c`/`f90a4ab`. |
| `specs/templates/WORK_ITEM.md` | `specs/templates/WORK_ITEM.md` | vigente | Agentes/PM | Añadir checklist DDD Lite para riesgo medio/alto en el plan de implementación. |
| `PROJECT_STATE.md` (raíz) | `PROJECT_STATE.md` | derivado | Todos | Consolidar con la copia en `docs/`. |
| `PROJECT_STATE.md` (docs) | `docs/PROJECT_STATE.md` | derivado | Todos | Consolidar con la copia raíz; contiene la sección 8 “Arquitectura Modular (DDD Lite)”. |
| `adr/009-module-architecture-vertical-slice.md` | `docs/adr/009-...md` | histórico | Arquitectos | Citado como decisión *Rejected*; no reabrir sin nueva ADR. |
| `docs/specs/POS-IMPROVEMENT_PLAN.md` y `POS-MOCKUP-IMPROVED.md` | `docs/specs/` | no versionado | PM/Devs | Evaluar si se incorporan a `specs/` o se descartan en la Fase 0. |
| Operaciones del workspace | `/mnt/datos/Development/docs/coordination-hub/Operations-Manual.md` | vigente | Todos | Manual operativo transversal: preflight, RACI, handoff, tokens. |
| Modelo operativo | `/mnt/datos/Development/docs/coordination-hub/OPERATING_MODEL.md` | vigente | Todos | Define ODD + FDD ligero + TDD + SDD selectivo; no es DDD. |
| Decisiones | `/mnt/datos/Development/docs/coordination-hub/DECISIONS.md` | vigente | Todos | DEC-0002 aprueba ODD; registrar aquí cualquier decisión DDD futura. |
| Plan de estabilización | `/mnt/datos/Development/docs/coordination-hub/PLAN-ESTABILIZACION-2026-11-22.md` | vigente | Todos | §8 define la Fase 5 DDD Lite y su condición previa. |
| Archive SPECS | `/mnt/datos/Development/docs/archive/SPECS/` | histórico | Todos | Marcado “DOCUMENTO HISTÓRICO — NO IMPLEMENTAR”. |

---

## 4. Jerarquía de fuentes de verdad

Cuando dos fuentes se contradigan, se aplica este orden y la contradicción se registra en el inventario:

1. **`specs/`** para tareas y estado de trabajo (`README.md` → `QUEUE.md` → `HANDOFF.md` → work-item).
2. **`AGENTS.md`** para reglas operativas, gates, RLS y tokens de aprobación.
3. **`ARCHITECTURE_MANIFEST.md`** para decisiones arquitectónicas (R-01…R-05).
4. **`engram.json`** para el snapshot canónico del estado del proyecto; `PROJECT_STATE.md` es derivado.
5. **`coordination-hub/`** para gobernanza transversal, decisiones y prioridades del workspace.
6. **Chat/hilos de conversación**: no son fuente de verdad, salvo que su contenido se haya volcado en alguno de los documentos anteriores.

Contradicciones ya identificadas y su resolución declarada: `WORKFLOW.md:141,149` generaliza `APROBADO` a toda la ejecución (“APROBADO → Yo ejecuto TODO”), mientras `AGENTS.md:513` define la “Regla de plan + OK” para trabajo general y reserva `APROBADO` para migraciones/esquema (`AGENTS.md:434-435,464-465`) → gana `AGENTS.md` en ambos ámbitos; `PROJECT_STATE.md` duplicado → gana `engram.json` como entrada y `docs/PROJECT_STATE.md` como salida acordada tras la Fase 0.

---

## 5. DDD Lite propuesto

### 5.1 Mapa de contextos (`docs/domain/CONTEXT_MAP.md`)

Los módulos se tratan como **contextos candidatos**. El mapa es propuesta de límites, no una imposición sobre el código.

| Contexto candidato | Módulo | Relación prevista |
|---|---|---|
| Talleres | `app/Modules/Talleres` | Núcleo operativo: activos y órdenes de trabajo. |
| Facturación | `app/Modules/Facturacion` | Consume hechos de Talleres; emite transacciones. |
| Inventario | `app/Modules/Inventario` | Provee `Item`; se acopla a Talleres y Facturación. |
| Caja | `app/Modules/Caja` | Consume transacciones de Facturación; movimientos de efectivo. |
| Presupuestos | `app/Modules/Budget` | Contexto de soporte transversal. |
| Plataforma | `app/Modules/Plataforma` | Identidad, tenant y configuración; sirve a todos los contextos. |
| Shared kernel | `app/Modules/Shared` + `Tenant`, `User`, RLS, `DomainException`, `app/Contracts` | Base compartida obligatoria; no es un contexto de negocio. |

`Ventas` aparece en `ARCHITECTURE_MANIFEST.md` como módulo futuro. El mapa lo registrará como **no existente**, para evitar confundir deseo con código real.

### 5.2 Glosario (`docs/domain/GLOSSARY.md`)

El glosario usará los términos canónicos de Zero Redundancy ya vigentes en `docs/00_INDEX.md`:

| Término canónico | Sinónimos prohibidos | Módulo | Símbolo en código | Estado |
|---|---|---|---|---|
| `Asset` | vehicles, machinery | Talleres | `App\Modules\Talleres\Models\Asset` | vigente |
| `Item` | spare_parts, products | Inventario | `App\Modules\Inventario\Models\Item` | vigente |
| `Contact` | clients, suppliers | Plataforma/Shared | `App\Models\Contact` | vigente |
| `Transaction` | invoices, receipts | Facturacion, Caja | `App\Modules\Facturacion\Models\Transaction` | en revisión (polisemia, ver H2) |
| `Member` | employees, staff | Plataforma | `App\Models\Member` | vigente |
| `Tenant` | organization, company | Shared kernel | `App\Models\Tenant` | vigente |
| `RLS` | row level security (como nombre de proceso) | Shared kernel | políticas PostgreSQL | vigente |

Regla: **documentar, no renombrar**. La columna `estado` marca `en revisión` cuando un término tiene más de un sentido por contexto.

### 5.3 Checklist DDD Lite para `specs/templates/WORK_ITEM.md`

Para trabajo de riesgo medio/alto, cinco preguntas verificables:

1. ¿El trabajo nombra el contexto o módulo al que pertenece?
2. ¿Usa los términos del glosario y evita sinónimos prohibidos?
3. ¿Declara la invariante de negocio que protege?
4. ¿Identifica el evento o efecto observable, aunque no se implemente como evento de dominio?
5. ¿Declara el impacto en RLS/`tenant_id` y en el shared kernel?

Estas preguntas se añadirán al template en el plan de implementación, no en esta spec.

---

## 6. Hallazgos y mejoras habilitadas por DDD

| # | Hallazgo y evidencia | Recomendación | Destino |
|---|---|---|---|
| H1 | No existe `docs/domain/`; la Fase 5 del plan lo pide, pero nunca se ejecutó (`PLAN-ESTABILIZACION...md:401-409`; `ls docs/domain` → no existe). | Hacer explícitos contexto y lenguaje antes de agregar módulos. | `CONTEXT_MAP.md`, `GLOSSARY.md` |
| H2 | `Transaction` unifica invoices, receipts y pagos en `docs/00_INDEX.md:33`, pero `Facturacion` y `Caja` le dan sentidos distintos. | Glosario por contexto; no renombrar en esta fase. | `GLOSSARY.md`, hallazgo abierto |
| H3 | RLS/`tenant_id` aparece como regla global en `00_INDEX.md:24`, `01_MULTI_TENANT_FLOW.md`, `AGENTS.md` y policies; el worktree tiene ~20 policies modificadas. | Tratarlo como shared kernel/invariante con dueño único; reducir duplicación. | `CONTEXT_MAP.md`, Fase 0 |
| H4 | Eventos implícitos: `WorkOrderObserver` (actividad + webhook n8n), `LowStockNotification`, `OverdueCreditNotification` y `event()` en `CashMovementService`. | Nombrarlos como eventos de dominio candidatos, sin Event Sourcing. | Apéndice, decisión futura |
| H5 | Invariantes viven en plantillas (`FEATURE_SPEC` de `03_SDLC...:41`) o en bugs (inmutabilidad de factura en el worktree), no en un inventario. | Registrar invariantes por contexto en el checklist. | `WORK_ITEM.md` |
| H6 | Deriva: dos `PROJECT_STATE.md`; HEAD real `86ea8ac` vs `f90a4ab` en `docs/saas-core/README.md` y `Operations-Manual.md`; `specs/` con 3 archivos modificados. | Una sola fuente de verdad por contexto. | Fase 0 del plan |
| H7 | `AGENTS.md:513` define “Regla de plan + OK” para trabajo general, pero `AGENTS.md:434-435,464-465` y `WORKFLOW.md:141,149` exigen `APROBADO` para migraciones; `WORKFLOW.md` además lo generaliza a “APROBADO → Yo ejecuto TODO”. | Lenguaje ubicuo operativo: un token por tipo de acción (`OK` = plan general, `APROBADO` = esquema/migración). | Inventario, `GLOSSARY.md` |
| H8 | ODD (*Organic Driven Development*, `/docs/coordination-hub/OPERATING_MODEL.md` y DEC-0002) se confunde con DDD. | Glosario metodológico: ODD = enrutamiento; DDD Lite = arquitectura de dominio. | `GLOSSARY.md` |
| H9 | `ARCHITECTURE_MANIFEST.md:24-26` marca `Ventas`/`Inventario` como futuro, pero existen 7 módulos reales en `app/Modules/`. | El mapa refleja el código real y marca deseo vs realidad. | `CONTEXT_MAP.md` |
| H10 | No hay checklist DDD Lite en `specs/templates/WORK_ITEM.md` (1.072 B, sin sección DDD). | Gate reproducible de cinco preguntas para riesgo medio/alto. | `WORK_ITEM.md` |

Ninguno de estos hallazgos autoriza por sí solo un cambio de código. Cada recomendación tiene un destino documental o una Fase 0; si implica código, pasa por el gate del §2.

---

## 7. Criterios de aceptación de esta spec

La spec se considera válida cuando:

1. El inventario cubre los documentos listados y asigna a cada uno estado y acción.
2. El mapa incluye los siete módulos reales más el shared kernel, y registra `Ventas` como no existente.
3. El glosario tiene las cinco columnas definidas y marca `Transaction` como `en revisión`.
4. El checklist DDD Lite contiene cinco preguntas verificables.
5. Los hallazgos H1–H10 incluyen evidencia con ruta, recomendación y destino.
6. El gate del §2 aparece por escrito y no contradice R-01 ni `AGENTS.md`.
7. No queda texto `TBD`, `TODO` ni instrucciones ambiguas sobre qué es autorizado y qué es solo propuesto.
8. El HEAD citado coincide con `git rev-parse --short HEAD` al momento de la revisión, o la diferencia está explicada.

---

## 8. Transición

Tras la revisión humana de este archivo se invocará la habilidad `writing-plans` para producir el plan de implementación. Ese plan propondrá, en orden:

1. **Fase 0 — Estabilización:** resolver deriva documental, consolidar checkouts y obtener `OK`.
2. **Fase 1 — Mapa y glosario:** crear `docs/domain/CONTEXT_MAP.md` y `docs/domain/GLOSSARY.md`.
3. **Fase 2 — Gate de trabajo:** añadir el checklist DDD Lite a `specs/templates/WORK_ITEM.md`.
4. **Fase 3 — Cierre:** actualizar `00_INDEX.md`, `03_SDLC_FEATURE_LIFECYCLE.md` y `DECISIONS.md`, siempre con `OK`.

Hasta entonces, este documento es solo análisis y diseño.
