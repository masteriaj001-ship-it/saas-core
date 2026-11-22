<?php

declare(strict_types=1);

/**
 * Application-level tenant isolation for the invoice DeleteAction.
 *
 * Runs over the default `pgsql` connection: proves a tenant A user cannot
 * delete a tenant B invoice through Filament's DeleteAction. It covers the
 * table row action (the action is actually invoked) and the edit page that
 * hosts the second DeleteAction (the page is not reachable for a foreign
 * record). It does NOT prove that PostgreSQL RLS policies were applied.
 */

namespace Tests\Feature\Security;

use App\Filament\Resources\InvoiceResource\Pages\ListInvoices;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Facturacion\Models\Invoice;
use App\Services\TenantManager;
use Database\Seeders\RolePermissionSeeder;
use Filament\Actions\Exceptions\ActionNotResolvableException;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class InvoiceResourceDeleteActionTenantIsolationAppScopeTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    private User $userA;

    private Invoice $invoiceA;

    private Invoice $invoiceB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenantA = Tenant::factory()->create([
            'name' => 'Delete Action Tenant A',
            'onboarding_completed' => true,
            'is_active' => true,
        ]);
        $this->tenantB = Tenant::factory()->create([
            'name' => 'Delete Action Tenant B',
            'onboarding_completed' => true,
            'is_active' => true,
        ]);

        $this->userA = User::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'is_superadmin' => false,
        ]);

        $tenantManager = app(TenantManager::class);

        $tenantManager->setTenantContext($this->tenantA->id);
        $contactA = Contact::factory()->client()->create(['tenant_id' => $this->tenantA->id]);
        $this->invoiceA = Invoice::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'contact_id' => $contactA->id,
        ]);

        $tenantManager->setTenantContext($this->tenantB->id);
        $contactB = Contact::factory()->client()->create(['tenant_id' => $this->tenantB->id]);
        $this->invoiceB = Invoice::factory()->create([
            'tenant_id' => $this->tenantB->id,
            'contact_id' => $contactB->id,
        ]);
        $tenantManager->setTenantContext($this->tenantA->id);

        $this->actingAs($this->userA);
        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->userA->assignRole('owner');

        Filament::setCurrentPanel(app('filament')->getPanel('admin'));
        Filament::setTenant($this->tenantA);
    }

    public function test_owner_can_delete_own_tenant_invoice_through_table_action(): void
    {
        Livewire::test(ListInvoices::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$this->invoiceA])
            ->callAction(TestAction::make('delete')->table($this->invoiceA))
            ->assertNotified();

        $deleted = Invoice::withTrashed()->find($this->invoiceA->id);

        $this->assertNotNull($deleted);
        $this->assertTrue($deleted->trashed(), 'Control positivo: la factura propia debe quedar borrada.');
    }

    public function test_foreign_tenant_invoice_cannot_be_deleted_through_table_action(): void
    {
        Livewire::test(ListInvoices::class)
            ->assertSuccessful()
            ->assertCanNotSeeTableRecords([$this->invoiceB]);

        $thrown = null;

        try {
            Livewire::test(ListInvoices::class)
                ->callAction(TestAction::make('delete')->table($this->invoiceB));
        } catch (ActionNotResolvableException $exception) {
            $thrown = $exception;
        }

        $this->assertNotNull($thrown, 'El intento de borrar la factura de otro tenant debe ser rechazado.');
        $this->assertStringContainsString(
            'no longer exists',
            $thrown->getMessage(),
            'El rechazo debe producirse al resolver el registro, antes de ejecutar el borrado.'
        );
        $this->assertForeignInvoiceIsIntact();
    }

    public function test_foreign_tenant_invoice_edit_page_is_not_reachable(): void
    {
        $this->get("/admin/{$this->tenantA->slug}/invoices/{$this->invoiceB->getKey()}/edit")
            ->assertNotFound();

        $this->assertForeignInvoiceIsIntact();
    }

    public function test_own_tenant_invoice_edit_page_remains_reachable(): void
    {
        $this->get("/admin/{$this->tenantA->slug}/invoices/{$this->invoiceA->getKey()}/edit")
            ->assertOk()
            ->assertSee('delete');
    }

    public function test_model_query_is_scoped_to_current_tenant(): void
    {
        $this->assertNull(Invoice::find($this->invoiceB->id));
        $this->assertNotNull(Invoice::find($this->invoiceA->id));
    }

    public function test_bulk_delete_removes_own_tenant_invoice_and_spares_foreign_one(): void
    {
        Livewire::test(ListInvoices::class)
            ->assertSuccessful()
            ->callTableBulkAction('delete', [$this->invoiceA, $this->invoiceB])
            ->assertNotified();

        $own = Invoice::withTrashed()->find($this->invoiceA->id);

        $this->assertNotNull($own);
        $this->assertTrue($own->trashed(), 'Control positivo: el borrado masivo debe alcanzar la factura propia.');
        $this->assertForeignInvoiceIsIntact();
    }

    public function test_bulk_delete_with_only_a_foreign_tenant_key_deletes_nothing(): void
    {
        Livewire::test(ListInvoices::class)
            ->assertSuccessful()
            ->callTableBulkAction('delete', [$this->invoiceB->getKey()]);

        $this->assertForeignInvoiceIsIntact();

        $trashedFromTenantB = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $this->tenantB->id)
            ->whereNotNull('deleted_at')
            ->count();

        $this->assertSame(0, $trashedFromTenantB, 'Ninguna factura del tenant B debe quedar borrada.');
    }

    private function assertForeignInvoiceIsIntact(): void
    {
        $foreign = Invoice::withoutGlobalScopes()->find($this->invoiceB->id);

        $this->assertNotNull($foreign, 'La factura del tenant B debe seguir existiendo.');
        $this->assertNull($foreign->deleted_at, 'La factura del tenant B no debe quedar borrada.');
    }
}
