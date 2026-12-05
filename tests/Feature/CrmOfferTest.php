<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmOffer;
use App\Models\CRM\CrmUser;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CrmOfferTest extends TestCase
{
    use RefreshDatabase;

    private string $testStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackVisitor::class);
        $this->testStoragePath = sys_get_temp_dir().'/sanad-offer-tests-'.bin2hex(random_bytes(8));
        $this->app->useStoragePath($this->testStoragePath);
        config(['filesystems.disks.public.root' => $this->testStoragePath.'/app/public']);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->testStoragePath);

        parent::tearDown();
    }

    public function test_users_only_see_their_own_offers_with_pagination(): void
    {
        $user = CrmUser::factory()->create();
        CrmOffer::factory()->for($user, 'crmUser')->count(17)->create();
        $otherOffer = CrmOffer::factory()->create(['name' => 'Private account offer']);

        $this->actingAs($user, 'crm')->getJson(route('crm.crm_offers.index'))
            ->assertJsonCount(15, 'data.items')
            ->assertJsonPath('data.pagination.total', 17)
            ->assertJsonMissing(['name' => $otherOffer->name]);
    }

    public function test_offer_forms_show_examples_dropify_and_permissions(): void
    {
        $user = CrmUser::factory()->create(['role' => 'admin']);

        $this->actingAs($user, 'crm')->get(route('crm.crm_offers.create'))
            ->assertSee(__('crm_offers.name_placeholder'))
            ->assertSee(__('crm_offers.ends_at_placeholder'))
            ->assertSee(__('crm_offers.description_placeholder'))
            ->assertSee('class="dropify"', false)
            ->assertSee('offer.jpg');

        $this->get(route('crm.users.create'))
            ->assertSee('value="crm_offers"', false)
            ->assertSee('value="crm_offers_create"', false)
            ->assertSee('value="crm_offers_edit"', false)
            ->assertSee('value="crm_offers_delete"', false);
    }

    public function test_offers_can_be_created_without_description_and_cannot_forge_owner(): void
    {
        $user = CrmUser::factory()->create(['permissions' => ['crm_offers_create']]);
        $other = CrmUser::factory()->create();

        $response = $this->actingAs($user, 'crm')->post(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'crm_user_id' => $other->id,
            'name' => 'Year-end offer',
            'ends_at' => '2026-12-31',
            'image' => UploadedFile::fake()->image('offer.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertJsonPath('code', 201)->assertJsonPath('data.offer.description', null);
        $offer = CrmOffer::query()->findOrFail($response->json('data.offer.id'));
        $this->assertDatabaseHas('crm_offers', ['id' => $offer->id, 'crm_user_id' => $user->id, 'name' => 'Year-end offer', 'description' => null]);
        Storage::disk('public')->assertExists($offer->image);
    }

    public function test_editing_can_clear_description_and_keep_the_existing_image(): void
    {
        $user = CrmUser::factory()->create(['permissions' => ['crm_offers_edit']]);
        $offer = CrmOffer::factory()->for($user, 'crmUser')->create(['description' => 'Old description']);
        Storage::disk('public')->put($offer->image, 'existing image');

        $this->actingAs($user, 'crm')->putJson(route('crm.crm_offers.update', $offer->id), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => 'Updated offer',
            'ends_at' => '2027-01-15',
            'description' => null,
        ])->assertJsonPath('data.offer.description', null)->assertJsonPath('data.offer.ends_at', '2027-01-15');

        $this->assertDatabaseHas('crm_offers', ['id' => $offer->id, 'name' => 'Updated offer', 'image' => $offer->image, 'description' => null]);
        Storage::disk('public')->assertExists($offer->image);
        $this->get(route('crm.crm_offers.edit', $offer->id))->assertSee('data-default-file=', false);
    }

    public function test_replacing_and_deleting_offer_cleans_up_its_images(): void
    {
        $user = CrmUser::factory()->create(['role' => 'admin', 'permissions' => []]);
        $offer = CrmOffer::factory()->for($user, 'crmUser')->create();
        $oldImage = $offer->image;
        Storage::disk('public')->put($oldImage, 'old image');

        $this->actingAs($user, 'crm')->post(route('crm.crm_offers.update', $offer->id), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            '_method' => 'PUT',
            'name' => 'Replacement image offer',
            'ends_at' => '2026-12-31',
            'image' => UploadedFile::fake()->image('replacement.png'),
        ], ['Accept' => 'application/json'])->assertOk();

        $newImage = $offer->fresh()->image;
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($newImage);

        $this->deleteJson(route('crm.crm_offers.destroy', $offer->id))->assertOk();
        $this->assertModelMissing($offer);
        Storage::disk('public')->assertMissing($newImage);
    }

    public function test_failed_creation_removes_uploaded_image(): void
    {
        $user = CrmUser::factory()->create();
        Exceptions::fake();
        CrmOffer::creating(function (): void {
            throw new RuntimeException('Cannot persist offer');
        });

        $this->actingAs($user, 'crm')->post(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => 'Failed offer',
            'ends_at' => '2026-12-31',
            'image' => UploadedFile::fake()->image('offer.png'),
        ], ['Accept' => 'application/json'])->assertInternalServerError();

        Exceptions::assertReported(RuntimeException::class);
        $this->assertDatabaseCount('crm_offers', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('crm/offers'));
    }

    public function test_failed_replacement_keeps_original_image_and_removes_new_upload(): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->for($user, 'crmUser')->create();
        Storage::disk('public')->put($offer->image, 'existing image');
        Exceptions::fake();
        CrmOffer::updating(function (): void {
            throw new RuntimeException('Cannot update offer');
        });

        $this->actingAs($user, 'crm')->post(route('crm.crm_offers.update', $offer->id), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            '_method' => 'PUT',
            'name' => 'Failed replacement',
            'ends_at' => '2026-12-31',
            'image' => UploadedFile::fake()->image('replacement.png'),
        ], ['Accept' => 'application/json'])->assertInternalServerError();

        Exceptions::assertReported(RuntimeException::class);
        $this->assertDatabaseHas('crm_offers', ['id' => $offer->id, 'image' => $offer->image, 'name' => $offer->name]);
        $this->assertSame([$offer->image], Storage::disk('public')->allFiles('crm/offers'));
    }

    /** @return array<string, array{0: array<int, string>, 1: string, 2: string}> */
    public static function forbiddenActions(): array
    {
        return [
            'no read access' => [[], 'GET', 'index'],
            'read cannot open create form' => [['crm_offers'], 'GET', 'create'],
            'read cannot create' => [['crm_offers'], 'POST', 'store'],
            'read cannot open edit form' => [['crm_offers'], 'GET', 'edit'],
            'read cannot update' => [['crm_offers'], 'PUT', 'update'],
            'read cannot delete' => [['crm_offers'], 'DELETE', 'destroy'],
            'create cannot update' => [['crm_offers_create'], 'PUT', 'update'],
            'edit cannot delete' => [['crm_offers_edit'], 'DELETE', 'destroy'],
            'delete cannot create' => [['crm_offers_delete'], 'POST', 'store'],
        ];
    }

    /** @param array<int, string> $permissions */
    #[DataProvider('forbiddenActions')]
    public function test_offer_actions_require_their_own_permission(array $permissions, string $method, string $action): void
    {
        $user = CrmUser::factory()->create(['permissions' => $permissions]);
        $offer = CrmOffer::factory()->for($user, 'crmUser')->create();
        $parameters = in_array($action, ['edit', 'update', 'destroy'], true) ? ['id' => $offer->id] : [];

        $this->actingAs($user, 'crm')->json($method, route('crm.crm_offers.'.$action, $parameters), [
            'name' => 'Forbidden edit', 'ends_at' => '2026-12-31',
        ])->assertForbidden();

        $this->assertDatabaseHas('crm_offers', ['id' => $offer->id, 'name' => $offer->name]);
        $this->assertDatabaseCount('crm_offers', 1);
    }

    public function test_other_accounts_offers_cannot_be_viewed_edited_or_deleted_even_by_crm_admins(): void
    {
        $user = CrmUser::factory()->create(['role' => 'admin']);
        $offer = CrmOffer::factory()->create();

        $this->actingAs($user, 'crm')->getJson(route('crm.crm_offers.show', $offer->id))->assertNotFound();
        $this->getJson(route('crm.crm_offers.edit', $offer->id))->assertNotFound();
        $this->putJson(route('crm.crm_offers.update', $offer->id), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00', 'name' => 'Tampered', 'ends_at' => '2026-12-31'])->assertNotFound();
        $this->deleteJson(route('crm.crm_offers.destroy', $offer->id))->assertNotFound();
        $this->assertDatabaseHas('crm_offers', ['id' => $offer->id, 'name' => $offer->name]);
    }

    public function test_required_fields_are_validated_before_persistence(): void
    {
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->postJson(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00', 'is_offer' => true])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'ends_at', 'image']);
        $this->assertDatabaseCount('crm_offers', 0);
    }

    public function test_invalid_date_description_and_non_image_files_are_rejected(): void
    {
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->post(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => 'Invalid offer',
            'ends_at' => '2026-02-30',
            'description' => ['invalid'],
            'image' => UploadedFile::fake()->create('offer.pdf', 1, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['ends_at', 'description', 'image']);
        $this->assertDatabaseCount('crm_offers', 0);
    }

    public function test_oversized_images_and_text_are_rejected(): void
    {
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->post(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => str_repeat('a', 256),
            'ends_at' => '2026-12-31',
            'description' => str_repeat('a', 5001),
            'image' => UploadedFile::fake()->image('offer.png')->size(4097),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['name', 'description', 'image']);
        $this->assertDatabaseCount('crm_offers', 0);
    }

    public function test_offer_text_is_escaped_in_list_and_details(): void
    {
        $user = CrmUser::factory()->create(['permissions' => ['crm_offers']]);
        $offer = CrmOffer::factory()->for($user, 'crmUser')->create([
            'name' => '<script>alert("name")</script>',
            'description' => '<script>alert("description")</script>',
        ]);

        $this->actingAs($user, 'crm')->get(route('crm.crm_offers.index'))
            ->assertSee($offer->name)->assertDontSee($offer->name, false);
        $this->get(route('crm.crm_offers.show', $offer->id))
            ->assertSee($offer->description)->assertDontSee($offer->description, false)
            ->assertDontSee('class="btn btn-sm btn-primary"', false);
    }

    public function test_offer_permissions_are_saved_from_user_management(): void
    {
        $admin = CrmUser::factory()->create(['role' => 'admin']);
        $agent = CrmUser::factory()->inTenant($admin)->create();

        $this->actingAs($admin, 'crm')->putJson(route('crm.users.update', $agent->id), [
            'name' => $agent->name,
            'email' => $agent->email,
            'is_active' => true,
            'permissions' => ['crm_offers', 'crm_offers_edit'],
        ])->assertJsonPath('data.user.permissions', ['crm_offers', 'crm_offers_edit']);
    }

    public function test_product_forms_and_list_show_the_product_name_offer_checkbox_and_type_filter(): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->offer()->for($user, 'crmUser')->create();

        $this->actingAs($user, 'crm')->get(route('crm.crm_offers.create'))
            ->assertSee('إضافة منتج')
            ->assertSee('تمييز كعرض')
            ->assertSee('id="offer-is-offer" name="is_offer"', false);
        $this->get(route('crm.crm_offers.edit', $offer))
            ->assertSee('تعديل المنتج')
            ->assertSee('checked', false);
        $this->get(route('crm.crm_offers.index', ['type' => 'offer']))
            ->assertSee('المنتجات')
            ->assertSee('id="crm-offers-type" name="type"', false)
            ->assertSee('value="offer" selected', false)
            ->assertSee($offer->name);
    }

    /** @return array<string, array{0: array<string, int>, 1: bool}> */
    public static function productOfferFlags(): array
    {
        return [
            'unchecked by default' => [[], false],
            'explicitly unchecked' => [['is_offer' => 0], false],
            'marked as offer' => [['is_offer' => 1], true],
        ];
    }

    #[DataProvider('productOfferFlags')]
    public function test_products_can_be_created_with_an_optional_offer_flag(array $flag, bool $expected): void
    {
        $user = CrmUser::factory()->create();

        $response = $this->actingAs($user, 'crm')->post(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => 'Annual plan',
            'ends_at' => '2027-12-31',
            'image' => UploadedFile::fake()->image('product.png'),
            ...$flag,
        ], ['Accept' => 'application/json']);

        $response->assertJsonPath('data.offer.is_offer', $expected);
        $this->assertDatabaseHas('crm_offers', [
            'id' => $response->json('data.offer.id'),
            'crm_user_id' => $user->id,
            'is_offer' => $expected,
        ]);
    }

    public function test_a_product_can_be_marked_as_an_offer_and_unmarked_without_replacing_its_image(): void
    {
        $user = CrmUser::factory()->create();
        $product = CrmOffer::factory()->for($user, 'crmUser')->create();
        Storage::disk('public')->put($product->image, 'existing image');
        $data = ['name' => $product->name, 'ends_at' => '2027-12-31'];

        $this->actingAs($user, 'crm')->putJson(route('crm.crm_offers.update', $product), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00', ...$data, 'is_offer' => true])
            ->assertJsonPath('data.offer.is_offer', true);
        $this->assertDatabaseHas('crm_offers', ['id' => $product->id, 'is_offer' => true, 'image' => $product->image]);

        $this->putJson(route('crm.crm_offers.update', $product), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00', ...$data, 'is_offer' => false])
            ->assertJsonPath('data.offer.is_offer', false);
        $this->assertDatabaseHas('crm_offers', ['id' => $product->id, 'is_offer' => false, 'image' => $product->image]);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_edits_that_do_not_send_the_offer_flag_preserve_the_existing_type(): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->offer()->for($user, 'crmUser')->create();

        $this->actingAs($user, 'crm')->putJson(route('crm.crm_offers.update', $offer), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => 'Updated product', 'ends_at' => '2027-12-31',
        ])->assertJsonPath('data.offer.is_offer', true);

        $this->assertDatabaseHas('crm_offers', ['id' => $offer->id, 'is_offer' => true]);
    }

    /** @return array<string, array{0: ?string, 1: int}> */
    public static function productTypeFilters(): array
    {
        return ['all' => [null, 3], 'products' => ['product', 1], 'offers' => ['offer', 2]];
    }

    #[DataProvider('productTypeFilters')]
    public function test_type_filter_only_returns_matching_records_from_the_current_account(?string $type, int $expectedTotal): void
    {
        $user = CrmUser::factory()->create();
        CrmOffer::factory()->for($user, 'crmUser')->create();
        CrmOffer::factory()->offer()->for($user, 'crmUser')->count(2)->create();
        CrmOffer::factory()->create(['name' => 'Other account product']);
        CrmOffer::factory()->offer()->create(['name' => 'Other account offer']);

        $response = $this->actingAs($user, 'crm')->getJson(route('crm.crm_offers.index', ['type' => $type]));

        $response->assertJsonPath('data.pagination.total', $expectedTotal)
            ->assertJsonCount($expectedTotal, 'data.items')
            ->assertJsonMissing(['name' => 'Other account product'])
            ->assertJsonMissing(['name' => 'Other account offer']);
        if ($type !== null) {
            foreach ($response->json('data.items') as $item) {
                $this->assertSame($type === 'offer', $item['is_offer']);
            }
        }
    }

    public function test_type_filter_is_preserved_when_paginating(): void
    {
        $user = CrmUser::factory()->create();
        CrmOffer::factory()->offer()->for($user, 'crmUser')->count(17)->create();
        CrmOffer::factory()->for($user, 'crmUser')->count(2)->create();

        $this->actingAs($user, 'crm')->getJson(route('crm.crm_offers.index', ['type' => 'offer', 'page' => 2]))
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.pagination.total', 17);
        $this->get(route('crm.crm_offers.index', ['type' => 'offer']))->assertSee('type=offer', false);
    }

    public function test_invalid_product_type_and_offer_flag_are_rejected(): void
    {
        $user = CrmUser::factory()->create();
        $product = CrmOffer::factory()->for($user, 'crmUser')->create();

        $this->actingAs($user, 'crm')->getJson(route('crm.crm_offers.index', ['type' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors(['type']);
        $this->putJson(route('crm.crm_offers.update', $product), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => $product->name, 'ends_at' => '2027-12-31', 'is_offer' => 'invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors(['is_offer']);
        $this->assertDatabaseHas('crm_offers', ['id' => $product->id, 'is_offer' => false]);
    }

    public function test_migration_keeps_existing_records_as_offers_and_new_records_default_to_products(): void
    {
        $user = CrmUser::factory()->create();
        $existing = CrmOffer::factory()->for($user, 'crmUser')->create();
        $migration = require database_path('migrations/2026_12_05_171530_add_is_offer_to_crm_offers_table.php');

        $migration->down();
        $migration->up();

        $this->assertTrue($existing->fresh()->is_offer);
        $product = CrmOffer::factory()->for($user, 'crmUser')->create();
        $this->assertFalse($product->is_offer);
    }

    public function test_a_product_can_be_created_without_an_end_date_and_viewed(): void
    {
        $user = CrmUser::factory()->create();

        $response = $this->actingAs($user, 'crm')->post(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => 'Product without expiry',
            'is_offer' => false,
            'image' => UploadedFile::fake()->image('product.png'),
        ], ['Accept' => 'application/json']);

        $response->assertJsonPath('code', 201)->assertJsonPath('data.offer.ends_at', null);
        $id = $response->json('data.offer.id');
        $this->assertDatabaseHas('crm_offers', ['id' => $id, 'ends_at' => null, 'is_offer' => false]);
        $this->get(route('crm.crm_offers.index'))->assertSee('badge bg-primary', false);
        $this->getJson(route('crm.crm_offers.index'))->assertJsonPath('data.items.0.ends_at', null);
        $this->get(route('crm.crm_offers.show', $id))->assertOk();
    }

    public function test_end_date_visibility_matches_the_type_on_create_and_edit(): void
    {
        $user = CrmUser::factory()->create();
        $product = CrmOffer::factory()->for($user, 'crmUser')->create();
        $offer = CrmOffer::factory()->offer()->for($user, 'crmUser')->create();

        $this->actingAs($user, 'crm')->get(route('crm.crm_offers.create'))
            ->assertSee('id="offer-ends-at-field"  hidden', false);
        $this->get(route('crm.crm_offers.edit', $product))
            ->assertSee('id="offer-ends-at-field"  hidden', false);
        $this->get(route('crm.crm_offers.edit', $offer))
            ->assertDontSee('id="offer-ends-at-field"  hidden', false);
        $this->get(route('crm.crm_offers.index'))->assertSee('badge bg-warning', false);
    }

    public function test_an_offer_requires_a_date_and_can_be_changed_to_a_product_without_one(): void
    {
        $user = CrmUser::factory()->create();
        $offer = CrmOffer::factory()->offer()->for($user, 'crmUser')->create();

        $this->actingAs($user, 'crm')->putJson(route('crm.crm_offers.update', $offer), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => $offer->name, 'is_offer' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['ends_at']);
        $this->putJson(route('crm.crm_offers.update', $offer), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => $offer->name,
        ])->assertUnprocessable()->assertJsonValidationErrors(['ends_at']);
        $this->putJson(route('crm.crm_offers.update', $offer), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'name' => $offer->name, 'is_offer' => false,
        ])->assertJsonPath('data.offer.ends_at', null)->assertJsonPath('data.offer.is_offer', false);
        $this->assertDatabaseHas('crm_offers', ['id' => $offer->id, 'ends_at' => null, 'is_offer' => false]);
    }

    public function test_expired_and_unauthenticated_accounts_cannot_manage_offers(): void
    {
        $this->get(route('crm.crm_offers.index'))->assertRedirect(route('crm.login'));
        $this->postJson(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00'])->assertUnauthorized();
        $user = CrmUser::factory()->expired()->create();

        $this->actingAs($user, 'crm')->postJson(route('crm.crm_offers.store'), ['price' => '100.00', 'discount_type' => 'percentage', 'discount_value' => '10.00'])->assertPaymentRequired();
        $this->assertDatabaseCount('crm_offers', 0);
    }
}
