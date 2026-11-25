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
| `OK` | Autorización para el plan general, crear/editar documentación y commits de documentación (`AGENTS.md:513`). | `APROBADO` |
| `APROBADO` | Token literal para migraciones y ejecución de esquema (`AGENTS.md:434-435`). | `OK`, `dale`, `procede` |
