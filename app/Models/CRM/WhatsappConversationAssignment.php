<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappConversationAssignment extends Model
{
    protected $table = 'whatsapp_conversation_assignment_events';

    protected $fillable = [
        'tenant_id', 'conversation_id', 'actor_crm_user_id', 'from_crm_user_id', 'to_crm_user_id',
        'actor_name', 'from_name', 'to_name',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsappConversation::class, 'conversation_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(CrmUser::class, 'actor_crm_user_id');
    }
}
