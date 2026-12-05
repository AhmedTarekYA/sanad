<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;

class CrmAppointmentSlotsRequest extends MainRequest
{
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'timezone' => ['required', 'timezone'],
        ];
    }
}
