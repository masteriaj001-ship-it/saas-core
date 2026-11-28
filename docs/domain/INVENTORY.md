# Inventario DDD Lite — verificación contra código

> Fecha: 2026-11-25
> Rama: `docs/ddd-lite-inventory-fix` (base `dee5146`, igual que `origin/main`)
> Alcance: solo documentación. No se modificó `app/`, `database/`, `tests/` ni `resources/`.
> Método: cada afirmación se contrastó contra el código del checkout. Si el documento contradice al código, gana el código. Las contradicciones con decisiones del producto se reportan como hallazgos, no se corrigen aquí.
> Convención: `ruta:línea`; `A → B` significa «A depende de B / A consume B».

---

## Resumen ejecutivo

1. `Transaction` e `Invoice` son entidades distintas, en tablas distintas, sin FK entre ellas. `Transaction` es el asiento/venta manual legacy (`app/Models/Transaction.php:11`); `Invoice` es el documento fiscal (`app/Modules/Facturacion/Models/Invoice.php:20`). La única unión lógica conocida es `TransactionsFeedService` (`UNION ALL`, archivo local de POS-001 sin commitear).
2. La invariante «factura emitida/pagada es inmutable» **NO está implementada** en la UI ni en el modelo ni en la base. Solo hay una validación parcial en la API (`UpdateInvoiceRequest:28`).
3. El stock se descuenta al pasar la OT a `Completed` (`WorkOrderObserver:94-105`), no al emitir la factura. `work_done` no descuenta stock; solo registra `actual_completed_at` (`WorkOrderObserver:42-44`). Esto discrepa de la decisión de producto reportada.
4. `CheckExpiredSubscriptions` existe y tiene tests, pero **no corre en Render**: el schedule está registrado (`PlataformaServiceProvider:38`) y no hay servicio cron/scheduler que ejecute `schedule:run` (`docs/features/fase3_prod_ops.md:33`).
5. El hook de `issued_timezone` está **commiteado y limpio** en `f56b1fe` (2026-11-22); no es un cambio pendiente de aprobación.
6. RLS: 39 migraciones contienen `ENABLE ROW LEVEL SECURITY` y 37 contienen además `FORCE` (conteo de archivos). Los dos archivos con `ENABLE` sin `FORCE` son `budgets` y `budget_items`. Además, **cinco tablas con `tenant_id` no tienen RLS en ninguna migración**: `cash_shifts`, `cash_movements`, `subscriptions`, `subscription_logs`, `impersonation_logs`. El rol de conexión por defecto es `DB_USERNAME`; la conexión `pgsql-rls` usa `app_user`. `.env.example` no documenta `DB_RLS_*`.
7. `WorkOrderObserver` envía un webhook a n8n en cada cambio de estado: payload plano, **sin firma/HMAC**, URL global por `TALLERES_WEBHOOK_URL`, **no configurable por tenant**.

---

# Paso 1 — Inventario verificado

## a) Entidades y relaciones

### `Transaction` — asiento/venta manual legacy

| Aspecto | Evidencia |
|---|---|
| Símbolo | `App\Models\Transaction` (`app/Models/Transaction.php:11`), extiende `TenantModel`. |
| Tabla | `transactions` (`database/migrations/2026_05_27_000001_create_transactions_table.php:14`). |
| FK propias | `tenant_id` (`:16`), `contact_id` (`:17`), `created_by` (`:29`). No tiene `invoice_id`. |
| Campos que confunden | `invoice_number` es un `string(50)` (`:19`), no una FK; `cufe` y `resolution_number` son columnas propias (`:20-21`). |
| Estado | `status` `string(20)` con default `draft` (`:22`); valores `draft`, `issued`, `cancelled` en el modelo (`app/Models/Transaction.php:46-58`). No usa enum. |
| Relaciones | `contact()` (`:31`), `items()` (`:36`), `createdBy()` (`:41`). |
| Reglas de estado | `canEdit()` solo en `draft` (`:61-64`), `canIssue()` solo en `draft` (`:66-69`), `canCancel()` solo en `issued` (`:71-74`). |
| Quién la crea | `CreateTransaction` (Filament) → `TransactionService::createWithItems()` (`app/Filament/Resources/TransactionResource/Pages/CreateTransaction.php:25`; `app/Services/Transactions/TransactionService.php:155`), que hace `Transaction::make()` y `save()` (`:158-161`). |

### `Invoice` — documento fiscal

| Aspecto | Evidencia |
|---|---|
| Símbolo | `App\Modules\Facturacion\Models\Invoice` (`app/Modules/Facturacion/Models/Invoice.php:20`), extiende `TenantModel`. |
| Tabla | `invoices` (`database/migrations/2026_06_07_000002_create_invoices_table.php:14`). |
| FK propias | `tenant_id` (`:16`), `work_order_id` nullable (`:17`), `contact_id` nullable (`:18`), `credit_account_id` nullable (`database/migrations/2026_08_28_000003_add_credit_account_id_to_invoices.php:14`). |
| Documento | `document_type` (`:19`), `document_number` (`:22`), `status` default `draft` (`:23`), `issued_at` (`:25`). |
| Relaciones | `workOrder()` (`app/Modules/Facturacion/Models/Invoice.php:82`), `contact()` (`:87`), `creditAccount()` (`:92`), `items()` (`:97`), `payments()` (`:102`). |
| Estado | Enum `App\Enums\InvoiceStatusEnum` con 5 casos (`:12-16`); `isIssued()` agrupa `issued`, `paid` y `confirmed` (`:18-21`). |
| Quién la crea (desde OT) | `GenerateInvoiceFromWorkOrderAction::execute(WorkOrder)` (`app/Modules/Facturacion/Actions/GenerateInvoiceFromWorkOrderAction.php:15`) → `Invoice::create([... 'work_order_id' => $workOrder->id, 'contact_id' => ..., 'status' => 'draft' ...])` (`:25-34`). |
| Quién la crea (POS) | `CompletePosSaleAction` llama a `InvoiceCreationService::create($tenant, InvoiceDocumentTypeEnum::Pos, $data)` (`app/Modules/Facturacion/Actions/CompletePosSaleAction.php:48`); el servicio crea la factura (`app/Modules/Facturacion/Services/InvoiceCreationService.php:22,68`). |

### Relación entre `Transaction` e `Invoice`

- **No hay FK entre `transactions` e `invoices`**: la migración de `transactions` no define `invoice_id` (`database/migrations/2026_05_27_000001_create_transactions_table.php:14-36`) y la de `invoices` no define `transaction_id` (`database/migrations/2026_06_07_000002_create_invoices_table.php:14-25`).
- **No hay relación Eloquent** entre ambos modelos: `Transaction` solo declara `contact`, `items` y `createdBy` (`app/Models/Transaction.php:31-43`); `Invoice` declara `workOrder`, `contact`, `creditAccount`, `items` y `payments` (`app/Modules/Facturacion/Models/Invoice.php:82-104`).
- **No se crean mutuamente**: `TransactionService` no menciona `Invoice` (solo su propio `invoice_number` en `app/Services/Transactions/TransactionService.php:44-46,55,160`); `GenerateInvoiceFromWorkOrderAction` e `InvoiceCreationService` no crean `Transaction`.
- La única unión lógica es de lectura: `TransactionsFeedService` combina `transactions` (`source = 'transaction'`, `:25`) con facturas POS (`source = 'pos_invoice'`, `:45`) mediante `unionAll` (`app/Modules/Facturacion/Services/TransactionsFeedService.php:56`). **Este archivo es trabajo local de POS-001, sin commitear en esta rama** (`git status`: `?? app/Modules/Facturacion/Services/TransactionsFeedService.php`); no forma parte del inventario versionado.

### Cadena de creación relevante

```
Budget aprobado
  └─ BudgetObserver:23-24 → BudgetConversionService::convert():20
       └─ WorkOrder::create():35-43

WorkOrder
  └─ GenerateInvoiceFromWorkOrderAction::execute():15
       └─ Invoice::create():25  (FK invoices.work_order_id)

Invoice
  ├─ InvoicePayment (InvoiceCreationService::registerPayment():95)
  └─ CashMovement (CashMovementService::recordSale():60; recordRefund():92)

Transaction (independiente)
  └─ TransactionService::createWithItems():155
```

## b) Estados y transiciones

| Entidad | Estados | Evidencia | Observación |
|---|---|---|---|
| `WorkOrder` | 19: `draft`, `received`, `diagnosing`, `quoted`, `waiting_approval`, `approved`, `rejected`, `waiting_parts`, `in_progress`, `paused`, `qc`, `work_done`, `evidence_pending`, `waiting_client`, `completed`, `no_pickup`, `breach`, `delivered`, `cancelled` | `app/Enums/WorkOrderStatusEnum.php:12-30` | Existe una máquina de estados **solo para el flujo de cierre**: `WorkOrderClosureService::CLOSURE_TRANSITIONS` (`app/Modules/Talleres/Services/WorkOrderClosureService.php:19-37`) y `transition()` valida (`:41-60`). |
| `WorkOrder` (UI) | Los 19 estados | `app/Filament/Resources/WorkOrderResource.php:261-265` | El `Select` de estado ofrece el enum completo sin pasar por `WorkOrderClosureService`; la UI puede saltarse las transiciones válidas. |
| `Invoice` | 5: `draft`, `issued`, `paid`, `confirmed`, `cancelled` | `app/Enums/InvoiceStatusEnum.php:12-16` | La UI solo ofrece 4 (`draft`, `issued`, `paid`, `cancelled`): `app/Filament/Resources/InvoiceResource.php:76-85`. `confirmed` no es seleccionable. |
| `Transaction` | 3: `draft`, `issued`, `cancelled` | `app/Models/Transaction.php:46-58` | Strings, sin enum; helpers `canEdit/canIssue/canCancel` (`:61-74`). |
| `Budget` | 5: `draft`, `sent`, `approved`, `rejected`, `expired` | `app/Enums/BudgetStatusEnum.php:12-16` | `approved` dispara conversión a OT (`app/Modules/Budget/Observers/BudgetObserver.php:23-24`). |
| `CashShift` | 2: `open`, `closed` | `database/migrations/2026_08_22_153510_2026_08_23_190001_create_cash_shifts_table.php:25`; `app/Modules/Caja/Models/CashShift.php:90-92` | Strings, sin enum. |

Efectos de transición ya implementados:

- `WorkOrder` a `InProgress` fija `actual_started_at`; a `WorkDone` fija `actual_completed_at` (`app/Modules/Talleres/Observers/WorkOrderObserver.php:38-44`). **`work_done` no descuenta stock.**
- `WorkOrder` a `Completed` descuenta stock (`app/Modules/Talleres/Observers/WorkOrderObserver.php:94-105`).
- `WorkOrderItem` guardado mientras la OT está en `waiting_approval` la pasa a `quoted` (`app/Modules/Talleres/Observers/WorkOrderItemObserver.php:12-25`).
- `Budget` a `approved` crea una `WorkOrder` (`app/Modules/Budget/Observers/BudgetObserver.php:23-24`).

## c) Eventos y efectos observables

No hay Event Sourcing ni eventos de dominio formales. Los efectos se ejecutan en observers y servicios síncronos.

| Disparador | Efecto | Evidencia | Test |
|---|---|---|---|
| `WorkOrder` creado o cambia `contact_id` | Rechaza contacto bloqueado | `app/Modules/Talleres/Observers/WorkOrderObserver.php:21-24,64-92` | `sin test` específico de contacto bloqueado |
| `WorkOrder` cambia de estado | Crea `WorkOrderActivity` de tipo `StatusChange` | `app/Modules/Talleres/Observers/WorkOrderObserver.php:46-56` | `sin test` específico de la actividad |
| `WorkOrder` cambia de estado | Envía webhook `status_changed` a n8n | `app/Modules/Talleres/Observers/WorkOrderObserver.php:58`; `app/Modules/Talleres/Services/WorkOrderWebhookService.php:12-32` | `sin test` |
| `WorkOrder` pasa a `approved`/`rejected` | Notifica a usuarios `owner`/`editor` | `app/Modules/Talleres/Observers/WorkOrderObserver.php:107-137` | `sin test` |
| `WorkOrder` pasa a `Completed` | Descuenta stock de ítems con `item_id` en el almacén default | `app/Modules/Talleres/Observers/WorkOrderObserver.php:94-105`; `app/Modules/Inventario/Services/StockConsumptionService.php:18-55` | `tests/Feature/Inventario/StockConsumptionOnCompleteTest.php:41` |
| `Invoice` creada/actualizada a emitida | Captura `issued_timezone` del tenant | `app/Modules/Facturacion/Observers/InvoiceObserver.php:20-31,64-73` | `tests/Feature/Facturacion/InvoiceTimezoneDisplayTest.php:63,72,127,142` |
| `Invoice` con pago `credit` pasa de `draft` a `issued`/`paid` | Carga en la cuenta de crédito | `app/Modules/Facturacion/Observers/InvoiceObserver.php:45-54` | `sin test` específico del observer (hay tests de crédito en `tests/Feature/Facturacion/CreditAccountTest.php`) |
| `Invoice` emitida/pagada pasa a `cancelled` | Reversa el cargo de crédito | `app/Modules/Facturacion/Observers/InvoiceObserver.php:56-61` | `sin test` específico del observer |
| `Budget` pasa a `approved` | Convierte a `WorkOrder` | `app/Modules/Budget/Observers/BudgetObserver.php:17-26` | `sin test` de doble conversión |
| Venta/cancelación de factura | Crea `CashMovement` `sale`/`refund` | `app/Modules/Caja/Services/CashMovementService.php:60-89,92-118` | `sin test` en este inventario (los tests de Caja cubren turnos) |
| Comando `inventory:check-low-stock` | Envía `LowStockNotification` | `app/Console/Commands/inventory/CheckLowStockCommand.php:84`; `app/Modules/Inventario/Services/LowStockAlertService.php:43` | `sin test` de schedule |
| Comando `facturacion:check-overdue-credits` | Envía `OverdueCreditNotification` | `app/Console/Commands/facturacion/CheckOverdueCreditsCommand.php:79` | `sin test` de schedule |

### Webhook a n8n (hallazgo nuevo)

- **Se dispara** en cada cambio de estado de una OT: `app(WorkOrderWebhookService::class)->dispatch($workOrder, 'status_changed')` (`app/Modules/Talleres/Observers/WorkOrderObserver.php:58`).
- **Payload** (`app/Modules/Talleres/Services/WorkOrderWebhookService.php:22-32`): `event`, `work_order_id`, `tenant_id`, `code`, `status`, `status_label`, `contact_id`, `client_vehicle_id`, `timestamp`.
- **No va firmado**: no hay HMAC, secreto compartido ni cabecera de firma; solo `Http::timeout($timeout)->post($url, [...])` (`:22`).
- **No es configurable por tenant**: la URL sale de `config('talleres.webhook_url')` (`:14`), que es `env('TALLERES_WEBHOOK_URL')` (`config/talleres.php:6`); el timeout también es global (`:7`). `.env.example:70-71` documenta ambas variables. El payload incluye `tenant_id`, pero el destino es único para todos los tenants.
- **Sin reintento ni cola**: la llamada es síncrona dentro del observer; no hay `try/catch` ni job (`app/Modules/Talleres/Services/WorkOrderWebhookService.php:12-32`). Una excepción de conexión puede propagarse y afectar la actualización de la OT.
- **Si la URL está vacía**, el servicio retorna sin enviar (`:16-18`).

## d) Dependencias entre módulos (estado actual)

`A → B` = A importa/usa B. Se listan solo imports directos entre módulos; los imports dentro del mismo módulo se omiten.

| Origen | Destino | Evidencia | ¿Alineado con la dirección objetivo? |
|---|---|---|---|
| Talleres | Plataforma | `app/Modules/Talleres/Actions/RegisterTenantAction.php:9-10` (`Plan`, `Subscription`) | Sí: Plataforma es upstream. |
| Talleres | Facturación | `app/Modules/Talleres/Models/WorkOrder.php:13` (`Invoice`); relación `invoices()` en `:181-183` | No: Facturación debería consumir Talleres, no al revés. Deuda D2. |
| Talleres | Inventario | `app/Modules/Talleres/Observers/WorkOrderObserver.php:10` (`StockConsumptionService`) | Sí en la dirección objetivo (Talleres → Inventario), pero hoy es circular. Deuda D1. |
| Facturación | Talleres | `app/Modules/Facturacion/Models/Invoice.php:13`; `app/Modules/Facturacion/Models/InvoiceItem.php:9`; `app/Modules/Facturacion/Actions/GenerateInvoiceFromWorkOrderAction.php:10` | Sí: Facturación consume hechos de Talleres. |
| Inventario | Talleres | `app/Modules/Inventario/Services/StockConsumptionService.php:8-9` (`WorkOrder`, `WorkOrderItem`) | No: viola la dirección objetivo. Deuda D1. |
| Caja | Facturación | `app/Modules/Caja/Models/CashMovement.php:10`; `app/Modules/Caja/Services/CashMovementService.php:11-12` | Sí: Caja consume facturas/pagos. |
| Facturación | Caja | `app/Modules/Facturacion/Actions/CompletePosSaleAction.php:10` (`CashMovementService`) | No: dirección inversa. Deuda D3. |
| Budget | Talleres | `app/Modules/Budget/Models/Budget.php:11`; `app/Modules/Budget/Services/BudgetConversionService.php:9-11` | Sí: Budget es upstream y produce OT. |
| Shared | Facturación | `app/Modules/Shared/Services/Print/EscPosService.php:7`; `app/Modules/Shared/Services/Print/TicketRenderer.php:7` | No: el shared kernel no debería depender de un contexto de negocio. Deuda D4. |
| Plataforma | Talleres | `app/Modules/Plataforma/Providers/PlataformaServiceProvider.php:16,35` (observa `WorkOrder` para límites) | No: Plataforma debería ser upstream sin observar el vertical. Deuda D5. |
| Core `App\Models\Item` | Inventario | `app/Models/Item.php:6-7` (`StockMovement`, `Warehouse`) | No: el modelo core depende del módulo. Deuda D6. |

## e) Invariantes de negocio (resumen)

El catálogo detallado está en el **Paso 2**. Las invariantes clave son:

1. Un solo turno de caja abierto por tenant.
2. Un turno cerrado no se reabre.
3. Placa única por tenant (índice parcial en DB).
4. Una suscripción por tenant (unique en DB).
5. El stock se descuenta al completar la OT (comportamiento actual, discrepante con producto).
6. La factura emitida/pagada es inmutable (**NO implementada**).
7. La suscripción vencida baja a `free` (implementada, pero no se ejecuta en Render).
8. La aprobación de un presupuesto crea una OT (sin guard de idempotencia).

---

# Paso 2 — Catálogo de eventos e invariantes

## 2.1 Catálogo de invariantes

| ID | Invariante | Dónde se aplica | Test | Estado |
|---|---|---|---|---|
| INV-CAJA-01 | Solo puede existir un turno `open` por tenant. | `CashShift::canOpen()` (`app/Modules/Caja/Models/CashShift.php:159-162`); `openShift()` lanza `TurnoCerradoException` (`:164-169`); `CashMovementService::openShift()` delega (`app/Modules/Caja/Services/CashMovementService.php:122-127`). | `tests/Feature/Caja/CashShiftTest.php:41` (`test_no_puede_abrir_dos_turnos_simultaneos`) | Implementada en aplicación. **No hay índice único parcial en DB** (`database/migrations/2026_08_22_153510_2026_08_23_190001_create_cash_shifts_table.php:14-31`), por lo que hay carrera posible entre aperturas concurrentes. |
| INV-CAJA-02 | Un turno cerrado no se reabre. | `CashShift::reopen()` siempre lanza `TurnoCerradoException` (`app/Modules/Caja/Models/CashShift.php:180-185`); `close()` solo opera si está `open` (`:138-156`). | `tests/Feature/Caja/CashShiftTest.php:49` (`test_turno_cerrado_no_puede_reabrirse`) | Implementada. |
| INV-TALLERES-01 | La placa de un `ClientVehicle` es única por tenant (parcial, solo no nulos y no borrados). | Índice `idx_cv_tenant_plate` (`database/migrations/2026_08_21_190001_create_client_vehicles_table.php:39`). | `tests/Feature/Talleres/AssetTallerTest.php:54` (duplicado mismo tenant) y `:78` (misma placa en otro tenant permitida) | Implementada en DB. |
| INV-PLATAFORMA-01 | Una suscripción por tenant. | `unique('tenant_id')` (`database/migrations/2026_08_25_000002_create_subscriptions_table.php:28`). | `sin test` específico de unicidad; `tests/Feature/SuperAdmin/SubscriptionTest.php:27-88` cubre plan free, logs, expiración y suspensión, no el duplicado. | Implementada en DB. `Subscription` **no usa `BelongsToTenant`** (`app/Modules/Plataforma/Models/Subscription.php:13-15`): la segunda capa de aislamiento no está en el modelo. |
| INV-INVENTARIO-01 | El stock se descuenta cuando la OT pasa a `Completed`. | `WorkOrderObserver::consumeStockOnCompletion()` (`app/Modules/Talleres/Observers/WorkOrderObserver.php:94-105`); `StockConsumptionService::consumeForWorkOrder()` (`app/Modules/Inventario/Services/StockConsumptionService.php:18-55`); `StockMovementService::registerExit()` (`app/Modules/Inventario/Services/StockMovementService.php:45`). | `tests/Feature/Inventario/StockConsumptionOnCompleteTest.php:41` (50 → 47, `:63`); negativo en `:83`; sin ítems en `:113` | Implementada, pero **discrepa de la decisión de producto** (ver 2.2). |
| INV-FACTURACION-01 | Una factura emitida/pagada es inmutable. | `InvoicePolicy::update()` solo exige `edit_invoices` (`app/Policies/InvoicePolicy.php:27-30`); `delete()` solo exige `delete_invoices` (`:32-35`). La UI muestra `EditAction`/`DeleteAction` (`app/Filament/Resources/InvoiceResource.php:253-254`) y `DeleteAction` en la página de edición (`app/Filament/Resources/InvoiceResource/Pages/EditInvoice.php:24`). El `Select` de estado es editable (`app/Filament/Resources/InvoiceResource.php:76-85`). No hay guard en el modelo (`grep` de `boot/updating/saving` en `app/Modules/Facturacion/Models/Invoice.php` sin resultados) ni trigger en migraciones (`grep -i invoice` de `TRIGGER/CREATE FUNCTION` sin resultados). | `sin test` (búsqueda `grep -rln "inmutab\\|immutab" tests/` sin resultados) | **NO implementada.** Solo hay validación parcial en la API: `UpdateInvoiceRequest:28` exige `draft` y `CancelInvoiceRequest:23` exige `issued`. El worktree `fix/invoice-authorization-immutability` no la implementa: su diff de `InvoicePolicy` solo añade `deleteAny()`. |
| INV-PLATAFORMA-02 | Una suscripción vencida baja al plan `free` y registra `SubscriptionLog`. | `CheckExpiredSubscriptions` (`app/Modules/Plataforma/Console/Commands/CheckExpiredSubscriptions.php:16,20,30-32,44-56`). | `tests/Feature/CheckExpiredSubscriptionsTest.php:25,47,69,88,103` | Implementada y con test, pero **no se ejecuta en Render**: `Schedule::command('subscriptions:check-expired')->hourly()` (`app/Modules/Plataforma/Providers/PlataformaServiceProvider.php:38`) no tiene quien ejecute `schedule:run` (`docs/features/fase3_prod_ops.md:33`; `docs/features/ops_phase_a/FEATURE_SPEC.md:11`). `docker/entrypoint.sh:23` soporta modo one-shot, pero no hay servicio cron creado. |
| INV-BUDGET-01 | Un presupuesto aprobado se convierte en una OT. | `BudgetObserver::updated()` (`app/Modules/Budget/Observers/BudgetObserver.php:17-26`); `BudgetConversionService::convert()` (`app/Modules/Budget/Services/BudgetConversionService.php:20,35-43`); guarda `converted_to_work_order_id` (`:56-59`). | `sin test` de doble conversión (aprobar → desaprobar → aprobar). | Implementada sin guard de idempotencia. |

### Corrección R-01 vs R-02 en Caja

`features/caja-turnos/FEATURE_SPEC.md:94` atribuye a «R-02 compliance» el `$guarded` con `tenant_id`. Eso es incorrecto: **R-02 es Single Responsibility** (`ARCHITECTURE_MANIFEST.md:33`), no aislamiento multi-tenant. **R-01 es Arquitectura por Dominios** (`ARCHITECTURE_MANIFEST.md:10`), tampoco es la invariante del turno. La regla aplicable al `$guarded`/`tenant_id` es **REGLA ABSOLUTA #2 — Tenant Isolation** (`AGENTS.md:445-447`). La invariante de Caja es de negocio y se documenta como `INV-CAJA-01/02`, sin asociarla a R-01 ni R-02.

## 2.2 Stock: comportamiento actual vs decisión de producto

**Comportamiento actual, con evidencia:**

1. El disparador es `WorkOrderStatusEnum::Completed`, no `work_done`: `WorkOrderObserver::consumeStockOnCompletion()` retorna si el estado no es `Completed` (`app/Modules/Talleres/Observers/WorkOrderObserver.php:94-97`). `work_done` solo fija `actual_completed_at` (`:42-44`).
2. Solo consume ítems de OT con `item_id` y cantidad > 0, en el almacén `is_default` del tenant (`app/Modules/Inventario/Services/StockConsumptionService.php:18-34,41-45`).
3. Registra una salida de stock y guarda `stock_movement_id` y `unit_cost_at_sale` en el ítem de OT (`:42-53`).
4. **La emisión de factura no descuenta stock**: `GenerateInvoiceFromWorkOrderAction` no menciona stock (`app/Modules/Facturacion/Actions/GenerateInvoiceFromWorkOrderAction.php:15-60`); `InvoiceCreationService` tampoco (`app/Modules/Facturacion/Services/InvoiceCreationService.php:22-90`); `CompletePosSaleAction` tampoco (`app/Modules/Facturacion/Actions/CompletePosSaleAction.php:48`).
5. **La anulación de factura no revierte stock**: `InvoiceController::cancel()` solo cambia `status` y `notes` (`app/Modules/Facturacion/Http/Controllers/Api/InvoiceController.php:95-100`); `InvoiceObserver` no toca stock (`app/Modules/Facturacion/Observers/InvoiceObserver.php:20-73`).

**Consecuencias:**

- Si la OT se completa y **nunca se factura**, el stock ya está descontado. No hay reversión automática.
- Si se emite una factura POS, **el stock no se descuenta** por esa venta.
- Si se anula una factura, **el stock no se revierte**.

**Discrepancia con la decisión de producto:** la decisión reportada es «descontar al emitir la factura». El código descuenta al completar la OT. **No se cambia código en esta rama**; queda como hallazgo H-05 y deuda funcional.

## 2.3 `issued_timezone`: estado del hook

- La migración `database/migrations/2026_11_21_014118_add_issued_timezone_to_invoices_table.php:19` agrega `issued_timezone` nullable y backfillea facturas emitidas/pagadas/confirmadas (`:35-39`).
- El observer captura la zona del tenant al emitir (`app/Modules/Facturacion/Observers/InvoiceObserver.php:20-31,64-73`).
- El modelo expone `issuedTimezone()` y `issuedAtInTimezone()` (`app/Modules/Facturacion/Models/Invoice.php:66-80`).
- **Está commiteado y limpio**: commit `f56b1fe` (2026-11-22, `feat(timezone): add issued_at timezone support for invoices`); `git status --short` de la migración y del observer no devuelve cambios.
- Tiene tests: `tests/Feature/Facturacion/InvoiceTimezoneDisplayTest.php:63,72,94,104,127,142,149`.
- **No es un cambio pendiente de aprobación.** Cualquier afirmación en contrario es incorrecta.

---

# Paso 3 — Verificación RLS

## 3.1 Migraciones

| Dato | Evidencia |
|---|---|
| Migraciones con `ENABLE ROW LEVEL SECURITY` | 39 archivos en `database/migrations/` (conteo con `grep -rln`). |
| Migraciones con `FORCE ROW LEVEL SECURITY` | 37 archivos. |
| Excepciones sin `FORCE` | `database/migrations/2026_06_18_184409_create_budgets_table.php:47-48` (`ENABLE` + policy, sin `FORCE`) y `database/migrations/2026_06_18_184410_create_budget_items_table.php:32-33` (ídem). |
| `invoices` | `ENABLE` + `FORCE` en `database/migrations/2026_06_07_000002_create_invoices_table.php:37-38` y en `database/migrations/2026_11_04_000002_add_rls_policies_to_invoice_tables.php:28-29`. |
| `transactions` | `ENABLE` + `FORCE` en `database/migrations/2026_05_27_000001_create_transactions_table.php:40-41`; `transaction_items` en `:81-82`. |
| `cash_shifts` / `cash_movements` | **Sin RLS**: las migraciones `2026_08_22_153510_2026_08_23_190001_create_cash_shifts_table.php` y `2026_08_22_153534_2026_08_23_190002_create_cash_movements_table.php` no contienen `ENABLE`, `FORCE` ni `CREATE POLICY` (búsqueda `grep -n "ROW LEVEL SECURITY\|POLICY"` sin resultados). |

**Tablas con `tenant_id` sin RLS en ninguna migración** (barrido de `Schema::create(...)` + `tenant_id` y búsqueda de `ALTER TABLE <tabla> ENABLE ROW LEVEL SECURITY`):

| Tabla | Migración que la crea | RLS |
|---|---|---|
| `cash_shifts` | `database/migrations/2026_08_22_153510_2026_08_23_190001_create_cash_shifts_table.php:14` | ausente |
| `cash_movements` | `database/migrations/2026_08_22_153534_2026_08_23_190002_create_cash_movements_table.php:14` | ausente |
| `subscriptions` | `database/migrations/2026_08_25_000002_create_subscriptions_table.php:14` | ausente |
| `subscription_logs` | `database/migrations/2026_08_25_000003_create_subscription_logs_table.php:14` | ausente |
| `impersonation_logs` | `database/migrations/2026_08_25_000004_create_impersonation_logs_table.php:14` | ausente |

**Lectura:** `FORCE ROW LEVEL SECURITY` hace que la policy aplique también al dueño de la tabla. Sin `FORCE`, un rol dueño puede saltarse RLS. `budgets` y `budget_items` quedan en la categoría de riesgo. Peor aún, las cinco tablas de la tabla anterior no tienen RLS: en ellas la única capa es `BelongsToTenant` (y `Subscription` ni siquiera lo usa, ver H-12).

## 3.2 Rol de conexión

| Aspecto | Evidencia |
|---|---|
| Conexión por defecto | `env('DB_CONNECTION', 'sqlite')` (`config/database.php:20`). |
| Conexión `pgsql` | Usa `env('DB_USERNAME', 'root')` (`config/database.php:87-99`, usuario en `:93`). Es la conexión de aplicación/pruebas normales. |
| Conexión `pgsql-rls` | Usa `env('DB_RLS_USERNAME', 'app_user')` (`config/database.php:102-113`, usuario en `:108`) y `env('DB_RLS_PASSWORD', env('APP_USER_PASSWORD', 'secret'))` (`:109`). Es la conexión sin bypass para pruebas RLS. |
| `.env.example` | Declara `DB_CONNECTION=sqlite` (`:23`) y **no define ninguna variable `DB_RLS_*`** (búsqueda sin resultados). Tampoco documenta `APP_USER_PASSWORD`. |
| Pruebas RLS | `tests/Feature/Budget/BudgetRlsTest.php:24-25` omite la prueba si `pgsql-rls` no está configurada; `:59` consulta con esa conexión. Si el entorno no define las variables, la prueba se salta silenciosamente. |
| Regla del repo | Doble capa obligatoria: RLS + `BelongsToTenant` (`AGENTS.md:445-447`). Las pruebas RLS deben usar una conexión sin bypass (`AGENTS.md:578-593`). |

**No se conectó a producción.** Las consultas siguientes son para que el propietario las ejecute en Render (SQL console/`psql`) y pegue el resultado.

## 3.3 Consultas SQL de verificación

### Consulta 1 — Rol actual y privilegios de bypass

```sql
SELECT
    current_user AS rolname,
    r.rolsuper,
    r.rolbypassrls
FROM pg_roles r
WHERE r.rolname = current_user;
```

Interpretación: si `rolsuper = true` o `rolbypassrls = true`, esa conexión **no** demuestra RLS. Para verificar RLS se necesita una conexión con `rolsuper = false` y `rolbypassrls = false` (por diseño, `app_user`).

### Consulta 2 — RLS habilitado y forzado por tabla

```sql
SELECT
    c.relname AS table_name,
    c.relrowsecurity AS rls_enabled,
    c.relforcerowsecurity AS rls_forced
FROM pg_class c
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public'
  AND c.relkind = 'r'
ORDER BY c.relname;
```

Interpretación: las tablas multi-tenant deben mostrar `rls_enabled = true`. Las que además deban protegerse del dueño deben mostrar `rls_forced = true`. Se espera que `budgets` y `budget_items` aparezcan con `rls_forced = false` y que `cash_shifts`, `cash_movements`, `subscriptions`, `subscription_logs` e `impersonation_logs` aparezcan con `rls_enabled = false` (ver 3.1).

### Consulta 3 — Dueño de cada tabla

```sql
SELECT
    tablename,
    tableowner
FROM pg_tables
WHERE schemaname = 'public'
ORDER BY tablename;
```

Interpretación: si el rol de la consulta 1 es dueño de una tabla y `rls_forced = false` en la consulta 2, ese rol puede saltarse la policy. Comparar `tableowner` con `current_user` y con el rol de la aplicación.

---

# Hallazgos

| ID | Hallazgo | Evidencia | Acción |
|---|---|---|---|
| H-01 | `Transaction` e `Invoice` son entidades distintas; no hay FK ni relación Eloquent. El glosario anterior las trataba como sinónimos y usaba un namespace inexistente (`App\Modules\Facturacion\Models\Transaction`). | `app/Models/Transaction.php:11`; `app/Modules/Facturacion/Models/Invoice.php:20`; migraciones `2026_05_27_000001:14-36` y `2026_06_07_000002:14-25`. | Glosario corregido: `Transaction` → `App\Models\Transaction`; sinónimos «invoices, receipts» eliminados. |
| H-02 | `Item` no vive en `App\Modules\Inventario\Models\Item`; vive en `App\Models\Item`. `Member` no existe como modelo ni tabla. | `app/Models/Item.php:14`; `find app -iname "*member*"` sin resultados; `AGENTS.md:443` y `docs/00_INDEX.md:36` mencionan `Member`. | Glosario corregido: `Item` → `App\Models\Item`; `Member` retirado y reemplazado por `User` + roles. Reportar la regla de naming desactualizada. |
| H-03 | `Asset` no es el vehículo del cliente: el vehículo es `ClientVehicle`. Las columnas de vehículo se movieron de `assets` a `client_vehicles`. | `app/Modules/Talleres/Models/Asset.php:13`; `app/Modules/Talleres/Models/ClientVehicle.php:16`; `database/migrations/2026_08_21_190001_create_client_vehicles_table.php:14-18`; `database/migrations/2026_08_21_190005_drop_vehicle_columns_from_assets.php:23`. | Glosario distingue `Asset` (activo interno) de `ClientVehicle` (vehículo del contacto). Reportar que `AGENTS.md:439`/`00_INDEX.md:32` dicen «vehicles → Asset». |
| H-04 | La inmutabilidad de factura emitida/pagada **NO está implementada**. | `app/Policies/InvoicePolicy.php:27-35`; `app/Filament/Resources/InvoiceResource.php:76-85,253-254`; `app/Filament/Resources/InvoiceResource/Pages/EditInvoice.php:24`; sin guard en el modelo ni trigger; `sin test`. | Documentar como **NO implementada**. No cambiar código. |
| H-05 | El stock se descuenta al completar la OT, no al emitir la factura. | `app/Modules/Talleres/Observers/WorkOrderObserver.php:94-105`; `app/Modules/Inventario/Services/StockConsumptionService.php:18-55`; `tests/Feature/Inventario/StockConsumptionOnCompleteTest.php:41,63`. | Documentar la discrepancia con la decisión de producto; no cambiar código. |
| H-06 | `work_done` no descuenta stock; solo fija `actual_completed_at`. El disparador real es `Completed`. | `app/Modules/Talleres/Observers/WorkOrderObserver.php:42-44,94-97`. | Corregir cualquier afirmación que atribuya el descuento a `work_done`. |
| H-07 | `CheckExpiredSubscriptions` está programado pero huérfano en Render. | `app/Modules/Plataforma/Providers/PlataformaServiceProvider.php:38`; `docs/features/fase3_prod_ops.md:33`; `docs/features/ops_phase_a/FEATURE_SPEC.md:11`; `docker/entrypoint.sh:23`. | Documentar que no corre en producción. No crear el servicio. |
| H-08 | `budgets` y `budget_items` tienen RLS sin `FORCE`; `.env.example` no documenta `DB_RLS_*`. | `database/migrations/2026_06_18_184409_create_budgets_table.php:47-48`; `database/migrations/2026_06_18_184410_create_budget_items_table.php:32-33`; `.env.example:23`; `config/database.php:102-109`. | Reportar y entregar las 3 consultas SQL. No modificar migraciones sin `APROBADO`. |
| H-09 | El webhook de OT a n8n no va firmado y su URL es global, no por tenant. | `app/Modules/Talleres/Services/WorkOrderWebhookService.php:12-32`; `config/talleres.php:6-7`; `.env.example:70-71`; `app/Modules/Talleres/Observers/WorkOrderObserver.php:58`. | Documentar payload, ausencia de firma y alcance global. No cambiar código. |
| H-10 | La invariante de Caja está mal atribuida a R-01/R-02. | `features/caja-turnos/FEATURE_SPEC.md:94`; `ARCHITECTURE_MANIFEST.md:10,33`; `AGENTS.md:445-447`. | Corregir la referencia: R-02 es SRP; la regla de tenant es AGENTS #2. |
| H-11 | Dependencias circulares y de shared kernel: Talleres↔Facturación, Facturación↔Caja, Inventario→Talleres, Shared→Facturación, Plataforma→Talleres, core `Item`→Inventario. | Ver tabla del Paso 1 d). | Registrar como deuda D1-D6; no corregir en esta rama. |
| H-12 | `Subscription` no usa `BelongsToTenant` y su `$guarded` no incluye `tenant_id`. | `app/Modules/Plataforma/Models/Subscription.php:13-21`. | Reportar la segunda capa faltante; no cambiar código. |
| H-13 | La UI de factura expone 4 de los 5 estados (`confirmed` no es seleccionable) y permite editar el estado. | `app/Enums/InvoiceStatusEnum.php:12-16`; `app/Filament/Resources/InvoiceResource.php:76-85`. | Reportar; no cambiar código. |
| H-14 | La UI de OT permite cualquier estado del enum sin pasar por `WorkOrderClosureService`. | `app/Filament/Resources/WorkOrderResource.php:261-265`; `app/Modules/Talleres/Services/WorkOrderClosureService.php:19-37,41-60`. | Reportar; no cambiar código. |
| H-15 | `issued_timezone` está commiteado y limpio; no es cambio pendiente. | Commit `f56b1fe` (2026-11-22); migración `2026_11_21_014118...:19`; observer `app/Modules/Facturacion/Observers/InvoiceObserver.php:20-31,64-73`; `git status` limpio. | Documentar como cerrado. |
| H-16 | Cinco tablas con `tenant_id` no tienen RLS en ninguna migración: `cash_shifts`, `cash_movements`, `subscriptions`, `subscription_logs`, `impersonation_logs`. | Barrido de `Schema::create(...)` + `tenant_id` y búsqueda de `ALTER TABLE <tabla> ENABLE ROW LEVEL SECURITY`: sin resultados para las cinco. Migraciones `2026_08_22_153510..._create_cash_shifts_table.php:14`, `2026_08_22_153534..._create_cash_movements_table.php:14`, `2026_08_25_000002_create_subscriptions_table.php:14`, `2026_08_25_000003_create_subscription_logs_table.php:14`, `2026_08_25_000004_create_impersonation_logs_table.php:14`. | Reportar como riesgo de aislamiento (solo queda `BelongsToTenant`). No modificar migraciones sin `APROBADO`. Verificar en Render con la consulta 2. |

---

# Deuda arquitectónica

> El mapa de contextos muestra **solo la dirección objetivo**. Las violaciones actuales no se dibujan allí; se registran aquí.

## D1 — Inventario ↔ Talleres (violación principal)

- **Actual:** `Inventario\Services\StockConsumptionService` importa `Talleres\Models\WorkOrder` y `WorkOrderItem` (`app/Modules/Inventario/Services/StockConsumptionService.php:8-9`), y `Talleres\Observers\WorkOrderObserver` importa `Inventario\Services\StockConsumptionService` (`app/Modules/Talleres/Observers/WorkOrderObserver.php:10`). Es una dependencia circular.
- **Dirección objetivo:** `Talleres → Inventario` (Talleres consume el servicio de stock de Inventario; Inventario no conoce modelos de Talleres).
- **Recomendación futura:** definir un contrato/DTO en Inventario (por ejemplo, `consumeForWorkOrder(string $tenantId, array $lines)`) o un evento `WorkOrderCompleted` consumido por Inventario. Requiere plan + `OK`; no se implementa en esta rama.

## D2 — Talleres ↔ Facturación

- **Actual:** `Talleres\Models\WorkOrder` importa `Facturacion\Models\Invoice` (`app/Modules/Talleres/Models/WorkOrder.php:13`) para la relación `invoices()` (`:181-183`), mientras Facturación importa `WorkOrder` (`app/Modules/Facturacion/Models/Invoice.php:13`; `InvoiceItem.php:9`; `GenerateInvoiceFromWorkOrderAction.php:10`).
- **Dirección objetivo:** `Facturación → Talleres`. Talleres no debe conocer `Invoice`.
- **Recomendación futura:** eliminar la relación `invoices()` de `WorkOrder` o resolverla por consulta desde Facturación.

## D3 — Facturación ↔ Caja

- **Actual:** `Caja` importa `Facturacion` (`app/Modules/Caja/Models/CashMovement.php:10`; `CashMovementService.php:11-12`) y `Facturacion\Actions\CompletePosSaleAction` importa `Caja\Services\CashMovementService` (`app/Modules/Facturacion/Actions/CompletePosSaleAction.php:10`).
- **Dirección objetivo:** `Caja → Facturación`; Facturación no debe importar Caja.
- **Recomendación futura:** que Caja observe la factura/pago o reciba un evento, en lugar de que Facturación llame a Caja.

## D4 — Shared → Facturación

- **Actual:** `app/Modules/Shared/Services/Print/EscPosService.php:7` y `TicketRenderer.php:7` importan `Facturacion\Models\Invoice`.
- **Dirección objetivo:** el shared kernel no depende de contextos de negocio.
- **Recomendación futura:** mover los renderers de ticket a Facturación o definir una interfaz de impresión en Shared.

## D5 — Plataforma → Talleres

- **Actual:** `PlataformaServiceProvider` importa y observa `WorkOrder` para límites de plan (`app/Modules/Plataforma/Providers/PlataformaServiceProvider.php:16,35`).
- **Dirección objetivo:** Plataforma es upstream; no debería conocer el vertical.
- **Recomendación futura:** que Talleres consulte el límite de Plataforma o emita un evento de creación.

## D6 — Core `App\Models\Item` → Inventario

- **Actual:** `app/Models/Item.php:6-7` importa `Inventario\Models\StockMovement` y `Warehouse`.
- **Dirección objetivo:** el modelo core no depende de un módulo; si `Item` es de Inventario, debería migrarse a `app/Modules/Inventario/Models/`.
- **Recomendación futura:** evaluar el traslado de `Item` a Inventario (R-01) con plan + `OK`.

---

# Verificación de esta entrega

Comandos ejecutados (solo lectura):

```bash
git branch --show-current
git status --short
grep -n ...   # referencias citadas en cada sección
git log -1 --format='%h %ad %s' --date=iso -- database/migrations/2026_11_21_014118_add_issued_timezone_to_invoices_table.php
git -C /mnt/datos/Development/.worktrees/saas-core-invoice-authorization diff app/Policies/InvoicePolicy.php
```

- No se ejecutaron migraciones.
- No se conectó a producción.
- No se modificó código de aplicación, tests, migraciones ni policies.
- No se ejecutaron tests: el cambio es documental y no altera comportamiento ejecutable.
