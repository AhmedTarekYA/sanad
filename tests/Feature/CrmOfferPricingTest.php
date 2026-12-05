<?php

namespace Tests\Feature;

use App\Models\CRM\CrmOffer;
use App\Models\CRM\CrmUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CrmOfferPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_catalog_excludes_expired_and_undated_offers_and_preserves_prices_and_tenant_scope(): void
    {
        $this->travelTo(now()->setTime(23, 59, 0));
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $product = CrmOffer::factory()->for($owner, 'crmUser')->create(['price' => '150.00', 'is_offer' => false]);
        $active = CrmOffer::factory()->for($owner, 'crmUser')->create([
            'price' => '100', 'is_offer' => true, 'discount_type' => 'percentage',
            'discount_value' => '20', 'ends_at' => today(),
        ]);
        CrmOffer::factory()->for($owner, 'crmUser')->create(['is_offer' => true, 'ends_at' => today()->subDay()]);
        CrmOffer::factory()->for($owner, 'crmUser')->create(['is_offer' => true, 'ends_at' => null]);
        CrmOffer::factory()->create(['is_offer' => false]);
        $this->actingAs($member, 'crm')->getJson(route('crm.crm_offers.index', ['available_only' => 1]))
            ->assertOk()->assertJsonCount(2, 'data.items')->assertJsonPath('data.items.0.id', $active->id)
            ->assertJsonPath('data.items.0.final_price', '80.00')->assertJsonPath('data.items.0.has_active_discount', true)
            ->assertJsonPath('data.items.1.id', $product->id)->assertJsonPath('data.items.1.price', '150.00');
        $this->getJson(route('crm.crm_offers.index'))->assertOk()->assertJsonCount(4, 'data.items');
        $this->travel(2)->minutes();
        $this->getJson(route('crm.crm_offers.index', ['available_only' => 1]))
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $product->id);
    }

    #[TestWith(['percentage', '12.50', '87.50'])]
    #[TestWith(['fixed', '12.51', '87.49'])]
    #[TestWith(['percentage', '100', '0.00'])]
    #[TestWith(['fixed', '100', '0.00'])]
    public function test_create_stores_price_and_discount_and_returns_final_price(string $type, string $value, string $expected): void
    {
        Storage::fake('public');
        $user = CrmUser::factory()->create();

        $response = $this->actingAs($user, 'crm')->postJson(route('crm.crm_offers.store'), [
            'name' => 'Product', 'price' => '100', 'is_offer' => true, 'discount_type' => $type,
            'discount_value' => $value, 'ends_at' => now()->addMonth()->toDateString(),
            'image' => UploadedFile::fake()->image('product.png'),
        ])->assertOk()->assertJsonPath('data.offer.price', '100.00')->assertJsonPath('data.offer.final_price', $expected);

        $this->assertDatabaseHas('crm_offers', ['id' => $response->json('data.offer.id'), 'crm_user_id' => $user->id, 'price' => 100, 'discount_type' => $type]);
    }

    #[TestWith(['price', null])]
    #[TestWith(['price', '-1'])]
    #[TestWith(['price', '12.345'])]
    #[TestWith(['discount_type', null])]
    #[TestWith(['discount_type', 'other'])]
    #[TestWith(['discount_value', null])]
    #[TestWith(['discount_value', 0])]
    #[TestWith(['discount_value', 101])]
    #[TestWith(['ends_at', null])]
    public function test_invalid_prices_and_offer_values_are_rejected(string $field, mixed $value): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->for($user, 'crmUser')->create();
        $data = ['name' => 'Product', 'price' => '100', 'is_offer' => true, 'discount_type' => 'percentage', 'discount_value' => '10', 'ends_at' => now()->addMonth()->toDateString()];

        $this->actingAs($user, 'crm')->putJson(route('crm.crm_offers.update', $offer), [...$data, $field => $value])
            ->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertFalse($offer->fresh()->is_offer);
    }

    public function test_fixed_discount_cannot_exceed_price(): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->for($user, 'crmUser')->create();

        $this->actingAs($user, 'crm')->putJson(route('crm.crm_offers.update', $offer), [
            'name' => 'Product', 'price' => '50.25', 'is_offer' => true, 'discount_type' => 'fixed',
            'discount_value' => '50.26', 'ends_at' => now()->addMonth()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('discount_value');

        $this->assertFalse($offer->fresh()->is_offer);
    }

    public function test_removing_offer_clears_discount_and_restores_regular_price(): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->offer()->for($user, 'crmUser')->create();

        $this->actingAs($user, 'crm')->putJson(route('crm.crm_offers.update', $offer), [
            'name' => 'Product', 'price' => '125.99', 'is_offer' => false,
            'discount_type' => 'percentage', 'discount_value' => 99,
        ])->assertOk()->assertJsonPath('data.offer.final_price', '125.99')->assertJsonPath('data.offer.discount_type', null)
            ->assertJsonPath('data.offer.discount_value', null)->assertJsonPath('data.offer.ends_at', null);
    }

    public function test_omitted_discount_fields_preserve_existing_discount_on_update(): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->offer()->for($user, 'crmUser')->create();

        $this->actingAs($user, 'crm')->putJson(route('crm.crm_offers.update', $offer), [
            'name' => 'Product', 'price' => '200', 'ends_at' => now()->addMonth()->toDateString(),
        ])->assertOk()->assertJsonPath('data.offer.discount_type', 'percentage')
            ->assertJsonPath('data.offer.discount_value', '10.00')->assertJsonPath('data.offer.final_price', '180.00');
    }

    public function test_discount_expires_after_the_end_date_and_money_rounds_to_cents(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->startOfDay());
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->offer()->for($user, 'crmUser')->create(['price' => '0.05', 'discount_value' => '10', 'ends_at' => '2026-12-10']);
        $this->assertSame('0.04', $offer->final_price);
        $this->travelTo(now()->addDay()->startOfDay());

        $this->actingAs($user, 'crm')->getJson(route('crm.crm_offers.show', $offer))
            ->assertOk()->assertJsonPath('data.offer.has_active_discount', false)->assertJsonPath('data.offer.final_price', '0.05');
    }

    public function test_existing_products_with_unknown_price_remain_readable(): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->for($user, 'crmUser')->create(['price' => null]);

        $this->actingAs($user, 'crm')->getJson(route('crm.crm_offers.show', $offer))
            ->assertOk()->assertJsonPath('data.offer.price', null)->assertJsonPath('data.offer.final_price', null);
        $this->get(route('crm.crm_offers.edit', $offer))->assertSee('id="offer-price"', false);
    }
}
