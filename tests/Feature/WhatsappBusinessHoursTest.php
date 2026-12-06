<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WhatsappBusinessHoursTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['Africa/Cairo'])]
    #[TestWith(['Asia/Riyadh'])]
    #[TestWith(['Asia/Dubai'])]
    public function test_selected_country_and_hours_are_saved_as_json(string $timezone): void
    {
        $user = CrmUser::factory()->create();
        $hours = ['sat' => ['enabled' => true, 'from' => '10:00', 'to' => '18:00']];

        $this->actingAs($user, 'crm')->putJson(route('crm.whatsapp_business_hours.update'), [
            'timezone' => $timezone,
            'business_hours_enabled' => true,
            'away_message_enabled' => true,
            'away_message' => 'سنرد خلال ساعات العمل',
            'hours' => $hours,
        ])->assertOk()->assertJsonPath('data.settings.timezone', $timezone)
            ->assertJsonPath('data.settings.hours.sat', $hours['sat']);

        $this->assertDatabaseHas('whatsapp_business_hours_settings', [
            'crm_user_id' => $user->id,
            'timezone' => $timezone,
            'business_hours_enabled' => true,
            'away_message_enabled' => true,
            'away_message' => 'سنرد خلال ساعات العمل',
        ]);
        $this->actingAs($user, 'crm')->get(route('crm.whatsapp_business_hours'))
            ->assertOk()->assertViewHas('businessHoursSettings', fn ($settings): bool => $settings->timezone === $timezone && $settings->hours['sat'] === $hours['sat']);
    }
}
