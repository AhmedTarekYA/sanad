<?php

namespace Database\Factories\CRM;

use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmAiAssistant>
 */
class CrmAiAssistantFactory extends Factory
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
            'description' => fake()->paragraphs(3, true),
            'documents' => [],
        ];
    }
}
