<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Actions;

use App\Enums\InvoiceDocumentTypeEnum;
use App\Models\Contact;
use App\Models\Tenant;
use App\Modules\Caja\Services\CashMovementService;
use App\Modules\Facturacion\Models\Invoice;
use App\Modules\Facturacion\Services\InvoiceCreationService;
use App\Services\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompletePosSaleAction
{
    public function __construct(
        private readonly InvoiceCreationService $invoiceCreationService,
        private readonly TenantManager $tenantManager,
    ) {}

    /**
     * @param  array{contact_id?: ?string, items: array, payment: array, notes?: ?string}  $data
     */
    public function execute(Tenant $tenant, array $data): Invoice
    {
        if ($this->tenantManager->getCurrentTenantId() !== $tenant->id) {
            throw ValidationException::withMessages([
                'tenant' => __('El tenant de la venta no coincide con el contexto actual.'),
            ]);
        }

        $contactId = $data['contact_id'] ?? null;

        if ($contactId !== null && ! Contact::query()
            ->where('tenant_id', $tenant->id)
            ->where('contact_type', 'client')
            ->whereKey($contactId)
            ->exists()) {
            throw ValidationException::withMessages([
                'contact_id' => __('Selecciona un cliente válido de este tenant.'),
            ]);
        }

        return DB::transaction(function () use ($tenant, $data): Invoice {
            $invoice = $this->invoiceCreationService->create($tenant, InvoiceDocumentTypeEnum::Pos, $data);
            $payment = $invoice->payments->sole();

            CashMovementService::recordInvoicePayment($invoice, $payment);

            return $invoice;
        });
    }
}
