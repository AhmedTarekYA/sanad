<?php

namespace App\Http\Requests\CRM;

use Illuminate\Foundation\Http\FormRequest;

class CrmSaleIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('crm')?->canAccess('crm_sales') ?? false;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'crm_user_id' => ['nullable', 'integer'],
            'team_member_id' => ['nullable', 'integer', 'min:0'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'timezone' => ['nullable', 'timezone'],
        ];
    }
}
