<?php

namespace App\Http\Requests\CRM;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrmOfferIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('crm')?->canAccess('crm_offers') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['type' => ['nullable', Rule::in(['product', 'offer'])], 'available_only' => ['sometimes', 'boolean']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['type' => __('crm_offers.type')];
    }
}
