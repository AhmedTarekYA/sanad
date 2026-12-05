<?php

namespace App\Http\Requests\Sanad\CRM;

use App\Http\Requests\MainRequest;
use Illuminate\Validation\Rule;

class WhatsappBroadcastRequest extends MainRequest
{
    public function authorize(): bool
    {
        return auth('crm')->user()?->canAccess('whatsapp_broadcasts') ?? false;
    }

    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        $userId = auth('crm')->user()->tenantId();

        return [
            'account_id' => [
                'required',
                'integer',
                Rule::exists('whatsapp_business_settings', 'id')->where('crm_user_id', $userId)->where('is_active', true),
            ],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:scheduled,template'],
            'template_name' => ['required', 'string', 'max:512'],
            'template_language' => ['required', 'string', 'max:10'],
            'scheduled_at' => ['required_if:type,scheduled', 'nullable', 'date', 'after:now'],
            'template_parameters' => ['nullable', 'array', 'list', 'max:100'],
            'template_parameters.*' => ['required', 'string', 'max:1024', 'not_regex:/[\r\n\t]/'],
        ];
    }
}
