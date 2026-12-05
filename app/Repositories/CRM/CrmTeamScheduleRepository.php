<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmTeamMember;

class CrmTeamScheduleRepository
{
    /** @param array<int, array{day_of_week: int, start_time?: string, end_time?: string, is_active: bool|int}> $schedules */
    public function replaceForMember(CrmTeamMember $member, array $schedules): CrmTeamMember
    {
        $member->schedules()->update(['is_active' => false]);

        foreach ($schedules as $schedule) {
            if (! $schedule['is_active']) {
                continue;
            }

            $member->schedules()->updateOrCreate(
                ['day_of_week' => (int) $schedule['day_of_week']],
                [
                    'start_time' => $schedule['start_time'],
                    'end_time' => $schedule['end_time'],
                    'is_active' => true,
                ]
            );
        }

        return $member->refresh()->load('schedules');
    }
}
