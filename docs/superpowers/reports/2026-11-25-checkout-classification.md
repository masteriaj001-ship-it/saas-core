# Clasificación de checkouts sucios (2026-11-25)

> Gate de la Fase 0 según `docs/superpowers/specs/2026-11-25-saas-core-ddd-lite-design.md` §2.
> Regla: no revertir, sobrescribir ni commitear trabajo ajeno sin instrucción explícita del propietario.

| Checkout | Modificados | Untracked | Clasificación observada | Disposición propuesta |
|---|---|---|---|---|
| `clientes/saas-core` (`86ea8ac`) | 5 | 6 | Trabajo de facturación/PDF/feed más documentos nuevos propios (`docs/specs/`, `docs/superpowers/`) | Separar los documentos propios del trabajo de facturación; confirmar disposición con el propietario |
| `clientes/saas-core/specs` (`90fe6c1`) | 3 | 1 | `QUEUE.md`, `HANDOFF.md` y `POS-001-pos-sale-accounting-and-documents.md` | Confirmar y commitear por separado con `OK` |
| `.worktrees/saas-core-invoice-authorization` | 22 | 15 | Policies y providers de autorización de facturas | No tocar; decidir destino del worktree con el propietario |

## Evidencia

Comandos ejecutados el 2026-11-25: `git -C clientes/saas-core status --short`, `git -C clientes/saas-core/specs status --short` y `git -C .worktrees/saas-core-invoice-authorization status --short`. La salida íntegra se pega aquí, sin resumirla, al ejecutar la tarea. Los hallazgos H3 y H5 de la spec documentan el riesgo de esta área.

```
 M app/Filament/Resources/TransactionResource.php
 M app/Models/Tenant.php
 M app/Modules/Facturacion/Services/InvoicePdfService.php
 M resources/views/facturacion/invoice-pdf.blade.php
 M tests/Feature/Transactions/TransactionTest.php
?? app/Modules/Facturacion/Models/TransactionFeedEntry.php
?? app/Modules/Facturacion/Services/TransactionsFeedService.php
?? docs/specs/
?? docs/superpowers/
?? tests/Feature/Facturacion/InvoicePdfContentTest.php
?? tests/Feature/Facturacion/TransactionsFeedTest.php
 M HANDOFF.md
 M QUEUE.md
 M work-items/POS-001-pos-sale-accounting-and-documents.md
?? work-items/SEC-008-bulk-delete-authorization.md
 M app/Policies/AppointmentPolicy.php
 M app/Policies/AssetPolicy.php
 M app/Policies/BudgetPolicy.php
 M app/Policies/CashShiftPolicy.php
 M app/Policies/ClientVehiclePolicy.php
 M app/Policies/ContactPolicy.php
 M app/Policies/CreditAccountPolicy.php
 M app/Policies/CreditTransactionPolicy.php
 M app/Policies/InvoicePolicy.php
 M app/Policies/ItemPolicy.php
 M app/Policies/LocationPolicy.php
 M app/Policies/PriceListPolicy.php
 M app/Policies/PurchaseOrderPolicy.php
 M app/Policies/ServiceCatalogPolicy.php
 M app/Policies/StockMovementPolicy.php
 M app/Policies/SupplierPolicy.php
 M app/Policies/TransactionPolicy.php
 M app/Policies/WarehousePolicy.php
 M app/Policies/WorkOrderPolicy.php
 M app/Policies/WorkshopBayPolicy.php
 M app/Providers/Filament/AdminPanelProvider.php
 M app/Providers/Filament/SuperadminPanelProvider.php
?? app/Policies/AbstractRelatedRecordPolicy.php
?? app/Policies/Concerns/
?? app/Policies/PlanPolicy.php
?? app/Policies/PriceListItemPolicy.php
?? app/Policies/PurchaseOrderItemPolicy.php
?? app/Policies/TenantPolicy.php
?? app/Policies/TransactionItemPolicy.php
?? app/Policies/UserPolicy.php
?? app/Policies/WorkOrderActivityPolicy.php
?? app/Policies/WorkOrderChecklistItemPolicy.php
?? app/Policies/WorkOrderInspectionPolicy.php
?? app/Policies/WorkOrderItemPolicy.php
?? app/Policies/WorkOrderMediaPolicy.php
?? tests/Feature/Security/InvoiceBulkDeleteAuthorizationTest.php
?? tests/Feature/Security/ResourcePolicyCompletenessTest.php
```
