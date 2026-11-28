<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Filament\Resources\InvoiceResource\Pages\ListInvoices;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Facturacion\Models\Invoice;
use App\Policies\InvoicePolicy;
use App\Services\TenantManager;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class InvoiceBulkDeleteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('rolesWithoutInvoiceDeletePermission')]
    public function test_role_without_invoice_delete_permission_cannot_bulk_delete(string $role): void
    {
        $this->withoutVite();

        $tenant = Tenant::factory()->create([
            'onboarding_completed' => true,
            'is_active' => true,
        ]);

        app(TenantManager::class)->setTenantContext($tenant->id);
        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_superadmin' => false,
        ]);
        $user->assignRole($role);

        $contact = Contact::factory()->client()->create([
            'tenant_id' => $tenant->id,
        ]);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $tenant->id,
            'contact_id' => $contact->id,
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel(app('filament')->getPanel('admin'));
        Filament::setTenant($tenant);

        Livewire::test(ListInvoices::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$invoice])
            ->assertTableBulkActionHidden('delete');

        $invoiceAfterAttempt = Invoice::withTrashed()->findOrFail($invoice->id);

        $this->assertFalse(
            $invoiceAfterAttempt->trashed(),
            "The {$role} role must not soft-delete invoices through the bulk action."
        );
    }

    public function test_hidden_bulk_delete_action_cannot_be_mounted_directly(): void
    {
        $this->withoutVite();

        $tenant = Tenant::factory()->create([
            'onboarding_completed' => true,
            'is_active' => true,
        ]);

        app(TenantManager::class)->setTenantContext($tenant->id);
        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_superadmin' => false,
        ]);
        $user->assignRole('viewer');

        $contact = Contact::factory()->client()->create([
            'tenant_id' => $tenant->id,
        ]);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $tenant->id,
            'contact_id' => $contact->id,
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel(app('filament')->getPanel('admin'));
        Filament::setTenant($tenant);

        // The action is hidden in the UI. This mounts it anyway, simulating a
        // crafted Livewire call, and verifies Filament refuses to mount it.
        $component = Livewire::test(ListInvoices::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$invoice])
            ->mountTableBulkAction('delete', [$invoice]);

        $this->assertSame([], $component->instance()->mountedActions);
        $this->assertFalse(
            Invoice::withTrashed()->findOrFail($invoice->id)->trashed(),
            'A viewer must not soft-delete invoices even if the bulk action is mounted directly.',
        );
    }

    public function test_owner_can_bulk_delete_invoices(): void
    {
        $this->withoutVite();

        $tenant = Tenant::factory()->create([
            'onboarding_completed' => true,
            'is_active' => true,
        ]);

        app(TenantManager::class)->setTenantContext($tenant->id);
        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_superadmin' => false,
        ]);
        $user->assignRole('owner');

        $contact = Contact::factory()->client()->create([
            'tenant_id' => $tenant->id,
        ]);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $tenant->id,
            'contact_id' => $contact->id,
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel(app('filament')->getPanel('admin'));
        Filament::setTenant($tenant);

        Livewire::test(ListInvoices::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$invoice])
            ->assertTableBulkActionVisible('delete')
            ->callTableBulkAction('delete', [$invoice]);

        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);
    }

    #[DataProvider('invoiceDeleteRoleMatrix')]
    public function test_invoice_destructive_policy_matrix(string $role, bool $mayDelete): void
    {
        $tenant = Tenant::factory()->create();
        app(TenantManager::class)->setTenantContext($tenant->id);
        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_superadmin' => false,
        ]);
        $user->assignRole($role);

        $policy = new InvoicePolicy;
        $invoice = new Invoice;

        $this->assertSame($mayDelete, $policy->delete($user, $invoice));
        $this->assertSame($mayDelete, $policy->deleteAny($user));
        $this->assertFalse($policy->restore($user, $invoice));
        $this->assertFalse($policy->restoreAny($user));
        $this->assertFalse($policy->forceDelete($user, $invoice));
        $this->assertFalse($policy->forceDeleteAny($user));
    }

    public function test_only_superadmin_can_force_delete_invoices(): void
    {
        $superadmin = User::factory()->make([
            'is_superadmin' => true,
        ]);
        $policy = new InvoicePolicy;
        $invoice = new Invoice;

        $this->assertTrue($policy->forceDelete($superadmin, $invoice));
        $this->assertTrue($policy->forceDeleteAny($superadmin));
    }

    public static function invoiceDeleteRoleMatrix(): array
    {
        return [
            'owner' => ['owner', true],
            'admin' => ['admin', false],
            'editor' => ['editor', false],
            'viewer' => ['viewer', false],
        ];
    }

    public static function rolesWithoutInvoiceDeletePermission(): array
    {
        return [
            'admin' => ['admin'],
            'editor' => ['editor'],
            'viewer' => ['viewer'],
        ];
    }
}
