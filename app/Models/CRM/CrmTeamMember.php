<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $crm_user_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $specialty
 * @property string|null $bio
 * @property string|null $photo
 * @property int $session_duration
 * @property bool $is_active
 */
class CrmTeamMember extends Model
{
    protected $table = 'crm_team_members';

    protected $fillable = [
        'crm_user_id',
        'name',
        'phone',
        'specialty',
        'bio',
        'photo',
        'session_duration',
        'is_active',
    ];

    protected $appends = [
        'photo_url',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'session_duration' => 'integer',
    ];

    public function getPhotoUrlAttribute(): string
    {
        return showFile($this->photo);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(CrmTeamMemberSchedule::class, 'team_member_id');
    }

    public function crmUser(): BelongsTo
    {
        return $this->belongsTo(CrmUser::class, 'crm_user_id');
    }
}
