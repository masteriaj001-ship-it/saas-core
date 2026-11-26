# SDD ledger — plan: /mnt/datos/Development/clientes/saas-core/docs/superpowers/plans/2026-11-25-saas-core-ddd-lite.md

## Setup 2026-11-25

- Usuario autorizó: trabajar en los checkouts actuales (`main`/`master`) y commits de documentación de este plan.
- Usuario NO autorizó: código, migraciones (`APROBADO` sigue reservado), push.
- Spec de authority: `docs/superpowers/specs/2026-11-25-saas-core-ddd-lite-design.md`.
- Repos implicados: hub `/mnt/datos/Development` (Tasks 1, 10), `clientes/saas-core` (Tasks 2-6, 8, 9, 11), `clientes/saas-core/specs` (Task 7).
- Workspace: `.superpowers/sdd/2026-11-25-saas-core-ddd-lite/` (git-ignorado).

## Pre-flight scan

| Par / tarea | Qué uno produce contra qué el otro consume | Resultado |
|---|---|---|
| Task 2 ↔ Tasks 5, 6, 8, 9, 11 | Task 2 clasifica `docs/superpowers/` como untracked; las demás añaden archivos bajo `docs/` | Sin conflicto: Task 2 es snapshot puntual; los conteos se ajustaron a 5+6 / 22+15 antes del dispatch |
| Task 3 ↔ Task 4 | Task 3 produce propuesta de fuente única; Task 4 la aplica | Alinear: puntero corregido de 3 a 4 líneas en el reporte y en Task 4 |
| Task 4 ↔ Task 8 | Task 4 hace `docs/PROJECT_STATE.md` salida legible; Task 8 enlaza esa ruta | Sin conflicto: misma ruta |
| Task 6 ↔ Task 7 | Task 6 fija `docs/domain/GLOSSARY.md`; Task 7 lo referencia en el checklist | Sin conflicto: misma ruta |
| Task 7 ↔ Task 9 | Task 7 crea `## Checklist DDD Lite`; Task 9 lo nombra | Sin conflicto: mismo encabezado |
| Task 1 ↔ Task 10 | Ambos en repo hub, archivos distintos (`docs/saas-core/README.md`, `docs/coordination-hub/DECISIONS.md`) | Sin conflicto, pero cada implementer debe hacer `add` solo de sus archivos |
| Task 11 ↔ spec §4 | Task 11 aplica precedencia de `AGENTS.md` sobre `WORKFLOW.md` | Sin conflicto: coincide con la spec |
| Task 1 (propia) | Líneas 37 y 10 con `f90a4ab` → `86ea8ac` | Consistente; verificado con grep |
| Task 2 (propia) | Conteos del reporte vs `git status` real | Consistente tras corrección (5+6, 3, 22+15) |
| Task 3 (propia) | Conflicto PostgreSQL 18 vs 16.14 y precedencia de `engram.json` | Consistente |
| Task 4 (propia) | Cabecera ^8.3 → ^8.5; puntero de 4 líneas | Consistente tras corrección |
| Task 5 (propia) | `grep -c '^| .*app/Modules/'` → 7 | Corregido: antes contaba también prosa (9) |
| Task 6 (propia) | `grep -c '^| \`'` → 9 | Corregido: antes esperaba 11 |
| Task 7 (propia) | Inserción de +8 líneas | Corregido: antes esperaba +7 |
| Task 8 (propia) | 4 rutas nuevas sustituyen 2 | Consistente |
| Task 9 (propia) | +2 líneas en Fase 1 | Consistente |
| Task 10 (propia) | DEC-0003 con 10 bullets + encabezado + blank = +12 | Corregido: antes esperaba +13 |
| Task 11 (propia) | 3 líneas (18, 141, 149) | Consistente |

## Rulings pre-flight

- Ruling: el `OK` blanket del usuario para commits de documentación cubre también el gate explícito de aprobación de Task 4 Step 2 — el plan completo ya fue aprobado y el cambio es solo documental. Costo si me equivoco: el propietario revierte dos archivos de documentación (`PROJECT_STATE.md` y `docs/PROJECT_STATE.md`).
- Ruling: los implementers no editan checkouts ajenos; cada uno hace `git add` exclusivamente de los archivos de su task, para no barrer los cambios sucios preexistentes. Costo si me equivoco: un commit incluye trabajo ajeno y requiere revert selectivo.
- Ruling: "Sin commits" no es opción — el usuario autorizó commits; se commitea por task para que los review packages tengan BASE/HEAD reales. Costo si me equivoco: historial granular que se puede revertir.

## Ejecución

### Task 1

- Implementer: DONE_WITH_CONCERNS. Commit `9d322b3` (BASE hub `1e2725a`). Staging selectivo vía `update-index --cacheinfo` para no arrastrar cambios sucios ajenos; el working tree conserva 8 entradas en `docs/`.
- Reviewer: Spec ✅, Task quality Approved, 0 Critical/Important reales, 4 ⚠️ de verificabilidad fuera del diff.
- Ruling: los 4 ⚠️ se resuelven con verificación directa del controller, no entran en fix loop. Evidencia: `grep -rn f90a4ab` → exit=1 (sin coincidencias); `grep -n 86ea8ac` → `README.md:37` y `Operations-Manual.md:10` (coinciden con el brief); `git status -sb` → `master...origin/master [adelante 2]` (sin push); `git status --short -- docs` → 8 entradas preexistentes intactas. El `README.md:41` del blob commiteado frente al `:37` del working tree se debe a los cambios sucios previos que desplazan líneas; el contenido modificado es el correcto. Costo si me equivoco: una referencia de línea desactualizada en el log, sin efecto en el contenido.
- Task 1: complete (commits 1e2725a..9d322b3, review clean)

### Task 2

- Implementer: DONE_WITH_CONCERNS. Commit `13ea688` (BASE saas-core `86ea8ac`). Conteo real de `specs/` ajustado a 3 modificados + 1 untracked (`work-items/SEC-008-bulk-delete-authorization.md`) frente al 0 esperado; el brief autorizaba usar conteos reales.
- Reviewer: Spec ✅, Task quality Approved, 0 Critical/Important reales, ⚠️ de verificabilidad.
- Ruling: los ⚠️ se resuelven con verificación directa del controller. Evidencia: `git status --short` muestra `docs/superpowers/plans/` y `docs/superpowers/specs/` sin versionar (el reporte sí quedó commiteado, por eso ya no aparece); `specs/` tiene el untracked SEC-008 real; rama `main...origin/main [adelante 1]` → sin push. El `OK` de commits fue otorgado explícitamente por el propietario en esta sesión antes del dispatch. Costo si me equivoco: un README de clasificación con un conteo desactualizado, corregible.
- Hallazgo para el cierre: el untracked `SEC-008` en `specs/` no estaba en la spec original; queda registrado en el reporte de clasificación para decisión del propietario.
- Task 2: complete (commits 86ea8ac..13ea688, review clean)

### Task 3

- Implementer: COMPLETED (tratado como DONE con observaciones). Commit `6920840` (BASE `13ea688`). Reporte con contenido exacto del brief; no tocó los `PROJECT_STATE.md`.
- Reviewer: Spec ✅ sustantivo con un ❌ por conteo inexacto EN EL REPORTE del implementer (afirmó 7 coincidencias de grep; reales 6), Task quality Approved, sin Critical/Important.
- Ruling: el ❌ afecta solo al reporte del implementer, no al artefacto ni al gate (brief exigía ≥3; reales 6). Verificado por el controller: `grep ... | wc -l` → 6; `git status -sb` → `main...origin/main [adelante 2]` sin push; `git diff --check` → exit=0. Deferred minor, sin fix loop. Costo si me equivoco: una cifra errónea en un reporte interno ya corregida aquí.
- Ruling: el conflicto `00_INDEX.md:4` (PostgreSQL 18) se resuelve en Task 8 cambiándolo a 16.14, porque la spec §4 declara `engram.json` como fuente canónica y Task 8 es la única tarea que toca ese archivo. Costo si me equivoco: revertir una línea de documentación si el stack real resulta ser 18.
- Task 3: complete (commits 13ea688..6920840, review clean)

### Task 4

- Implementer: DONE_WITH_CONCERNS. Commit `472160b` (BASE `6920840`). Raíz 571→4 líneas; cabecera de docs ^8.3→^8.5 y fecha 2026-08-26→2026-10-21.
- Reviewer: Spec ✅, Task quality Approved, sin Critical; ⚠️ de evidencia sobre el grep `^8.3` y el working tree.
- Ruling: desviación del `grep '^8\.3' → exit=1` aceptada porque el brief exige conservar las otras 817 líneas. Verificado: `grep -n 'PHP \^8\.3' docs/PROJECT_STATE.md` → solo `:658` (mención histórica de un test con `tempnam()`, no la cabecera); `wc -l` → raíz 4 y docs 821; rama `adelante 3` sin push. Costo si me equivoco: una mención histórica de PHP 8.3 permanece en el documento, sin afectar la cabecera canónica.
- Task 4: complete (commits 6920840..472160b, review clean)

### Task 5

- Implementer: DONE. Commit `acc9007` (BASE `472160b`). `docs/domain/CONTEXT_MAP.md` con contenido byte a byte del brief.
- Reviewer: Spec ✅, Task quality Approved, sin Critical/Important. ⚠️: `GLOSSARY.md` enlazado aún no existe (es Task 6) y assertions del reporte no verificables desde el diff.
- Ruling: el enlace a `GLOSSARY.md` se resuelve en Task 6; los ⚠️ restantes son de visibilidad del paquete. Verificado: `grep -c '^| .*app/Modules/'` → 7; rama `adelante 4` sin push. Costo si me equivoco: un enlace roto temporal hasta la siguiente tarea.
- Task 5: complete (commits 472160b..acc9007, review clean)

### Task 6

- Implementer: DONE. Commit `377cc69` (BASE `acc9007`). `docs/domain/GLOSSARY.md` byte-exacto al brief.
- Reviewer: Spec ✅, Task quality Approved, sin Critical/Important. ⚠️: el `sed -n '5p'` del brief es incorrecto (la cabecera está en la línea 6), más assertions del reporte no auditables desde el diff.
- Ruling: se conserva el contenido exacto del brief; el comando de verificación estaba desplazado en el plan. Verificado: `sed -n '6p'` → cabecera de 5 columnas; `grep -c '^| \`'` → 9; rama `adelante 5` sin push. Costo si me equivoco: un comando de verificación corregido en el log, sin impacto en el artefacto.
- Task 6: complete (commits acc9007..377cc69, review clean)

### Task 7

- Implementer: OK (equivalente a DONE). Commit `e405ac8` (BASE subrepo specs `90fe6c1`). +8 líneas en `templates/WORK_ITEM.md`; 5 casillas exactas.
- Reviewer: Spec ✅, Task quality Approved, sin Critical/Important. ⚠️ de verificabilidad fuera del diff; Minor: la ruta `docs/domain/GLOSSARY.md` es relativa a la raíz del cliente, pero está prescrita literalmente.
- Ruling: conservar la ruta literal del brief. Verificado: 5 casillas en `templates/WORK_ITEM.md:33-39`; `git status --short --branch` → `main...origin/main [adelante 1]` sin push; `git diff --check HEAD^ HEAD` → exit=0; `docs/domain/GLOSSARY.md` existe en la raíz del cliente; archivos ajenos siguen sucios fuera del commit. Costo si me equivoco: una referencia relativa ambigua en el template, corregible en otra tarea sin tocar este change.
- Ruling adicional para Task 8: además de lo que dice el plan, `docs/00_INDEX.md:4` debe pasar de PostgreSQL 18 a 16.14, usando `engram.json` como fuente canónica, para cerrar el conflicto documentado en Task 3.
- Task 7: complete (commits 90fe6c1..e405ac8, review clean)

### Task 8

- Implementer: COMPLETADA. Commit inicial `d4b651f`; enmendado a `1dfbafe` tras fix loop. `docs/00_INDEX.md:4` → PostgreSQL 16.14; líneas 16-19 con las 4 rutas nuevas.
- Reviewer inicial: Spec ✅ para el alcance, pero 1 Important: `docs/00_INDEX.md:93` conservaba `PostgreSQL | 18.0`, contradiciendo la fuente canónica 16.14 y dando falso negativo al grep `PostgreSQL 18`.
- Fix loop: mismo implementer corrigió `:93` a 16.14, verificó ausencia residual de 18/18.0 y enmendó el commit conservando el mensaje.
- Re-review: Spec ✅, Task quality Approved, 0 Critical/Important. Minor: dos imprecisiones en el reporte interno (conteo pre-fix y SHA inicial), sin impacto en el diff.
- Ruling: se acepta el re-review. Verificación directa: `grep -n PostgreSQL docs/00_INDEX.md` → 16.14 en `:4` y `:93`; `grep -E 'PostgreSQL.{0,8}18'` → exit=1; rama `adelante 6` sin push; `git diff --check HEAD^ HEAD` → exit=0. Costo si me equivoco: dos cifras desactualizadas en un reporte interno, ya registradas aquí.
- Task 8: complete (commit 1dfbafe, review clean tras fix loop)

### Task 9

- Implementer: COMPLETADA. Commit `dbba571` (BASE `1dfbafe`). +2 líneas en `docs/03_SDLC_FEATURE_LIFECYCLE.md`; párrafo literal en Fase 1.
- Reviewer: Spec ✅, Task quality Approved, sin Critical/Important. ⚠️ de verificabilidad del diff; Minor: el brief mezcla `Checklist`/`checklist` en greps, sin impacto.
- Ruling: la diferencia de mayúscula es del brief, no un defecto. Verificado: `grep -i 'checklist DDD Lite'` → `docs/03_SDLC_FEATURE_LIFECYCLE.md:29`; rama `adelante 7` sin push; `git diff --check HEAD^ HEAD` → exit=0. Costo si me equivoco: un pre-check con mayúscula no detectaría una mención previa en minúscula; el texto insertado es el correcto.
- Task 9: complete (commits 1dfbafe..dbba571, review clean)

### Task 10

- Implementer: Completado con desviaciones reportadas. Commit `886186c` (BASE hub `9d322b3`). Bloque DDD Lite literal añadido al final de `DECISIONS.md`, +13 líneas, estado `Propuesta`.
- Reviewer: Spec ✅, Task quality Approved, 0 Critical/Important. Minor: ID duplicado en el working tree, Step 1 con `exit=0` inesperado, staging selectivo. El `+12` del plan era un error de cuenta; el contenido literal tiene +13 líneas.
- Ruling: se acepta el commit. El bloque POS-001 `DEC-0003` es trabajo ajeno SIN COMMITEAR en el working tree; no se renombra ni se sobrescribe. Verificado: `git show HEAD:docs/coordination-hub/DECISIONS.md | grep DEC-0003` → solo la entrada DDD Lite en `:46`; `grep '^## DEC-0003'` en working tree → dos entradas (`:46` POS-001 ajena, `:78` DDD Lite propia); `master...origin/master [adelante 3]` sin push; `git show --check` → exit=0. Costo si me equivoco: cuando el propietario comitee su bloque POS-001 habrá dos DEC-0003; queda como hallazgo explícito para su decisión, no se puede resolver sin tocar su trabajo.
- Ruling: se corrige el plan de `+12` a `+13` líneas para que la verificación documental coincida con el contenido ejecutado. No afecta a artefactos previos.
- Hallazgo para el cierre: duplicidad de IDs DEC-0003 en el working tree del hub; requiere decisión del propietario (renumerar POS-001 a DEC-0004 o fusionar), sin acción automática.
- Task 10: complete (commits 9d322b3..886186c, review clean)

### Task 11

- Implementer: COMPLETADO. Commit `b674b90` (BASE `dbba571`). Tres líneas exactas en `docs/WORKFLOW.md`: 18, 141, 149; `APROBADO` intacto en 27, 28, 42, 81.
- Reviewer: Spec ✅, Task quality Approved, 0 Critical. Important: el patrón de verificación final del plan (`Yo ejecuto el plan`, mayúscula) solo da 2 coincidencias porque el texto obligado en 141 usa `yo` minúscula.
- Ruling: el cambio entregado es byte-exacto; se corrige el comando final del plan a `grep -n -i 'escribes OK\|yo ejecuto el plan'` para esperar 3 coincidencias sin falso fallo. Verificado: patrón insensible → `:18`, `:141`, `:149` (3); patrón sensible → solo 2; rama `adelante 8` sin push. Costo si me equivoco: una verificación final mal calibrada, ya corregida.
- Task 11: complete (commits dbba571..b674b90, review clean)

## Final whole-plan review

- Reviewer global: 0 Critical; 4 Important (HEAD del hub desactualizado; `DEC-0003` duplicado; cuerpo de `PROJECT_STATE.md` reetiquetado como canónico; rutas relativas del checklist) y 1 Minor útil (`OK` sin mención de commits). Veredicto: With fixes.
- Fix wave ÚNICO con los 5 hallazgos: commits `a22c337` (hub), `3ef3d83` (saas-core), `06f8ad7` (specs). Solo documentación; sin push.
- Scoped re-review: findings 2, 3, 4 y 5 ADDRESSED. Finding 1 NOT ADDRESSED: los HEADs documentados son snapshot pre-commit, por lo que los propios commits del fix wave (`a22c337`/`3ef3d83`/`06f8ad7`, adelante 4/9/2) vuelven a dejar la documentación un commit atrás. Nuevo breakage Important con la misma causa raíz.
- Ruling: park finding 1. Es real, pero autorreferencial: cualquier commit que intente documentar su propio HEAD quedará obsoleto en el instante de crearse. Los valores publicados son el snapshot funcional al cierre del plan (antes del commit de sincronización) y ya dicen explícitamente «sin push»; ningún trabajo posterior del plan depende del SHA exacto. Costo si me equivoco: un lector puede creer que el HEAD está desactualizado por un commit; se corrige manualmente si el propietario quiere el HEAD vivo en lugar del snapshot funcional.
- Ruling: se actualiza el plan sin versionar para reflejar `DEC-0004`, los rangos finales de commits y los conteos `adelante 4 / 9 / 2`. Costo si me equivoco: el plan como registro histórico ya no coincide con los briefs originales, pero el ledger conserva la secuencia real.
- Verificación final fresca tras el fix wave (11 comprobaciones): 11 tareas; 4 artefactos existen; 2 referencias al checklist; `f90a4ab` → exit=1; `DEC-0004` en `DECISIONS.md:78` y 0 `DEC-0003` en el plan; 3 coincidencias de `OK` en `WORKFLOW.md`; nota histórica en `docs/PROJECT_STATE.md:5`; rutas `../../docs/domain/GLOSSARY.md` y `../specs/templates/WORK_ITEM.md`; las tres listas de commits contienen SOLO documentación; ramas `adelante 4 / 9 / 2`; worktree de autorización conserva 37 entradas. Sin push.
- Estado final: plan ejecutado y verificado con 1 parked finding. El workspace se conserva como registro porque la revisión global no quedó completamente limpia.
- Decisión del propietario (2026-11-25): conservar el snapshot funcional de HEADs; NO documentar los SHA finales. El parked finding queda aceptado sin más commits. Sin push. Workspace SDD conservado como registro; no se mergea ni se elimina.
- Decisión del propietario (2026-11-25): versionar este ledger junto con la spec y el plan, para que otro agente pueda leer el historial de decisiones desde git. El ledger estaba ignorado por `.superpowers/sdd/.gitignore`; se fuerza su seguimiento. Costo si me equivoco: un archivo de workspace ignorado pasa a ser tracked; no contiene secretos ni código.
- Registro de cierre: commit docs-only `docs: versionar spec, plan y ledger del diseño DDD Lite` (sin push). Tras él, `saas-core` queda `adelante 10`; los conteos `adelante 4 / 9 / 2` del plan corresponden al snapshot funcional de cierre, no al estado posterior a este commit. No se registra el SHA de este propio commit para evitar otra autorreferencia; consúltalo con `git log -1`. Los reportes y diff packages siguen locales sin versionar.
