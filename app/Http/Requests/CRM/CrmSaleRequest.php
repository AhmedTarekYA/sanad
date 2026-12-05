<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;
use Illuminate\Validation\Rule;

class CrmSaleRequest extends MainRequest
{
    public function rules(): array
    {
        $tenantId = $this->user('crm')?->tenantId();

        return [
            'customer_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'request_text' => ['nullable', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'team_member_id' => ['nullable', 'integer', Rule::exists('crm_team_members', 'id')->where('crm_user_id', $tenantId)],
            'appointment_at' => ['nullable', 'date'],
            'timezone' => ['nullable', 'timezone'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'team_member_id' => __('crm_sales_fields.assignee'),
            'appointment_at' => __('crm_sales_fields.appointment_at'),
        ];
    }
}
