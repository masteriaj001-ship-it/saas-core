# Glosario — SaaS Core

> Fecha: 2026-11-25
> Regla: **documentar, no renombrar**. Los símbolos de código actuales se conservan.
> Cada término apunta a un modelo o enum que existe en el checkout. Si un documento contradice al código, gana el código; las contradicciones con decisiones del producto se reportan en [`INVENTORY.md`](INVENTORY.md#hallazgos).

## Términos canónicos

| Término canónico | Sinónimos prohibidos | Contexto | Símbolo verificado en código | Evidencia (ruta:línea) |
|---|---|---|---|---|
| `Tenant` | organization, company | Shared kernel | `App\Models\Tenant` | `app/Models/Tenant.php:20` |
| `User` | member, employee, staff | Shared kernel / Plataforma | `App\Models\User` (roles spatie: `owner`, `editor`, `admin`) | `app/Models/User.php:28`; roles en `app/Modules/Talleres/Observers/WorkOrderObserver.php:121` |
| `Contact` | client, supplier | Shared kernel | `App\Models\Contact` | `app/Models/Contact.php:14` |
| `Asset` | machinery; «vehicle» cuando se habla del auto del cliente | Talleres | `App\Modules\Talleres\Models\Asset` | `app/Modules/Talleres/Models/Asset.php:13`; tabla `assets` en `database/migrations/2026_05_25_031519_create_assets_table.php:14-19` |
| `ClientVehicle` | car, auto; «asset» cuando se habla del auto del cliente | Talleres | `App\Modules\Talleres\Models\ClientVehicle` | `app/Modules/Talleres/Models/ClientVehicle.php:16`; tabla `client_vehicles` en `database/migrations/2026_08_21_190001_create_client_vehicles_table.php:14-18` |
| `WorkOrder` | order, ticket | Talleres | `App\Modules\Talleres\Models\WorkOrder` | `app/Modules/Talleres/Models/WorkOrder.php:19` |
| `WorkOrderStatus` | state | Talleres | `App\Enums\WorkOrderStatusEnum` (19 casos) | `app/Enums/WorkOrderStatusEnum.php:10-30` |
| `Item` | spare_part, product | Inventario / core | `App\Models\Item` | `app/Models/Item.php:14` |
| `Warehouse` | store, depot | Inventario | `App\Modules\Inventario\Models\Warehouse` | `app/Modules/Inventario/Models/Warehouse.php:14` |
| `StockMovement` | inventory movement | Inventario | `App\Modules\Inventario\Models\StockMovement` | `app/Modules/Inventario/Models/StockMovement.php:14` |
| `Budget` | quote, estimate | Presupuestos | `App\Modules\Budget\Models\Budget` | `app/Modules/Budget/Models/Budget.php:17` |
| `BudgetStatus` | state | Presupuestos | `App\Enums\BudgetStatusEnum` (5 casos) | `app/Enums/BudgetStatusEnum.php:10-16` |
| `Invoice` | receipt, bill | Facturación | `App\Modules\Facturacion\Models\Invoice` | `app/Modules/Facturacion/Models/Invoice.php:20`; tabla `invoices` en `database/migrations/2026_06_07_000002_create_invoices_table.php:14` |
| `InvoiceStatus` | state | Facturación | `App\Enums\InvoiceStatusEnum` (5 casos) | `app/Enums/InvoiceStatusEnum.php:10-16` |
| `InvoiceDocumentType` | document type (genérico) | Facturación | `App\Enums\InvoiceDocumentTypeEnum` (`invoice`, `credit_note`, `pos`) | `app/Enums/InvoiceDocumentTypeEnum.php:9-13` |
| `PaymentMethod` | payment type | Facturación / Caja | `App\Enums\PaymentMethodEnum` (`cash`, `card`, `transfer`, `check`, `credit`) | `app/Enums/PaymentMethodEnum.php:10-16` |
| `Transaction` | — (no usar `invoice` ni `receipt` como sinónimos) | Ventas manuales (legacy) | `App\Models\Transaction` | `app/Models/Transaction.php:11`; tabla `transactions` en `database/migrations/2026_05_27_000001_create_transactions_table.php:14` |
| `CashShift` | shift, «caja» (Caja es el módulo) | Caja | `App\Modules\Caja\Models\CashShift` | `app/Modules/Caja/Models/CashShift.php:17`; tabla `cash_shifts` en `database/migrations/2026_08_22_153510_2026_08_23_190001_create_cash_shifts_table.php:14` |
| `CashMovement` | movement, transaction | Caja | `App\Modules\Caja\Models\CashMovement` | `app/Modules/Caja/Models/CashMovement.php:16` |
| `Subscription` | plan, membership | Plataforma | `App\Modules\Plataforma\Models\Subscription` | `app/Modules/Plataforma/Models/Subscription.php:13`; tabla `subscriptions` en `database/migrations/2026_08_25_000002_create_subscriptions_table.php:14` |
| `Plan` | subscription | Plataforma | `App\Modules\Plataforma\Models\Plan` | `app/Modules/Plataforma/Models/Plan.php:11` |
| `RLS` | row level security (como nombre de proceso) | Shared kernel | Políticas PostgreSQL en `database/migrations/` | Ej. `database/migrations/2026_06_07_000002_create_invoices_table.php:37-38` (`ENABLE` + `FORCE`) |

## Distinciones obligatorias

### `Transaction` ≠ `Invoice`

- `Transaction` es el asiento/venta manual legacy: tabla `transactions`, `invoice_number` es un `string(50)` (`database/migrations/2026_05_27_000001_create_transactions_table.php:19`), no una FK. Se crea desde la UI manual vía `TransactionService::createWithItems()` (`app/Services/Transactions/TransactionService.php:155`).
- `Invoice` es el documento fiscal: tabla `invoices`, con `work_order_id`, `contact_id` y `credit_account_id` (`database/migrations/2026_06_07_000002_create_invoices_table.php:16-18`; `database/migrations/2026_08_28_000003_add_credit_account_id_to_invoices.php:14`). Se crea desde una OT (`GenerateInvoiceFromWorkOrderAction.php:25`) o desde POS (`InvoiceCreationService.php:68`).
- **No hay FK entre `transactions` e `invoices`** y no se crean mutuamente. La única unión lógica conocida es el `UNION ALL` de `TransactionsFeedService` (`app/Modules/Facturacion/Services/TransactionsFeedService.php:56`), archivo local de POS-001 sin commitear.
- Por eso `invoices` y `receipts` **no** son sinónimos de `Transaction`.

### `Asset` ≠ `ClientVehicle`

- `Asset` es un activo interno de Talleres (`app/Modules/Talleres/Models/Asset.php:13`; tabla `assets` con `name`, `code`, `asset_type` en `database/migrations/2026_05_25_031519_create_assets_table.php:14-19`).
- `ClientVehicle` es el vehículo de un contacto (`app/Modules/Talleres/Models/ClientVehicle.php:16`; `plate`, `owner_contact_id` en `database/migrations/2026_08_21_190001_create_client_vehicles_table.php:14-18`). Las columnas de vehículo se retiraron de `assets` (`database/migrations/2026_08_21_190005_drop_vehicle_columns_from_assets.php:23`).
- La regla «vehicles, machinery → Asset» de `AGENTS.md:439` y `docs/00_INDEX.md:32` está desactualizada respecto al código. **No se cambia la regla en esta rama**; se reporta como H-03.

### `Member` no existe

- No hay `app/Models/Member.php`, ni tabla `members`, ni clase `Member` en `app/` (búsqueda sin resultados).
- Los roles se gestionan con spatie/laravel-permission sobre `App\Models\User` (`app/Models/User.php:28`; uso de `User::role([...])` en `app/Modules/Talleres/Observers/WorkOrderObserver.php:121`).
- La regla «employees, staff → Member» de `AGENTS.md:443` y `docs/00_INDEX.md:36` no tiene símbolo en el código. **No se crea `Member`**; se reporta como H-02.

## Correcciones aplicadas respecto al glosario anterior

| Corrección | Antes | Ahora | Motivo |
|---|---|---|---|
| Namespace de `Transaction` | `App\Modules\Facturacion\Models\Transaction` | `App\Models\Transaction` | La clase de módulo no existe; la real está en `app/Models/Transaction.php:11`. |
| Sinónimos de `Transaction` | «invoices, receipts» | `—` y nota de distinción | `Invoice` es otra entidad; no hay FK ni sinonimia. |
| Símbolo de `Item` | `App\Modules\Inventario\Models\Item` | `App\Models\Item` | La clase de módulo no existe; la real está en `app/Models/Item.php:14`. |
| `Member` | `App\Models\Member` | Retirado; `User` + roles | No existe modelo ni tabla `Member`. |
| `Asset` | «vehicles, machinery» | `Asset` (activo interno) + `ClientVehicle` (vehículo) | El código separó el vehículo del activo. |
| `RLS` | «políticas PostgreSQL» | Políticas + migraciones con `ENABLE`/`FORCE` | Se puede verificar en `database/migrations/`. |

## Shared kernel

La descripción operativa de RLS y del tenant está en [`docs/01_MULTI_TENANT_FLOW.md`](../01_MULTI_TENANT_FLOW.md); este glosario solo fija el término `RLS` y prohíbe usarlo como nombre de proceso. La regla de doble capa (RLS + `BelongsToTenant`) está en `AGENTS.md:445-447`.

## Glosario metodológico

| Término | Significado | No confundir con |
|---|---|---|
| ODD | *Organic Driven Development*: enrutador proporcional de trabajo (DEC-0002). | DDD |
| DDD Lite | Arquitectura de dominio por módulos (`ARCHITECTURE_MANIFEST.md` R-01, `:10`). | ODD, CQRS, Event Sourcing |
| `OK` | Autorización para el plan general y para crear/editar documentación (`AGENTS.md:513-518`). | `APROBADO` |
| `APROBADO` | Token literal para migraciones y ejecución de esquema (`AGENTS.md:434-435,464-465`). | `OK`, `dale`, `procede` |
