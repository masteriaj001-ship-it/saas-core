<?php

declare(strict_types=1);

/**
 * RLS integration tests for invoice tables and document_sequences.
 *
 * Direct SQL over the `pgsql-rls` connection (app_user, NOBYPASSRLS). Test
 * rows are inserted through the default connection and committed
 * (DatabaseTruncation, not a wrapping transaction), so the second session
 * can actually observe them: the negative control only means something
 * together with the positive control ("A sees A").
 *
 * Reads and writes for `invoices`, `invoice_items` and `invoice_payments`
 * run against the policies created by
 * `2026_11_04_000002_add_rls_policies_to_invoice_tables` (SEC-004, applied
 * 2026-11-18 with the owner's literal APROBADO #2). Each write case asserts
 * the positive control first, so a missing GRANT shows up as a failed
 * positive instead of masquerading as RLS enforcement: a `permission denied`
 * is not accepted as evidence that the policy blocked the write.
 *
 * @see \Tests\Feature\Facturacion\Api\InvoiceApiTest
 */

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Services\TenantManager;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InvoiceApiRlsTest extends TestCase
{
    use DatabaseTruncation;

    private TenantManager $tenantManager;

    private Tenant $tenantA;

    private Tenant $tenantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantManager = app(TenantManager::class);

        if (! config('database.connections.pgsql-rls')) {
            $this->markTestSkipped('pgsql-rls connection not configured.');
        }

        $this->tenantA = Tenant::factory()->create(['name' => 'RLS Tenant A']);
        $this->tenantB = Tenant::factory()->create(['name' => 'RLS Tenant B']);
    }

    protected function tearDown(): void
    {
        if (isset($this->tenantManager)) {
            $this->tenantManager->clearTenantContext();
        }

        // DatabaseTruncation only truncates before each test, never after it.
        // This test commits rows through the default connection so the
        // pgsql-rls session can observe them (SEC-005 C2). Those committed
        // rows survive the refresh of the remaining suites, which only
        // migrate once per process, and collide on unique indexes.
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    /**
     * Control table with real policies: positive control (A sees A) and
     * negative control (B does not see A) over the same committed row.
     */
    public function test_document_sequence_rls(): void
    {
        DB::table('document_sequences')->insert([
            'id' => DB::raw('gen_random_uuid()'),
            'tenant_id' => $this->tenantA->id,
            'type' => 'invoice',
            'prefix' => 'FE',
            'last_sequence' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->tenantManager->setTenantContext($this->tenantA->id);

        $own = DB::connection('pgsql-rls')
            ->table('document_sequences')
            ->where('type', 'invoice')
            ->get();

        $this->assertCount(
            1,
            $own,
            'Positive control: tenant A must see its own row through pgsql-rls.',
        );

        $this->tenantManager->setTenantContext($this->tenantB->id);

        $foreign = DB::connection('pgsql-rls')
            ->table('document_sequences')
            ->where('type', 'invoice')
            ->get();

        $this->assertCount(
            0,
            $foreign,
            'Tenant B should NOT see Tenant A\'s document sequences via RLS.',
        );
    }

    public function test_insert_without_context_fails(): void
    {
        $this->expectExceptionMessageMatches(
            '/tenant_context_missing|P0001/',
        );

        DB::connection('pgsql-rls')
            ->table('document_sequences')
            ->insert([
                'id' => DB::connection('pgsql-rls')->raw('gen_random_uuid()'),
                'tenant_id' => $this->tenantA->id,
                'type' => 'invoice',
                'prefix' => 'FE',
                'last_sequence' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function test_cannot_read_other_tenant_invoice_via_rls(): void
    {
        DB::table('invoices')->insert([
            'id' => DB::raw('gen_random_uuid()'),
            'tenant_id' => $this->tenantA->id,
            'document_type' => 'invoice',
            'prefix' => 'FE',
            'sequence' => 1,
            'document_number' => 'FE-000001',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->tenantManager->setTenantContext($this->tenantA->id);

        $own = DB::connection('pgsql-rls')
            ->table('invoices')
            ->where('document_number', 'FE-000001')
            ->get();

        $this->assertCount(
            1,
            $own,
            'Positive control: tenant A must see its own invoice via RLS.',
        );

        $this->tenantManager->setTenantContext($this->tenantB->id);

        $foreign = DB::connection('pgsql-rls')
            ->table('invoices')
            ->where('document_number', 'FE-000001')
            ->get();

        $this->assertCount(
            0,
            $foreign,
            'Tenant B should NOT see Tenant A\'s invoice via RLS.',
        );
    }

    public function test_cannot_read_other_tenant_invoice_items_via_rls(): void
    {
        $invoiceId = 'aaaaaaa1-0000-4000-8000-000000000001';

        DB::table('invoices')->insert([
            'id' => $invoiceId,
            'tenant_id' => $this->tenantA->id,
            'document_type' => 'invoice',
            'prefix' => 'FE',
            'sequence' => 1,
            'document_number' => 'FE-000001',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('invoice_items')->insert([
            'id' => DB::raw('gen_random_uuid()'),
            'tenant_id' => $this->tenantA->id,
            'invoice_id' => $invoiceId,
            'description' => 'RLS item',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->tenantManager->setTenantContext($this->tenantA->id);

        $own = DB::connection('pgsql-rls')
            ->table('invoice_items')
            ->where('description', 'RLS item')
            ->get();

        $this->assertCount(
            1,
            $own,
            'Positive control: tenant A must see its own invoice item via RLS.',
        );

        $this->tenantManager->setTenantContext($this->tenantB->id);

        $foreign = DB::connection('pgsql-rls')
            ->table('invoice_items')
            ->where('description', 'RLS item')
            ->get();

        $this->assertCount(
            0,
            $foreign,
            'Tenant B should NOT see Tenant A\'s invoice items via RLS.',
        );
    }

    public function test_cannot_read_other_tenant_invoice_payments_via_rls(): void
    {
        $invoiceId = 'aaaaaaa2-0000-4000-8000-000000000002';

        DB::table('invoices')->insert([
            'id' => $invoiceId,
            'tenant_id' => $this->tenantA->id,
            'document_type' => 'invoice',
            'prefix' => 'FE',
            'sequence' => 2,
            'document_number' => 'FE-000002',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('invoice_payments')->insert([
            'id' => DB::raw('gen_random_uuid()'),
            'tenant_id' => $this->tenantA->id,
            'invoice_id' => $invoiceId,
            'payment_method' => 'cash',
            'amount' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->tenantManager->setTenantContext($this->tenantA->id);

        $own = DB::connection('pgsql-rls')
            ->table('invoice_payments')
            ->where('payment_method', 'cash')
            ->get();

        $this->assertCount(
            1,
            $own,
            'Positive control: tenant A must see its own invoice payment via RLS.',
        );

        $this->tenantManager->setTenantContext($this->tenantB->id);

        $foreign = DB::connection('pgsql-rls')
            ->table('invoice_payments')
            ->where('payment_method', 'cash')
            ->get();

        $this->assertCount(
            0,
            $foreign,
            'Tenant B should NOT see Tenant A\'s invoice payments via RLS.',
        );
    }

    /**
     * Escritura cruzada en `invoices`: INSERT con tenant ajeno rechazado por
     * la política, UPDATE/DELETE ajenos sin efecto. El control positivo
     * (INSERT con el tenant del contexto) prueba que existen los GRANT.
     */
    public function test_cannot_write_invoices_of_other_tenant_via_rls(): void
    {
        $foreignInvoiceId = $this->insertInvoiceRow($this->tenantB, 'FE-900001');

        $this->tenantManager->setTenantContext($this->tenantA->id);

        $this->insertInvoiceViaRls($this->tenantA, 'FE-900002');

        $this->assertSame(
            1,
            DB::connection('pgsql-rls')->table('invoices')->where('document_number', 'FE-900002')->count(),
            'Positive control: un INSERT con el tenant del contexto debe entrar.',
        );

        try {
            $this->insertInvoiceViaRls($this->tenantB, 'FE-900003');
            $this->fail('RLS aceptó un INSERT de factura para otro tenant.');
        } catch (QueryException $exception) {
            $this->assertMatchesRegularExpression(
                '/violates row-level security policy/i',
                $exception->getMessage(),
                'El INSERT cruzado debe fallar por RLS, no por permisos.',
            );
        }

        $updated = DB::connection('pgsql-rls')
            ->table('invoices')
            ->where('id', $foreignInvoiceId)
            ->update(['notes' => 'alterada']);

        $deleted = DB::connection('pgsql-rls')
            ->table('invoices')
            ->where('id', $foreignInvoiceId)
            ->delete();

        $this->assertSame(0, $updated, 'UPDATE sobre una factura ajena debe afectar cero filas.');
        $this->assertSame(0, $deleted, 'DELETE sobre una factura ajena debe afectar cero filas.');

        $survivor = DB::table('invoices')->where('id', $foreignInvoiceId)->first();
        $this->assertNotNull($survivor, 'La factura ajena no debe desaparecer.');
        $this->assertNull($survivor->notes, 'La factura ajena no debe quedar modificada.');
    }

    public function test_cannot_write_invoice_items_of_other_tenant_via_rls(): void
    {
        $ownInvoiceId = $this->insertInvoiceRow($this->tenantA, 'FE-900011');
        $foreignInvoiceId = $this->insertInvoiceRow($this->tenantB, 'FE-900012');
        $foreignItemId = $this->insertItemRow($foreignInvoiceId, $this->tenantB, 'item ajeno');

        $this->tenantManager->setTenantContext($this->tenantA->id);

        DB::connection('pgsql-rls')->table('invoice_items')->insert([
            'id' => DB::raw('gen_random_uuid()'),
            'tenant_id' => $this->tenantA->id,
            'invoice_id' => $ownInvoiceId,
            'description' => 'item propio',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(
            1,
            DB::connection('pgsql-rls')->table('invoice_items')->where('description', 'item propio')->count(),
            'Positive control: un INSERT de item con el tenant del contexto debe entrar.',
        );

        try {
            DB::connection('pgsql-rls')->table('invoice_items')->insert([
                'id' => DB::raw('gen_random_uuid()'),
                'tenant_id' => $this->tenantB->id,
                'invoice_id' => $foreignInvoiceId,
                'description' => 'item cruzado',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('RLS aceptó un INSERT de item para otro tenant.');
        } catch (QueryException $exception) {
            $this->assertMatchesRegularExpression(
                '/violates row-level security policy/i',
                $exception->getMessage(),
                'El INSERT cruzado debe fallar por RLS, no por permisos.',
            );
        }

        $updated = DB::connection('pgsql-rls')
            ->table('invoice_items')
            ->where('id', $foreignItemId)
            ->update(['description' => 'alterado']);

        $deleted = DB::connection('pgsql-rls')
            ->table('invoice_items')
            ->where('id', $foreignItemId)
            ->delete();

        $this->assertSame(0, $updated, 'UPDATE sobre un item ajeno debe afectar cero filas.');
        $this->assertSame(0, $deleted, 'DELETE sobre un item ajeno debe afectar cero filas.');
        $this->assertSame(
            'item ajeno',
            DB::table('invoice_items')->where('id', $foreignItemId)->value('description'),
            'El item ajeno no debe quedar modificado ni eliminado.',
        );
    }

    public function test_cannot_write_invoice_payments_of_other_tenant_via_rls(): void
    {
        $ownInvoiceId = $this->insertInvoiceRow($this->tenantA, 'FE-900021');
        $foreignInvoiceId = $this->insertInvoiceRow($this->tenantB, 'FE-900022');
        $foreignPaymentId = $this->insertPaymentRow($foreignInvoiceId, $this->tenantB);

        $this->tenantManager->setTenantContext($this->tenantA->id);

        DB::connection('pgsql-rls')->table('invoice_payments')->insert([
            'id' => DB::raw('gen_random_uuid()'),
            'tenant_id' => $this->tenantA->id,
            'invoice_id' => $ownInvoiceId,
            'payment_method' => 'cash',
            'amount' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(
            1,
            DB::connection('pgsql-rls')->table('invoice_payments')->where('invoice_id', $ownInvoiceId)->count(),
            'Positive control: un INSERT de pago con el tenant del contexto debe entrar.',
        );

        try {
            DB::connection('pgsql-rls')->table('invoice_payments')->insert([
                'id' => DB::raw('gen_random_uuid()'),
                'tenant_id' => $this->tenantB->id,
                'invoice_id' => $foreignInvoiceId,
                'payment_method' => 'cash',
                'amount' => 50,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('RLS aceptó un INSERT de pago para otro tenant.');
        } catch (QueryException $exception) {
            $this->assertMatchesRegularExpression(
                '/violates row-level security policy/i',
                $exception->getMessage(),
                'El INSERT cruzado debe fallar por RLS, no por permisos.',
            );
        }

        $updated = DB::connection('pgsql-rls')
            ->table('invoice_payments')
            ->where('id', $foreignPaymentId)
            ->update(['amount' => 999]);

        $deleted = DB::connection('pgsql-rls')
            ->table('invoice_payments')
            ->where('id', $foreignPaymentId)
            ->delete();

        $this->assertSame(0, $updated, 'UPDATE sobre un pago ajeno debe afectar cero filas.');
        $this->assertSame(0, $deleted, 'DELETE sobre un pago ajeno debe afectar cero filas.');
        $this->assertSame(
            '10.00',
            (string) DB::table('invoice_payments')->where('id', $foreignPaymentId)->value('amount'),
            'El pago ajeno no debe quedar modificado ni eliminado.',
        );
    }

    private function insertInvoiceRow(Tenant $tenant, string $documentNumber): string
    {
        $id = (string) Str::uuid();

        DB::table('invoices')->insert([
            'id' => $id,
            'tenant_id' => $tenant->id,
            'document_type' => 'invoice',
            'prefix' => 'FE',
            'sequence' => fake()->unique()->numberBetween(1, 999999),
            'document_number' => $documentNumber,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function insertInvoiceViaRls(Tenant $tenant, string $documentNumber): void
    {
        DB::connection('pgsql-rls')->table('invoices')->insert([
            'id' => DB::raw('gen_random_uuid()'),
            'tenant_id' => $tenant->id,
            'document_type' => 'invoice',
            'prefix' => 'FE',
            'sequence' => fake()->unique()->numberBetween(1, 999999),
            'document_number' => $documentNumber,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertItemRow(string $invoiceId, Tenant $tenant, string $description): string
    {
        $id = (string) Str::uuid();

        DB::table('invoice_items')->insert([
            'id' => $id,
            'tenant_id' => $tenant->id,
            'invoice_id' => $invoiceId,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function insertPaymentRow(string $invoiceId, Tenant $tenant): string
    {
        $id = (string) Str::uuid();

        DB::table('invoice_payments')->insert([
            'id' => $id,
            'tenant_id' => $tenant->id,
            'invoice_id' => $invoiceId,
            'payment_method' => 'cash',
            'amount' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
