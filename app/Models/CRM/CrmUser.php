<?php

namespace App\Models\CRM;

use Database\Factories\CrmUserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * @property int|null $tenant_owner_id
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $image
 * @property string $role
 * @property array|null $permissions
 * @property string $password
 * @property Carbon|null $subscription_ends_at
 * @property bool $is_active
 */
class CrmUser extends Authenticatable
{
    use HasFactory;

    protected $table = 'crm_users';

    protected $guard = 'crm';

    protected $fillable = [
        'tenant_owner_id',
        'name',
        'email',
        'phone',
        'image',
        'password',
        'role',
        'permissions',
        'subscription_ends_at',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected $appends = [
        'image_url',
    ];

    protected $casts = [
        'subscription_ends_at' => 'datetime',
        'is_active' => 'boolean',
        'role' => 'string',
        'tenant_owner_id' => 'integer',
        'permissions' => 'array',
    ];

    public function tenantId(): int
    {
        return $this->tenant_owner_id ?? $this->id;
    }

    public function getTenantIdAttribute(): int
    {
        return $this->tenantId();
    }

    public function tenantOwner(): BelongsTo
    {
        return $this->belongsTo(self::class, 'tenant_owner_id');
    }

    public function canAccess(string $page): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        if ($this->permissions === null) {
            return true;
        }

        if ($page === 'whatsapp_setup') {
            return array_intersect(['whatsapp_setup', 'whatsapp_business_settings'], $this->permissions) !== [];
        }

        // Sales page is accessible if the user has any sales permission
        if ($page === 'crm_sales') {
            return in_array('crm_sales', $this->permissions, true)
                || in_array('crm_sales_edit', $this->permissions, true)
                || in_array('crm_sales_delete', $this->permissions, true);
        }

        if ($page === 'crm_offers') {
            return array_intersect(['crm_offers', 'crm_offers_create', 'crm_offers_edit', 'crm_offers_delete'], $this->permissions) !== [];
        }

        return in_array($page, $this->permissions, true);
    }

    public function getImageUrlAttribute(): string
    {
        return showFile($this->image, 'admin');
    }

    public function whatsappBusinessSettings(): HasMany
    {
        return $this->hasMany(WhatsappBusinessSetting::class, 'crm_user_id', 'tenant_id');
    }

    protected static function newFactory(): CrmUserFactory
    {
        return CrmUserFactory::new();
    }
}
