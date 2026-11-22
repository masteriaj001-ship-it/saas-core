<?php

declare(strict_types=1);

/**
 * SEC-004 — integridad tenant factura ↔ items/pagos por FK compuestas.
 *
 * Se ejecuta sobre la conexión por defecto (`pgsql`, rol de test con
 * BYPASSRLS) para aislar la comprobación de las claves foráneas de las
 * políticas RLS: aquí se prueba que la base rechaza relaciones con tenant
 * distinto, no el aislamiento por políticas.
 *
 * Requiere las migraciones gated de SEC-004 aplicadas en la base de pruebas
 * (`2026_11_04_000001_add_tenant_consistency_to_invoice_children`).
 */

namespace Tests\Feature\Security;

use App\Enums\InvoiceDocumentTypeEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\PaymentMethodEnum;
use App\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InvoiceTenantForeignKeyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::factory()->create(['name' => 'FK Tenant A']);
        $this->tenantB = Tenant::factory()->create(['name' => 'FK Tenant B']);
    }

    public function test_composite_foreign_keys_replaced_the_simple_ones(): void
    {
        $constraints = DB::table('pg_constraint')
            ->whereIn('conname', [
                'invoices_tenant_id_id_unique',
                'invoice_items_tenant_invoice_foreign',
                'invoice_items_invoice_id_foreign',
                'invoice_payments_tenant_invoice_foreign',
                'invoice_payments_invoice_id_foreign',
            ])
            ->pluck('conname')
            ->all();

        $this->assertContains('invoices_tenant_id_id_unique', $constraints);
        $this->assertContains('invoice_items_tenant_invoice_foreign', $constraints);
        $this->assertContains('invoice_payments_tenant_invoice_foreign', $constraints);
        $this->assertNotContains('invoice_items_invoice_id_foreign', $constraints);
        $this->assertNotContains('invoice_payments_invoice_id_foreign', $constraints);
    }

    public function test_same_tenant_children_are_accepted(): void
    {
        $invoiceId = $this->insertInvoice($this->tenantA);

        $this->insertItem($invoiceId, $this->tenantA);
        $this->insertPayment($invoiceId, $this->tenantA);

        $this->assertSame(1, DB::table('invoice_items')->where('invoice_id', $invoiceId)->count());
        $this->assertSame(1, DB::table('invoice_payments')->where('invoice_id', $invoiceId)->count());
    }

    public function test_item_from_another_tenant_is_rejected(): void
    {
        $invoiceId = $this->insertInvoice($this->tenantA);

        try {
            // Savepoint: tras la violación de FK, PostgreSQL aborta la transacción
            // en curso y las consultas siguientes fallarían con 25P02.
            DB::transaction(fn () => $this->insertItem($invoiceId, $this->tenantB));
            $this->fail('La FK compuesta aceptó un item con tenant distinto al de la factura.');
        } catch (QueryException $exception) {
            $this->assertSame('23503', $exception->getCode(), 'Se esperaba una violación de clave foránea.');
        }

        $this->assertSame(0, DB::table('invoice_items')->where('invoice_id', $invoiceId)->count());
    }

    public function test_payment_from_another_tenant_is_rejected(): void
    {
        $invoiceId = $this->insertInvoice($this->tenantA);

        try {
            DB::transaction(fn () => $this->insertPayment($invoiceId, $this->tenantB));
            $this->fail('La FK compuesta aceptó un pago con tenant distinto al de la factura.');
        } catch (QueryException $exception) {
            $this->assertSame('23503', $exception->getCode(), 'Se esperaba una violación de clave foránea.');
        }

        $this->assertSame(0, DB::table('invoice_payments')->where('invoice_id', $invoiceId)->count());
    }

    public function test_cascade_delete_still_removes_children(): void
    {
        $invoiceId = $this->insertInvoice($this->tenantA);

        $this->insertItem($invoiceId, $this->tenantA);
        $this->insertPayment($invoiceId, $this->tenantA);

        DB::table('invoices')->where('id', $invoiceId)->delete();

        $this->assertSame(0, DB::table('invoice_items')->where('invoice_id', $invoiceId)->count());
        $this->assertSame(0, DB::table('invoice_payments')->where('invoice_id', $invoiceId)->count());
    }

    private function insertInvoice(Tenant $tenant): string
    {
        $id = (string) Str::uuid();
        $sequence = fake()->unique()->numberBetween(1, 999999);

        DB::table('invoices')->insert([
            'id' => $id,
            'tenant_id' => $tenant->id,
            'document_type' => InvoiceDocumentTypeEnum::Invoice->value,
            'prefix' => 'FV',
            'sequence' => $sequence,
            'document_number' => "FV-{$sequence}",
            'status' => InvoiceStatusEnum::Draft->value,
            'payment_method' => PaymentMethodEnum::Cash->value,
        ]);

        return $id;
    }

    private function insertItem(string $invoiceId, Tenant $tenant): void
    {
        DB::table('invoice_items')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenant->id,
            'invoice_id' => $invoiceId,
            'description' => 'Servicio de prueba',
            'quantity' => 1,
            'unit_price' => 100,
            'discount' => 0,
            'tax_rate' => 19,
            'tax_amount' => 19,
            'subtotal' => 100,
            'total' => 119,
        ]);
    }

    private function insertPayment(string $invoiceId, Tenant $tenant): void
    {
        DB::table('invoice_payments')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenant->id,
            'invoice_id' => $invoiceId,
            'payment_method' => PaymentMethodEnum::Cash->value,
            'amount' => 119,
            'cash_received' => 119,
            'change_due' => 0,
            'paid_at' => now(),
        ]);
    }
}
