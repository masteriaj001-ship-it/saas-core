<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SEC-004 — políticas RLS de facturación (opción A, elegida por el propietario).
 *
 * Las tres tablas ya tienen `ENABLE`/`FORCE ROW LEVEL SECURITY` desde sus
 * migraciones de creación, pero sin políticas: para un rol NOBYPASSRLS eso es
 * deny-all. Esta migración añade las 12 políticas (SELECT/INSERT/UPDATE/DELETE
 * por tabla) usando `public.current_tenant_id()`, que falla cerrado si falta el
 * contexto o el UUID es inválido.
 *
 * `down()` retira solo las políticas: deja `ENABLE`/`FORCE` intactas para
 * conservar el estado previo (deny-all sin políticas). No desactiva RLS.
 *
 * Crear este archivo no autoriza ejecutarlo: requiere el `APROBADO` literal
 * separado del propietario (`APROBADO` #2) y solo en Sail local.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('
            ALTER TABLE invoices ENABLE ROW LEVEL SECURITY;
            ALTER TABLE invoices FORCE ROW LEVEL SECURITY;

            CREATE POLICY "invoices_tenant_isolation_select"
                ON invoices FOR SELECT
                USING (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoices_tenant_isolation_insert"
                ON invoices FOR INSERT
                WITH CHECK (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoices_tenant_isolation_update"
                ON invoices FOR UPDATE
                USING (tenant_id = public.current_tenant_id())
                WITH CHECK (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoices_tenant_isolation_delete"
                ON invoices FOR DELETE
                USING (tenant_id = public.current_tenant_id());

            ALTER TABLE invoice_items ENABLE ROW LEVEL SECURITY;
            ALTER TABLE invoice_items FORCE ROW LEVEL SECURITY;

            CREATE POLICY "invoice_items_tenant_isolation_select"
                ON invoice_items FOR SELECT
                USING (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoice_items_tenant_isolation_insert"
                ON invoice_items FOR INSERT
                WITH CHECK (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoice_items_tenant_isolation_update"
                ON invoice_items FOR UPDATE
                USING (tenant_id = public.current_tenant_id())
                WITH CHECK (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoice_items_tenant_isolation_delete"
                ON invoice_items FOR DELETE
                USING (tenant_id = public.current_tenant_id());

            ALTER TABLE invoice_payments ENABLE ROW LEVEL SECURITY;
            ALTER TABLE invoice_payments FORCE ROW LEVEL SECURITY;

            CREATE POLICY "invoice_payments_tenant_isolation_select"
                ON invoice_payments FOR SELECT
                USING (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoice_payments_tenant_isolation_insert"
                ON invoice_payments FOR INSERT
                WITH CHECK (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoice_payments_tenant_isolation_update"
                ON invoice_payments FOR UPDATE
                USING (tenant_id = public.current_tenant_id())
                WITH CHECK (tenant_id = public.current_tenant_id());

            CREATE POLICY "invoice_payments_tenant_isolation_delete"
                ON invoice_payments FOR DELETE
                USING (tenant_id = public.current_tenant_id());
        ');
    }

    public function down(): void
    {
        DB::unprepared('
            DROP POLICY IF EXISTS "invoices_tenant_isolation_select" ON invoices;
            DROP POLICY IF EXISTS "invoices_tenant_isolation_insert" ON invoices;
            DROP POLICY IF EXISTS "invoices_tenant_isolation_update" ON invoices;
            DROP POLICY IF EXISTS "invoices_tenant_isolation_delete" ON invoices;

            DROP POLICY IF EXISTS "invoice_items_tenant_isolation_select" ON invoice_items;
            DROP POLICY IF EXISTS "invoice_items_tenant_isolation_insert" ON invoice_items;
            DROP POLICY IF EXISTS "invoice_items_tenant_isolation_update" ON invoice_items;
            DROP POLICY IF EXISTS "invoice_items_tenant_isolation_delete" ON invoice_items;

            DROP POLICY IF EXISTS "invoice_payments_tenant_isolation_select" ON invoice_payments;
            DROP POLICY IF EXISTS "invoice_payments_tenant_isolation_insert" ON invoice_payments;
            DROP POLICY IF EXISTS "invoice_payments_tenant_isolation_update" ON invoice_payments;
            DROP POLICY IF EXISTS "invoice_payments_tenant_isolation_delete" ON invoice_payments;
        ');
    }
};
