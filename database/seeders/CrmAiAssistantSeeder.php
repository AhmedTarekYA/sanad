<?php

namespace Database\Seeders;

use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmUser;
use Illuminate\Database\Seeder;

class CrmAiAssistantSeeder extends Seeder
{
    public function run(): void
    {
        $user = CrmUser::query()->where('email', 'crm@test.com')->first();

        if ($user === null || CrmAiAssistant::query()->where('crm_user_id', $user->id)->exists()) {
            return;
        }

        CrmAiAssistant::factory()->for($user, 'crmUser')->create([
            'description' => "نشاط تجريبي لعرض المساعد الذكي. استبدل هذه المعلومات بوصف نشاطك الحقيقي.\n\nنقدم خدمات خدمة العملاء وإدارة المحادثات للشركات.\nمواعيد العمل: من الأحد إلى الخميس، من التاسعة صباحًا إلى الخامسة مساءً.\nللطلب: يترك العميل اسمه ووسيلة التواصل معه والخدمة المطلوبة.\nأسلوب الرد: العربية الواضحة والودودة، مع الرجوع للفريق عند عدم توفر إجابة مؤكدة.",
        ]);
    }
}
