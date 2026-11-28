# Mapa de contextos — SaaS Core

> Fecha: 2026-11-25
> Estado: **dirección objetivo** de dependencias, derivada del código real y de R-01 (`ARCHITECTURE_MANIFEST.md:10`).
> Este mapa no describe el estado actual de los imports. Las violaciones observadas se registran **solo** en [`INVENTORY.md`](INVENTORY.md#deuda-arquitectónica), deuda **D1-D6**.
> No autoriza cambios de código ni de esquema.

## Convención

`A → B` significa «A depende de B / A consume B». La flecha apunta al proveedor (upstream).

## Contextos y dirección objetivo

| Contexto | Módulo / símbolo | Dirección objetivo | Responsabilidad |
|---|---|---|---|
| Plataforma | `app/Modules/Plataforma` (`Tenant`, `Plan`, `Subscription`) | Es upstream; **no depende** de contextos de negocio. | Identidad, tenant, suscripciones, límites de plan y configuración transversal. |
| Presupuestos | `app/Modules/Budget` (`Budget`) | `Budget → Talleres` | Upstream de Talleres: un presupuesto aprobado se convierte en OT. |
| Talleres | `app/Modules/Talleres` (`WorkOrder`, `ClientVehicle`, `Asset`) | `Talleres → Inventario`; `Talleres → Plataforma` | Núcleo operativo: recepción, diagnóstico, cierre y entrega de OT. **No depende de Facturación.** |
| Inventario | `app/Modules/Inventario` (`Warehouse`, `StockMovement`) + `App\Models\Item` | Es proveedor; **no depende de Talleres**. | Ítems, almacenes y movimientos de stock. Expone un contrato de consumo de stock. |
| Facturación | `app/Modules/Facturacion` (`Invoice`, `InvoiceItem`, `InvoicePayment`) | `Facturacion → Talleres`; `Facturacion → Plataforma` | Documento fiscal: consume hechos de OT y emite `Invoice`; es consumido por Caja. |
| Caja | `app/Modules/Caja` (`CashShift`, `CashMovement`) | `Caja → Facturacion`; `Caja → Plataforma` | Turnos y movimientos de efectivo derivados de facturas/pagos. **No es dependencia de Facturación.** |
| Shared kernel | `app/Modules/Shared` + `App\Models\Tenant`, `App\Models\User`, RLS, `DomainException`, `app/Contracts` | Base compartida; **no depende** de contextos de negocio. | Piezas obligatorias para todos; no es un contexto de negocio. |

### Lectura de la cadena principal

```
Plataforma (upstream)
   ↑
Budget ──→ Talleres ──→ Inventario
              ↑
         Facturación ──→ Caja
```

- `Budget` produce `WorkOrder` (upstream de Talleres).
- `Facturación` consume `WorkOrder` y produce `Invoice`; `Caja` consume `Invoice`/`InvoicePayment`.
- `Talleres` consume stock de `Inventario`; `Inventario` no conoce `WorkOrder`.
- `Plataforma` provee identidad/tenant/suscripción a todos; no observa modelos de negocio.

## Fuera del mapa

- `Ventas`: aparece como módulo futuro en `ARCHITECTURE_MANIFEST.md:24`, pero **no existe** en `app/Modules/`. No modelar hasta que exista.
- `Inventario`: el manifiesto lo marca como futuro (`ARCHITECTURE_MANIFEST.md:25`), pero **existe** en `app/Modules/Inventario`. Gana el código: se incluye como contexto real.
- `docs/adr/009-module-architecture-vertical-slice.md`: decisión *Rejected*. No reabrir sin nueva ADR.

## Límites del mapa

- Este documento fija la **dirección deseada**. No es un diagrama del estado actual: las dependencias inversas y circulares están en [`INVENTORY.md`](INVENTORY.md#deuda-arquitectónica) como D1-D6.
- En particular, la violación **Inventario → Talleres** (y su retorno Talleres → Inventario) se documenta **únicamente** en la deuda **D1**; no se dibuja en este mapa.
- Cualquier cambio de límites requiere plan + `OK` y, si toca esquema, `APROBADO` literal (`AGENTS.md:434-435`).

## Lenguaje por contexto

Cada contexto usa los términos de [`GLOSSARY.md`](GLOSSARY.md). Distinciones que el mapa asume:

- `Transaction` (asiento/venta manual legacy, `App\Models\Transaction`) **no es** `Invoice` (documento fiscal, `App\Modules\Facturacion\Models\Invoice`). No hay FK entre ambos.
- `Asset` (activo interno) **no es** `ClientVehicle` (vehículo del contacto).
- `Member` no existe como modelo; los roles se gestionan sobre `App\Models\User`.
