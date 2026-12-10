<?php

namespace App\Http\Requests\CRM;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WhatsappConversationAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('crm')?->canAccess('whatsapp_chat') ?? false;
    }

    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        $tenantId = $this->user('crm')?->tenantId();

        return [
            'assigned_crm_user_id' => [
                'present', 'nullable', 'integer',
                Rule::exists('crm_users', 'id')->where(function ($query) use ($tenantId): void {
                    $query->where('is_active', true)->where(function ($query) use ($tenantId): void {
                        $query->where('id', $tenantId)->orWhere('tenant_owner_id', $tenantId);
                    });
                }),
            ],
        ];
    }
}
