<?php

namespace App\Models\CRM;

use Database\Factories\CRM\CrmAiAssistantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $crm_user_id
 * @property string $mode
 * @property string $timezone
 * @property array<string, array{enabled: bool|int|string, from: string, to: string}>|null $business_hours
 * @property string|null $description
 * @property array<int, array{id: string, name: string, path: string, size: int, mime_type: string}> $documents
 */
class CrmAiAssistant extends Model
{
    /** @use HasFactory<CrmAiAssistantFactory> */
    use HasFactory;

    protected $fillable = ['crm_user_id', 'description', 'documents', 'mode', 'timezone', 'business_hours'];

    protected $attributes = ['documents' => '[]', 'mode' => 'suggestions', 'timezone' => 'Africa/Cairo'];

    protected $casts = ['documents' => 'array', 'business_hours' => 'array'];

    public function crmUser(): BelongsTo
    {
        return $this->belongsTo(CrmUser::class);
    }
}
