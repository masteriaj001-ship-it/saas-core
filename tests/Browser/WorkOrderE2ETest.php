<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Talleres\Models\ClientVehicle;
use App\Modules\Talleres\Models\ServiceCatalog;
use App\Modules\Talleres\Models\WorkOrder;
use App\Modules\Talleres\Models\WorkOrderItem;
use App\Services\TenantManager;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class WorkOrderE2ETest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_user_can_create_work_order_via_wizard(): void
    {
        $tenant = Tenant::factory()->create([
            'onboarding_completed' => true,
        ]);

        $user = $this->createAuthorizedTenantUser($tenant);

        ClientVehicle::factory()->for($tenant)->create([
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'plate' => 'ABC-123',
        ]);

        $this->browse(function (Browser $browser) use ($tenant, $user) {
            $browser->loginAs($user)
                ->visit('/admin/'.$tenant->slug.'/work-orders/create')
                ->waitForText('Recepción')
                ->type('textarea[wire\\:model="data.client_report"]', 'Mantenimiento preventivo')
                ->press('Siguiente')
                ->waitForText('Diagnóstico')
                ->type('input[wire\\:model="data.title"]', 'Mantenimiento preventivo')
                ->press('Siguiente')
                ->waitForText('Cierre')
                ->press('Crear')
                ->waitForLocation('/admin/'.$tenant->slug.'/work-orders', 10)
                ->assertSee('Mantenimiento preventivo');
        });
    }

    public function test_status_change_saves_successfully(): void
    {
        $tenant = Tenant::factory()->create([
            'onboarding_completed' => true,
        ]);

        $user = $this->createAuthorizedTenantUser($tenant);

        $clientVehicle = ClientVehicle::factory()->for($tenant)->create();

        $contact = Contact::factory()->for($tenant)->client()->create();

        $workOrder = WorkOrder::factory()->create([
            'tenant_id' => $tenant->id,
            'client_vehicle_id' => $clientVehicle->id,
            'contact_id' => $contact->id,
            'title' => 'Cambio de frenos',
            'status' => 'received',
        ]);

        $this->browse(function (Browser $browser) use ($tenant, $workOrder, $user) {
            $browser->loginAs($user)
                ->visit("/admin/{$tenant->slug}/work-orders/{$workOrder->id}/edit")
                ->assertInputValue('input[wire\\:model="data.title"]', 'Cambio de frenos')
                ->select('select[wire\\:model="data.status"]', 'diagnosing')
                ->press('Guardar cambios')
                ->waitForText('Guardado');
        });
    }

    public function test_repeater_shows_service_catalog_name(): void
    {
        $tenant = Tenant::factory()->create([
            'onboarding_completed' => true,
        ]);

        $user = $this->createAuthorizedTenantUser($tenant);

        $clientVehicle = ClientVehicle::factory()->for($tenant)->create();

        $contact = Contact::factory()->for($tenant)->client()->create();

        $workOrder = WorkOrder::factory()->create([
            'tenant_id' => $tenant->id,
            'client_vehicle_id' => $clientVehicle->id,
            'contact_id' => $contact->id,
            'title' => 'WO con servicio',
            'status' => 'received',
        ]);

        $serviceCatalog = ServiceCatalog::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cambio de aceite',
        ]);

        WorkOrderItem::factory()->create([
            'work_order_id' => $workOrder->id,
            'tenant_id' => $tenant->id,
            'type' => 'service',
            'item_id' => null,
            'service_catalog_id' => $serviceCatalog->id,
        ]);

        $this->browse(function (Browser $browser) use ($tenant, $workOrder, $user) {
            $browser->loginAs($user)
                ->visit("/admin/{$tenant->slug}/work-orders/{$workOrder->id}/edit")
                ->assertInputValue('input[wire\\:model="data.title"]', 'WO con servicio')
                ->assertSee('Cambio de aceite');
        });
    }

    private function createAuthorizedTenantUser(Tenant $tenant): User
    {
        app(TenantManager::class)->setTenantContext($tenant->id);
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->for($tenant)->create([
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
        ]);

        $user->assignRole('owner');

        return $user;
    }
}
