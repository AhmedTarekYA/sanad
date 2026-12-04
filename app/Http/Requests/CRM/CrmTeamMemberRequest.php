<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;

class CrmTeamMemberRequest extends MainRequest
{
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:191'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'photo' => $isUpdate ? ['nullable', 'image', 'max:4096'] : ['nullable', 'image', 'max:4096'],
            'session_duration' => ['required', 'integer', 'min:5', 'max:480'],
            'is_active' => ['boolean'],
        ];
    }
}
