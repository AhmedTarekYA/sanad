<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;
use Illuminate\Validation\Rule;

class CrmTeamMemberRequest extends MainRequest
{
    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.unique' => __('crm_team_name_exists')];
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $uniqueName = Rule::unique('crm_team_members', 'name')
            ->where('crm_user_id', $this->user('crm')?->tenantId());

        if ($isUpdate) {
            $uniqueName->ignore((int) $this->route('id'));
        }

        return [
            'name' => ['required', 'string', 'max:191', $uniqueName],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:191'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'photo' => $isUpdate ? ['nullable', 'image', 'max:4096'] : ['nullable', 'image', 'max:4096'],
            'session_duration' => ['required', 'integer', 'min:5', 'max:480'],
            'is_active' => ['boolean'],
        ];
    }
}
