<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;

class WhatsappConversationTemplateRequest extends MainRequest
{
    public function authorize(): bool
    {
        return $this->user('crm')?->canAccess('whatsapp_chat') ?? false;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'template_name' => ['required', 'string', 'max:512'],
            'language' => ['required', 'string', 'max:20'],
            'parameters' => ['nullable', 'array', 'list', 'max:100'],
            'parameters.*' => ['required', 'string', 'max:1024', 'not_regex:/[\r\n\t]/'],
            'confirm_charges' => ['required', 'accepted'],
        ];
    }
}
