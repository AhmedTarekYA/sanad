<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_member_id
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property bool $is_active
 */
class CrmTeamMemberSchedule extends Model
{
    protected $table = 'crm_team_member_schedules';

    protected $fillable = [
        'team_member_id',
        'day_of_week',
        'start_time',
        'end_time',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'day_of_week' => 'integer',
    ];

    public function teamMember(): BelongsTo
    {
        return $this->belongsTo(CrmTeamMember::class, 'team_member_id');
    }
}
