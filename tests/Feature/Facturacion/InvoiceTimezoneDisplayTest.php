<?php

declare(strict_types=1);

namespace Tests\Feature\Facturacion;

use App\Filament\Resources\InvoiceResource\Pages\EditInvoice;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Facturacion\Models\Invoice;
use App\Services\TenantManager;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class InvoiceTimezoneDisplayTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Contact $contact;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->tenant = Tenant::factory()->create([
            'settings' => ['timezone' => 'America/Bogota'],
            'onboarding_completed' => true,
        ]);

        $user = User::factory()->for($this->tenant)->create();
        $this->contact = Contact::factory()->for($this->tenant)->client()->create();

        $this->actingAs($user);
        app(TenantManager::class)->setTenantContext($this->tenant->id);
        Filament::setCurrentPanel(app('filament')->getPanel('admin'));
        Filament::setTenant($this->tenant);

        $this->invoice = Invoice::create([
            'tenant_id' => $this->tenant->id,
            'contact_id' => $this->contact->id,
            'document_type' => 'invoice',
            'prefix' => 'FV',
            'sequence' => 1,
            'document_number' => 'FV-000001',
            'status' => 'issued',
            'issued_at' => Carbon::parse('2026-11-21 01:15:27', 'UTC'),
            'subtotal' => 60000,
            'grand_total' => 60000,
        ]);
    }

    public function test_new_invoice_captures_tenant_timezone_and_formats_utc_instant_locally(): void
    {
        $this->assertSame('America/Bogota', $this->invoice->issued_timezone);
        $this->assertSame(
            '20/11/2026 20:15:27',
            $this->invoice->issuedAtInTimezone()?->format('d/m/Y H:i:s'),
        );
    }

    public function test_draft_does_not_capture_timezone_until_it_is_issued(): void
    {
        $draft = Invoice::create([
            'tenant_id' => $this->tenant->id,
            'contact_id' => $this->contact->id,
            'document_type' => 'invoice',
            'prefix' => 'FV',
            'sequence' => 2,
            'document_number' => 'FV-000002',
            'status' => 'draft',
            'issued_at' => Carbon::parse('2026-11-21 01:15:27', 'UTC'),
            'subtotal' => 60000,
            'grand_total' => 60000,
        ]);

        $this->assertNull($draft->issued_timezone);

        $draft->update(['status' => 'issued']);

        $this->assertSame('America/Bogota', $draft->fresh()->issued_timezone);
    }

    public function test_invoice_pdf_renders_issue_date_in_the_snapshotted_timezone(): void
    {
        $html = view('facturacion.invoice-pdf', [
            'invoice' => $this->invoice->load(['items', 'contact', 'workOrder']),
            'tenant' => $this->tenant,
        ])->render();

        $this->assertStringContainsString('Fecha: 20/11/2026', $html);
    }

    public function test_filament_edit_form_displays_the_snapshotted_tenant_timezone(): void
    {
        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        auth()->user()->assignRole('owner');

        $component = Livewire::test(EditInvoice::class, ['record' => $this->invoice->getKey()])
            ->assertSuccessful();

        $this->assertSame(
            'America/Bogota',
            $component->instance()->form->getComponent('issued_at')->getTimezone(),
        );

        $component
            ->set('data.issued_at', '2026-11-20 20:15:27')
            ->call('save');

        $storedInstant = $this->invoice->fresh()->issued_at?->copy()->utc();

        $this->assertSame('2026-11-21 01:15:27', $storedInstant?->format('Y-m-d H:i:s'));
    }

    public function test_changing_tenant_timezone_does_not_change_an_existing_invoice_timezone(): void
    {
        $this->tenant->update([
            'settings' => ['timezone' => 'America/New_York'],
        ]);

        $this->invoice->refresh();

        $this->assertSame('America/Bogota', $this->invoice->issued_timezone);
        $this->assertSame(
            '20/11/2026 20:15:27',
            $this->invoice->issuedAtInTimezone()?->format('d/m/Y H:i:s'),
        );
    }

    public function test_invoice_timezone_cannot_be_overridden_through_mass_assignment(): void
    {
        $this->invoice->fill(['issued_timezone' => 'Asia/Tokyo']);

        $this->assertSame('America/Bogota', $this->invoice->issued_timezone);
    }

    public function test_missing_or_invalid_tenant_timezone_falls_back_to_utc(): void
    {
        $tenantWithoutTimezone = Tenant::factory()->create(['settings' => []]);

        $this->assertSame('UTC', $tenantWithoutTimezone->timezone());
        $this->assertSame('UTC', Tenant::resolveTimezone('Invalid/Timezone'));
        $this->assertFalse(Tenant::isValidTimezone('Invalid/Timezone'));
        $this->assertTrue(Tenant::isValidTimezone('UTC'));
        $this->assertSame('UTC', Tenant::resolveTimezone('UTC'));
    }
}
