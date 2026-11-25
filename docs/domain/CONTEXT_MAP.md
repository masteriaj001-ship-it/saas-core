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
