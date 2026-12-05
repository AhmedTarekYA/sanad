<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;

class CrmTeamMemberScheduleRequest extends MainRequest
{
    /** @return array<string, string> */
    public function attributes(): array
    {
        $attributes = [
            'schedules' => __('crm_team_schedule'),
            'schedules.*.start_time' => __('crm_team_start_time'),
            'schedules.*.end_time' => __('crm_team_end_time'),
            'schedules.*.day_of_week' => __('crm_team_schedule_day'),
            'schedules.*.is_active' => __('is_active'),
        ];
        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        $schedules = $this->input('schedules', []);

        foreach (is_array($schedules) ? $schedules : [] as $index => $schedule) {
            $day = is_array($schedule) ? ($schedule['day_of_week'] ?? null) : null;
            if (! is_numeric($day) || ! isset($days[(int) $day])) {
                continue;
            }

            $dayName = __('crm_team_day_'.$days[(int) $day]);
            $attributes["schedules.$index.start_time"] = __('crm_team_schedule_start_for_day', ['day' => $dayName]);
            $attributes["schedules.$index.end_time"] = __('crm_team_schedule_end_for_day', ['day' => $dayName]);
        }

        return $attributes;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'schedules.present' => __('crm_team_schedule_payload_error'),
            'schedules.array' => __('crm_team_schedule_payload_error'),
            'schedules.max' => __('crm_team_schedule_payload_error'),
            'schedules.*.array' => __('crm_team_schedule_payload_error'),
            'schedules.*.day_of_week.*' => __('crm_team_schedule_invalid_day'),
            'schedules.*.is_active.*' => __('crm_team_schedule_invalid_day'),
            'schedules.*.start_time.required' => __('crm_team_schedule_time_required'),
            'schedules.*.start_time.date_format' => __('crm_team_schedule_time_format'),
            'schedules.*.end_time.required' => __('crm_team_schedule_time_required'),
            'schedules.*.end_time.date_format' => __('crm_team_schedule_time_format'),
            'schedules.*.end_time.after' => __('crm_team_schedule_end_after'),
        ];
    }

    public function rules(): array
    {
        return [
            'schedules' => ['present', 'array', 'max:7'],
            'schedules.*' => ['array'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'schedules.*.is_active' => ['required', 'boolean'],
            'schedules.*.start_time' => ['exclude_if:schedules.*.is_active,false', 'required', 'date_format:H:i'],
            'schedules.*.end_time' => ['exclude_if:schedules.*.is_active,false', 'required', 'date_format:H:i', 'after:schedules.*.start_time'],
        ];
    }
}
