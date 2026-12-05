<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;

class CrmTeamMemberScheduleRequest extends MainRequest
{
    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'schedules' => __('crm_team_schedule'),
            'schedules.*.start_time' => __('crm_team_start_time'),
            'schedules.*.end_time' => __('crm_team_end_time'),
        ];
    }

    public function rules(): array
    {
        return [
            'schedules' => ['required', 'array'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
            'schedules.*.is_active' => ['boolean'],
        ];
    }
}
