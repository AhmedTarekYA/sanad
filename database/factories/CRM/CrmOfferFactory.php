<?php

namespace Database\Factories\CRM;

use App\Models\CRM\CrmOffer;
use App\Models\CRM\CrmUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmOffer>
 */
class CrmOfferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'crm_user_id' => CrmUser::factory(),
            'name' => fake()->sentence(3),
            'ends_at' => now()->addMonth()->toDateString(),
            'description' => null,
            'is_offer' => false,
            'price' => '100.00',
            'image' => 'crm/offers/example.webp',
        ];
    }

    public function offer(): static
    {
        return $this->state(fn (array $attributes): array => ['is_offer' => true, 'discount_type' => 'percentage', 'discount_value' => '10.00']);
    }
}
