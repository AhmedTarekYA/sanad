<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;
use Illuminate\Validation\Rule;

class WhatsappTemplateCreateRequest extends MainRequest
{
    public function authorize(): bool
    {
        return $this->user('crm')?->canAccess('whatsapp_chat') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:512', 'regex:/^[a-z0-9_]+$/'],
            'language' => ['required', Rule::in(['ar', 'en', 'en_US', 'en_GB'])],
            'category' => ['required', Rule::in(['UTILITY', 'MARKETING'])],
            'body' => ['required', 'string', 'max:1024'],
            'examples' => ['nullable', 'array', 'list', 'max:100'],
            'examples.*' => ['required', 'string', 'max:1024', 'not_regex:/[\r\n\t]/'],
        ];
    }
}
