<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventCustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_an_event_promotion_and_its_customers(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $product = Product::create([
            'name' => 'Kopi Susu',
            'buy_price' => 10000,
            'sell_price' => 18000,
            'stock' => 12,
            'unit' => 'gelas',
        ]);

        $this->get(route('events.index'))->assertOk()->assertSee('Belum ada event');
        $this->get(route('events.create'))->assertOk()->assertSee('Buat event');
        $this->post(route('events.store'), [
            'name' => 'Promo Akhir Tahun',
            'description' => 'Diskon menu kopi',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
            'status' => 'active',
            'promotions' => [[
                'product_id' => $product->id,
                'selected' => '1',
                'discount_type' => 'percentage',
                'discount_value' => '15.00',
            ]],
        ])->assertRedirect(route('events.index'));

        $event = Event::query()->firstOrFail();
        $this->get(route('events.edit', $event))->assertOk()->assertSee('Promo Akhir Tahun');
        $this->assertDatabaseHas('event_promotions', [
            'event_id' => $event->id,
            'product_id' => $product->id,
            'discount_type' => 'percentage',
            'discount_value' => '15.00',
        ]);

        $this->put(route('events.update', $event), [
            'name' => 'Promo Festival',
            'description' => 'Diskon menu kopi pilihan',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(8)->toDateString(),
            'status' => 'active',
            'promotions' => [[
                'product_id' => $product->id,
                'selected' => '1',
                'discount_type' => 'fixed',
                'discount_value' => '2000.00',
            ]],
        ])->assertRedirect(route('events.index'));
        $this->assertDatabaseHas('event_promotions', [
            'event_id' => $event->id,
            'product_id' => $product->id,
            'discount_type' => 'fixed',
            'discount_value' => '2000.00',
        ]);

        $customer = Customer::create([
            'store_id' => $owner->store_id,
            'event_id' => $event->id,
            'name' => 'Ayu',
            'phone' => '081234567890',
        ]);

        $this->assertSame($event->id, $customer->event_id);
        $this->assertSame($owner->store_id, $customer->store_id);
        $this->get(route('customers.edit', $customer))->assertOk()->assertSee('Ayu');
        $this->get(route('customers.index', ['event_id' => $event->id]))
            ->assertOk()
            ->assertSee('Ayu')
            ->assertSee('Promo Festival')
            ->assertSee('SIMKEU-APPS')
            ->assertDontSee('Daftarkan peserta');

        $this->put(route('customers.update', $customer), [
            'name' => 'Ayu Putri',
            'phone' => null,
        ])->assertRedirect(route('customers.index', ['event_id' => $event->id]));
        $this->assertSame('Ayu Putri', $customer->fresh()->name);

        $this->from(route('events.index'))
            ->delete(route('events.destroy', $event))
            ->assertRedirect(route('events.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('events', ['id' => $event->id]);

        $this->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index', ['event_id' => $event->id]));
        $this->delete(route('events.destroy', $event))->assertRedirect(route('events.index'));
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_activating_an_event_deactivates_the_other_event_in_the_same_store(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $first = $this->createEvent('Event Pertama', 'active');

        $this->post(route('events.store'), [
            'name' => 'Event Kedua',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
            'status' => 'active',
        ])->assertRedirect(route('events.index'));

        $this->assertSame('inactive', $first->fresh()->status);
        $this->assertSame(1, Event::query()->where('status', 'active')->count());
    }

    public function test_web_customer_registration_is_removed_and_expired_events_are_deactivated(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        $this->post('/customers', ['name' => 'Budi'])->assertStatus(405);
        $this->assertDatabaseMissing('customers', ['name' => 'Budi']);

        $expiredEvent = $this->createEvent('Event Lewat', 'active', today()->subDays(2), today()->subDay());
        $this->post('/customers', ['name' => 'Budi'])->assertStatus(405);
        $this->assertDatabaseMissing('customers', ['name' => 'Budi']);

        $this->artisan('events:deactivate-expired')->assertExitCode(0);
        $this->assertSame('inactive', $expiredEvent->fresh()->status);
        $this->patch(route('events.status', $expiredEvent), ['status' => 'active'])->assertSessionHas('error');
        $this->assertSame(0, Customer::query()->count());
    }

    public function test_event_rejects_invalid_dates_and_discount_values(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $product = Product::create([
            'name' => 'Espresso',
            'buy_price' => 8000,
            'sell_price' => 15000,
            'stock' => 6,
            'unit' => 'gelas',
        ]);

        $this->post(route('events.store'), [
            'name' => 'Tanggal Terbalik',
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->toDateString(),
            'status' => 'inactive',
        ])->assertSessionHasErrors('end_date');

        $this->post(route('events.store'), [
            'name' => 'Diskon Tidak Valid',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
            'status' => 'inactive',
            'promotions' => [[
                'product_id' => $product->id,
                'selected' => '1',
                'discount_type' => 'percentage',
                'discount_value' => '101',
            ]],
        ])->assertSessionHasErrors('promotions.0.discount_value');

        $this->post(route('events.store'), [
            'name' => 'Diskon Nominal Tidak Valid',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
            'status' => 'inactive',
            'promotions' => [[
                'product_id' => $product->id,
                'selected' => '1',
                'discount_type' => 'fixed',
                'discount_value' => '16000.00',
            ]],
        ])->assertSessionHasErrors('promotions.0.discount_value');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_events_and_promotions_are_limited_to_the_current_store(): void
    {
        $ownerA = User::factory()->create();
        $this->actingAs($ownerA);
        $eventA = $this->createEvent('Event Toko A', 'active');

        Auth::logout();
        $ownerB = User::factory()->create();
        $this->actingAs($ownerB);
        $productB = Product::create([
            'name' => 'Teh Toko B',
            'buy_price' => 5000,
            'sell_price' => 9000,
            'stock' => 8,
            'unit' => 'gelas',
        ]);
        $eventB = $this->createEvent('Event Toko B', 'active');

        Auth::logout();
        $this->actingAs($ownerA);
        $this->get(route('events.index'))->assertOk()->assertSee('Event Toko A')->assertDontSee('Event Toko B');
        $this->get(route('events.edit', $eventB))->assertNotFound();
        $this->post(route('events.store'), [
            'name' => 'Promo Salah Toko',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
            'status' => 'inactive',
            'promotions' => [[
                'product_id' => $productB->id,
                'selected' => '1',
                'discount_type' => 'fixed',
                'discount_value' => '1000.00',
            ]],
        ])->assertSessionHasErrors('promotions.0.product_id');

        $this->assertSame('active', $eventA->fresh()->status);
        $this->assertSame('active', $eventB->fresh()->status);
    }

    public function test_operator_registers_customers_through_mobile_api_without_event_management_access(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $event = $this->createEvent('Promo Kedai', 'active');
        $role = Role::create([
            'store_id' => $owner->store_id,
            'name' => 'Kasir Event',
            'permissions' => RolePermissions::starterEmployee(),
        ]);
        $operator = User::factory()->create([
            'store_id' => $owner->store_id,
            'role' => 'pegawai',
            'role_id' => $role->id,
        ]);

        Auth::logout();
        $this->actingAs($operator);
        $this->get(route('events.index'))->assertForbidden();
        $this->get(route('customers.index'))->assertOk();
        $this->post('/customers', ['name' => 'Rani'])->assertStatus(405);
        Sanctum::actingAs($operator);
        $this->postJson(route('api.customers.store'), ['name' => 'Rani'])
            ->assertCreated();

        $this->assertDatabaseHas('customers', [
            'name' => 'Rani',
            'event_id' => $event->id,
            'store_id' => $owner->store_id,
        ]);
    }

    public function test_events_and_customers_pages_support_search_and_filters(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $product = Product::create([
            'name' => 'Matcha Latte',
            'buy_price' => 12000,
            'sell_price' => 24000,
            'stock' => 10,
            'unit' => 'gelas',
        ]);

        $activeEvent = Event::create([
            'name' => 'Pekan Matcha',
            'description' => 'Diskon khusus minuman matcha',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(4)->toDateString(),
            'status' => 'active',
        ]);
        $activeEvent->promotions()->create([
            'product_id' => $product->id,
            'discount_type' => 'percentage',
            'discount_value' => 20,
        ]);

        Event::create([
            'name' => 'Arsip Lama',
            'description' => 'Agenda sebelumnya',
            'start_date' => today()->subDays(10)->toDateString(),
            'end_date' => today()->subDays(5)->toDateString(),
            'status' => 'inactive',
        ]);

        Customer::create([
            'event_id' => $activeEvent->id,
            'name' => 'Dewi Lestari',
            'phone' => '081900112233',
        ]);
        Customer::create([
            'event_id' => $activeEvent->id,
            'name' => 'Bagas Pratama',
            'phone' => '085577889900',
        ]);

        $this->get(route('events.index', ['q' => 'Matcha']))
            ->assertOk()
            ->assertSee('Pekan Matcha')
            ->assertDontSee('Arsip Lama');

        $this->get(route('events.index', ['q' => 'TidakAdaEvent']))
            ->assertOk()
            ->assertSee('Tidak ada event yang cocok');

        $this->get(route('customers.index', ['q' => '081900112233']))
            ->assertOk()
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Bagas Pratama');

        $this->get(route('customers.index', ['q' => 'TidakAdaPeserta']))
            ->assertOk()
            ->assertSee('Tidak ada peserta yang cocok');
    }

    private function createEvent(string $name, string $status, $startDate = null, $endDate = null): Event
    {
        return Event::create([
            'name' => $name,
            'start_date' => ($startDate ?? today())->toDateString(),
            'end_date' => ($endDate ?? today()->addDays(5))->toDateString(),
            'status' => $status,
        ]);
    }
}
