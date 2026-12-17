<?php

namespace App\Http\Requests\Sanad\CRM;

use App\Http\Requests\MainRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class WhatsappChatSendRequest extends MainRequest
{
    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        $userId = Auth::guard('crm')->user()->tenantId();

        return [
            'account_id' => [
                'nullable',
                'integer',
                Rule::exists('whatsapp_business_settings', 'id')
                    ->where(fn ($query) => $query->where('crm_user_id', $userId)),
            ],
            'to' => ['required', 'string', 'max:25'],
            'message' => ['required', 'string', 'max:4096'],
            'quick_reply_id' => [
                'nullable',
                'integer',
                Rule::exists('whatsapp_quick_replies', 'id')
                    ->where(fn ($query) => $query->where('crm_user_id', $userId)->where('is_active', true)),
            ],
            'reply_to_wamid' => ['nullable', 'string', 'max:255'],
            'client_id' => ['nullable', 'string', 'max:64'],
        ];
    }
}
