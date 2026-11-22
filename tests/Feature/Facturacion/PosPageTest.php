<?php

declare(strict_types=1);

namespace Tests\Feature\Facturacion;

use App\Filament\Pages\PosPage;
use App\Models\Contact;
use App\Models\Item;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Caja\Models\CashMovement;
use App\Modules\Caja\Services\CashMovementService;
use App\Modules\Facturacion\Models\Invoice;
use App\Services\TenantManager;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosPageTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->for($this->tenant)->create();

        $this->actingAs($this->user);
        app(TenantManager::class)->setTenantContext($this->tenant->id);
        Filament::setCurrentPanel(app('filament')->getPanel('admin'));
        Filament::setTenant($this->tenant);
    }

    public function test_pos_page_renders(): void
    {
        Livewire::test(PosPage::class)
            ->assertStatus(200);
    }

    public function test_pos_page_shows_items_in_stock(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['stock' => 5, 'price' => 10000]);

        Livewire::test(PosPage::class)
            ->assertSee($item->name)
            ->assertSee('$10.000');
    }

    public function test_pos_page_hides_out_of_stock_items(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['stock' => 0]);

        Livewire::test(PosPage::class)
            ->assertDontSee($item->name);
    }

    public function test_pos_page_search_filters_items(): void
    {
        Item::factory()->product()->for($this->tenant)->create(['name' => 'Filtro de aceite', 'stock' => 10]);
        Item::factory()->product()->for($this->tenant)->create(['name' => 'Pastilla de freno', 'stock' => 10]);

        Livewire::test(PosPage::class)
            ->set('search', 'aceite')
            ->assertSee('Filtro de aceite')
            ->assertDontSee('Pastilla de freno');
    }

    public function test_pos_page_category_filter(): void
    {
        Item::factory()->spare()->for($this->tenant)->create(['name' => 'Filtro', 'stock' => 5]);
        Item::factory()->product()->for($this->tenant)->create(['name' => 'Aceite', 'stock' => 5]);

        Livewire::test(PosPage::class)
            ->set('selectedCategory', 'spare')
            ->assertSee('Filtro')
            ->assertDontSee('Aceite');
    }

    public function test_pos_page_add_item_to_cart(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 25000, 'stock' => 10]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->assertSet('cart', [
                [
                    'item_id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'price' => 25000.0,
                    'quantity' => 1,
                    'subtotal' => 25000.0,
                ],
            ]);
    }

    public function test_pos_page_add_item_increments_quantity(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 10000, 'stock' => 5]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->call('addItem', $item->id)
            ->assertSet('cart.0.quantity', 2)
            ->assertSet('cart.0.subtotal', 20000.0);
    }

    public function test_pos_page_remove_item_from_cart(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 10000, 'stock' => 5]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->call('removeItem', 0)
            ->assertSet('cart', []);
    }

    public function test_pos_page_update_quantity(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 10000, 'stock' => 5]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->call('updateQuantity', 0, 3)
            ->assertSet('cart.0.quantity', 3)
            ->assertSet('cart.0.subtotal', 30000.0);
    }

    public function test_pos_page_rejects_quantity_exceeding_stock(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 10000, 'stock' => 2]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->call('updateQuantity', 0, 5)
            ->assertSet('cart.0.quantity', 1);
    }

    public function test_pos_page_calculates_cart_subtotal(): void
    {
        $item1 = Item::factory()->product()->for($this->tenant)->create(['price' => 20000, 'stock' => 10]);
        $item2 = Item::factory()->spare()->for($this->tenant)->create(['price' => 30000, 'stock' => 10]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item1->id)
            ->call('addItem', $item2->id)
            ->assertSet('cartSubtotal', 50000.0);
    }

    public function test_pos_page_clear_cart(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 10000, 'stock' => 5]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->call('clearCart')
            ->assertSet('cart', []);
    }

    public function test_pos_page_set_payment_method(): void
    {
        Livewire::test(PosPage::class)
            ->call('setPaymentMethod', 'card')
            ->assertSet('paymentMethod', 'card');
    }

    public function test_pos_page_opens_payment_modal(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 10000, 'stock' => 5]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->call('openPayment')
            ->assertSet('showPaymentModal', true);
    }

    public function test_pos_page_cannot_open_payment_with_empty_cart(): void
    {
        Livewire::test(PosPage::class)
            ->call('openPayment')
            ->assertSet('showPaymentModal', false);
    }

    public function test_pos_page_calculates_change(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 25000, 'stock' => 10]);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->set('amountReceived', 30000)
            ->assertSet('change', 5000.0);
    }

    public function test_pos_page_checkout_creates_invoice(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 15000, 'stock' => 10]);
        CashMovementService::openShift($this->user, 100000);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->set('paymentMethod', 'cash')
            ->set('amountReceived', 15000)
            ->call('checkout')
            ->assertSet('cart', [])
            ->assertSet('showPaymentModal', false);

        $this->assertDatabaseHas('invoices', [
            'tenant_id' => $this->tenant->id,
            'document_type' => 'pos',
            'status' => 'paid',
            'grand_total' => 15000,
        ]);
    }

    public function test_pos_page_categories_property(): void
    {
        Item::factory()->spare()->for($this->tenant)->create(['stock' => 3]);
        Item::factory()->product()->for($this->tenant)->create(['stock' => 5]);

        $component = Livewire::test(PosPage::class);
        $categories = $component->get('categories');

        $this->assertIsArray($categories);
        $this->assertGreaterThanOrEqual(2, count($categories));

        $spareCat = collect($categories)->firstWhere('key', 'spare');
        $this->assertNotNull($spareCat);
        $this->assertEquals('Repuestos', $spareCat['label']);
        $this->assertEquals(1, $spareCat['total']);
    }

    public function test_pos_page_checkout_opens_ticket_modal(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 15000, 'stock' => 10]);
        CashMovementService::openShift($this->user, 100000);

        $component = Livewire::test(PosPage::class);
        $component
            ->call('addItem', $item->id)
            ->set('paymentMethod', 'cash')
            ->set('amountReceived', 15000)
            ->call('checkout');

        $invoice = Invoice::where('tenant_id', $this->tenant->id)->first();

        $component
            ->assertSet('showTicketModal', true)
            ->assertSet('lastInvoiceId', $invoice?->id);
    }

    public function test_pos_customer_search_finds_existing_client_by_document_and_hides_other_tenants(): void
    {
        $client = Contact::factory()->client()->for($this->tenant)->create([
            'name' => 'Cliente Demo',
            'document_type' => 'NIT',
            'document_number' => '900123456',
            'tax_id' => '901234567-8',
        ]);
        $otherTenant = Tenant::factory()->create();
        $foreignClient = Contact::factory()->client()->for($otherTenant)->create([
            'name' => 'Cliente Ajeno',
            'document_type' => 'NIT',
            'document_number' => '900123457',
        ]);

        Livewire::test(PosPage::class)
            ->set('clientSearch', '900123456')
            ->assertSee('Cliente Demo')
            ->assertDontSee('Cliente Ajeno')
            ->set('clientSearch', '901234567-8')
            ->assertSee('Cliente Demo')
            ->assertDontSee('Cliente Ajeno')
            ->call('selectClient', $client->id)
            ->assertSet('selectedContactId', $client->id);

        $this->assertNotSame($client->id, $foreignClient->id);
    }

    public function test_pos_checkout_associates_client_and_records_sale_in_open_cash_shift(): void
    {
        $client = Contact::factory()->client()->for($this->tenant)->create([
            'name' => 'Cliente POS',
            'document_type' => 'CC',
            'document_number' => '1020304050',
        ]);
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 25000, 'stock' => 10]);
        $shift = CashMovementService::openShift($this->user, 100000);

        Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->call('selectClient', $client->id)
            ->set('paymentMethod', 'cash')
            ->set('amountReceived', 25000)
            ->call('checkout');

        $invoice = Invoice::query()->where('document_type', 'pos')->sole();

        $this->assertSame($client->id, $invoice->contact_id);
        $this->assertDatabaseHas('cash_movements', [
            'shift_id' => $shift->id,
            'invoice_id' => $invoice->id,
            'type' => 'sale',
            'payment_method' => 'cash',
            'amount' => 25000,
        ]);
        $this->assertSame(125000.0, (float) $shift->fresh()->expected_cash);
    }

    public function test_pos_card_and_transfer_sales_do_not_increase_physical_cash_expected(): void
    {
        $shift = CashMovementService::openShift($this->user, 100000);

        foreach (['card', 'transfer'] as $method) {
            $item = Item::factory()->product()->for($this->tenant)->create(['price' => 10000, 'stock' => 10]);

            Livewire::test(PosPage::class)
                ->call('addItem', $item->id)
                ->set('paymentMethod', $method)
                ->call('checkout');
        }

        $this->assertSame(100000.0, (float) $shift->fresh()->expected_cash);
        $this->assertDatabaseCount('cash_movements', 3);
        $this->assertSame(20000.0, (float) CashMovement::query()->where('type', 'sale')->sum('amount'));
    }

    public function test_pos_checkout_rejects_a_contact_from_another_tenant(): void
    {
        $otherTenant = Tenant::factory()->create();
        $foreignClient = Contact::factory()->client()->for($otherTenant)->create();
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 15000, 'stock' => 10]);
        CashMovementService::openShift($this->user, 100000);

        $component = Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->set('selectedContactId', $foreignClient->id)
            ->set('amountReceived', 15000)
            ->call('checkout');

        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, CashMovement::query()->where('type', 'sale')->count());
        $this->assertCount(1, $component->get('cart'));
    }

    public function test_pos_checkout_without_an_open_shift_does_not_persist_a_paid_invoice(): void
    {
        $item = Item::factory()->product()->for($this->tenant)->create(['price' => 15000, 'stock' => 10]);

        $component = Livewire::test(PosPage::class)
            ->call('addItem', $item->id)
            ->set('amountReceived', 15000)
            ->call('checkout');

        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, CashMovement::query()->where('type', 'sale')->count());
        $this->assertCount(1, $component->get('cart'));
    }

    public function test_pos_page_close_ticket_modal(): void
    {
        Livewire::test(PosPage::class)
            ->set('showTicketModal', true)
            ->call('closeTicketModal')
            ->assertSet('showTicketModal', false);
    }
}
