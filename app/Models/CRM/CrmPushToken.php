<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One device that allowed notifications: the FCM registration token of that device.
 */
class CrmPushToken extends Model
{
    protected $table = 'crm_push_tokens';

    protected $fillable = [
        'crm_user_id',
        'token',
        'user_agent',
    ];

    public function crmUser(): BelongsTo
    {
        return $this->belongsTo(CrmUser::class, 'crm_user_id');
    }
}
