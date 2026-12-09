<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\EventPromotion;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventMobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_event_promotions_and_customer_registration_work_through_the_api(): void
    {
        $store = Store::create(['name' => 'Event store']);
        $user = User::factory()->create([
            'store_id' => $store->id,
            'role' => 'admin',
        ]);
        Sanctum::actingAs($user);

        $product = Product::create([
            'name' => 'Kopi Susu',
            'buy_price' => 50,
            'sell_price' => 100,
            'stock' => 10,
            'unit' => 'gelas',
            'discount_rate' => 10,
            'tax_rate' => 10,
        ]);
        $user->products()->attach($product->id, ['stock' => 8]);

        $event = Event::create([
            'store_id' => $store->id,
            'name' => 'Promo Akhir Tahun',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
            'status' => 'active',
        ]);
        EventPromotion::create([
            'event_id' => $event->id,
            'product_id' => $product->id,
            'discount_type' => 'fixed',
            'discount_value' => 20,
        ]);

        $this->getJson(route('api.events.active'))
            ->assertOk()
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.promotions.0.discount_type', 'fixed');

        $this->getJson(route('api.pos.items'))
            ->assertOk()
            ->assertJsonPath('data.0.event_promotion.discount_value', '20.00');

        $participant = $this->postJson(route('api.customers.store'), [
            'name' => 'Ayu',
            'phone' => '081234567890',
        ])->assertCreated()
            ->assertJsonPath('data.event_id', $event->id)
            ->json('data');

        $this->postJson(route('api.pos.transaction'), [
            'payment_method' => 'tunai',
            'customer_id' => $participant['id'],
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'price' => 1,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.subtotal', '200.00')
            ->assertJsonPath('data.discount', '60.00')
            ->assertJsonPath('data.tax', '14.00')
            ->assertJsonPath('data.total', '154.00')
            ->assertJsonPath('data.customer_id', $participant['id']);

        $this->postJson(route('api.pos.transaction'), [
            'payment_method' => 'tunai',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 1,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.customer_id', null);

        $this->getJson(route('api.customers.index'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Ayu')
            ->assertJsonPath('data.0.event.name', 'Promo Akhir Tahun');
        $this->getJson(route('api.customers.index', ['event_id' => $event->id]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $participant['id']);

        $otherEvent = Event::create([
            'store_id' => $store->id,
            'name' => 'Event Lain',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
            'status' => 'inactive',
        ]);
        $otherParticipant = Customer::create([
            'store_id' => $store->id,
            'event_id' => $otherEvent->id,
            'name' => 'Budi',
        ]);
        $this->postJson(route('api.pos.transaction'), [
            'payment_method' => 'tunai',
            'customer_id' => $otherParticipant->id,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 1,
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('customer_id');

        $event->update(['status' => 'inactive']);
        $this->postJson(route('api.customers.store'), ['name' => 'Budi'])
            ->assertUnprocessable();
        $this->assertSame(2, Customer::query()->count());
        $this->assertSame(2, Sale::query()->count());
    }
}
