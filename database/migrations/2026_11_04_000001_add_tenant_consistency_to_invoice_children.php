<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SEC-004 — integridad tenant entre factura e hijos.
 *
 * Las FK existentes solo referencian `invoices.id`, así que nada en la base
 * impide que un item o un pago apunte a una factura de otro tenant. Esta
 * migración impone la integridad con FK compuestas (`tenant_id`, `invoice_id`)
 * → (`tenant_id`, `id`) y conserva el borrado en cascada.
 *
 * Antes de cualquier DDL se ejecuta un preflight de solo lectura. Si existe una
 * relación con tenant distinto, la migración aborta sin imprimir identificadores,
 * sin reparar datos y sin haber tocado el esquema.
 *
 * Crear este archivo no autoriza ejecutarlo: requiere el `APROBADO` literal
 * separado del propietario (`APROBADO` #2) y solo en Sail local.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->assertNoCrossTenantChildren();

        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_tenant_id_id_unique UNIQUE (tenant_id, id)');

        DB::statement('ALTER TABLE invoice_items DROP CONSTRAINT IF EXISTS invoice_items_invoice_id_foreign');
        DB::statement(
            'ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_tenant_invoice_foreign '
            .'FOREIGN KEY (tenant_id, invoice_id) REFERENCES invoices (tenant_id, id) ON DELETE CASCADE'
        );

        DB::statement('ALTER TABLE invoice_payments DROP CONSTRAINT IF EXISTS invoice_payments_invoice_id_foreign');
        DB::statement(
            'ALTER TABLE invoice_payments ADD CONSTRAINT invoice_payments_tenant_invoice_foreign '
            .'FOREIGN KEY (tenant_id, invoice_id) REFERENCES invoices (tenant_id, id) ON DELETE CASCADE'
        );
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE invoice_items DROP CONSTRAINT IF EXISTS invoice_items_tenant_invoice_foreign');
        DB::statement(
            'ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_invoice_id_foreign '
            .'FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE'
        );

        DB::statement('ALTER TABLE invoice_payments DROP CONSTRAINT IF EXISTS invoice_payments_tenant_invoice_foreign');
        DB::statement(
            'ALTER TABLE invoice_payments ADD CONSTRAINT invoice_payments_invoice_id_foreign '
            .'FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE'
        );

        DB::statement('ALTER TABLE invoices DROP CONSTRAINT IF EXISTS invoices_tenant_id_id_unique');
    }

    /**
     * Falla cerrado si ya existen hijos con tenant distinto al de su factura.
     * Solo se registran conteos; nunca identificadores ni datos de factura.
     */
    private function assertNoCrossTenantChildren(): void
    {
        $items = (int) DB::selectOne(
            'SELECT COUNT(*) AS mismatches
             FROM invoice_items AS child
             JOIN invoices AS parent ON parent.id = child.invoice_id
             WHERE child.tenant_id IS DISTINCT FROM parent.tenant_id'
        )->mismatches;

        $payments = (int) DB::selectOne(
            'SELECT COUNT(*) AS mismatches
             FROM invoice_payments AS child
             JOIN invoices AS parent ON parent.id = child.invoice_id
             WHERE child.tenant_id IS DISTINCT FROM parent.tenant_id'
        )->mismatches;

        if ($items > 0 || $payments > 0) {
            throw new RuntimeException(
                "SEC-004 preflight abortado: invoice_items={$items}, invoice_payments={$payments}. "
                .'Hay relaciones con tenant distinto. No se modificó el esquema ni se repararon datos.'
            );
        }
    }
};
