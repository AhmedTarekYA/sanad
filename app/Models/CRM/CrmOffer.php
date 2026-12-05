<?php

namespace App\Models\CRM;

use Database\Factories\CRM\CrmOfferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmOffer extends Model
{
    /** @use HasFactory<CrmOfferFactory> */
    use HasFactory;

    protected $fillable = ['crm_user_id', 'name', 'ends_at', 'description', 'image', 'is_offer'];

    protected function casts(): array
    {
        return ['ends_at' => 'date', 'is_offer' => 'boolean'];
    }

    public function crmUser(): BelongsTo
    {
        return $this->belongsTo(CrmUser::class);
    }

    public function getImageUrlAttribute(): string
    {
        return showFile($this->image);
    }

    protected static function newFactory(): CrmOfferFactory
    {
        return CrmOfferFactory::new();
    }
}
