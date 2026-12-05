<?php

namespace App\Http\Requests\CRM;

use App\Http\Requests\MainRequest;

class WhatsappConversationContactRequest extends MainRequest
{
    public function authorize(): bool
    {
        $user = $this->user('crm');

        return $user && $user->canAccess('whatsapp_chat') && $user->canAccess('whatsapp_contacts');
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255']];
    }
}
