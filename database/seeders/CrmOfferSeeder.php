<?php

namespace Database\Seeders;

use App\Models\CRM\CrmOffer;
use App\Models\CRM\CrmUser;
use Illuminate\Database\Seeder;

class CrmOfferSeeder extends Seeder
{
    public function run(): void
    {
        $user = CrmUser::query()->where('role', 'admin')->first();

        if ($user === null) {
            return;
        }

        CrmOffer::factory()->offer()->for($user, 'crmUser')->count(3)->create();
    }
}
