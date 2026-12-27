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

    /** @var list<string> */
    public const CURRENCIES = ['EGP', 'SAR', 'USD'];

    public const DEFAULT_CURRENCY = 'EGP';

    protected $fillable = ['crm_user_id', 'name', 'ends_at', 'description', 'image', 'is_offer', 'price', 'currency', 'discount_type', 'discount_value'];

    protected function casts(): array
    {
        return ['ends_at' => 'date', 'is_offer' => 'boolean', 'price' => 'decimal:2', 'discount_value' => 'decimal:2'];
    }

    public function crmUser(): BelongsTo
    {
        return $this->belongsTo(CrmUser::class);
    }

    public function getImageUrlAttribute(): string
    {
        return showFile($this->image);
    }

    public function getHasActiveDiscountAttribute(): bool
    {
        return $this->is_offer && $this->price !== null && $this->discount_value !== null
            && in_array($this->discount_type, ['percentage', 'fixed'], true)
            && $this->ends_at !== null && $this->ends_at->copy()->endOfDay()->isFuture();
    }

    public function getFinalPriceAttribute(): ?string
    {
        if ($this->price === null || ! $this->has_active_discount) {
            return $this->price;
        }
        $price = self::minorUnits($this->price);
        $value = self::minorUnits($this->discount_value);
        $discount = $this->discount_type === 'percentage' ? intdiv($price * $value + 5000, 10000) : $value;
        $final = max(0, $price - $discount);

        return intdiv($final, 100).'.'.str_pad((string) ($final % 100), 2, '0', STR_PAD_LEFT);
    }

    public function getCurrencyCodeAttribute(): string
    {
        return in_array($this->currency, self::CURRENCIES, true) ? $this->currency : self::DEFAULT_CURRENCY;
    }

    public function getCurrencySymbolAttribute(): string
    {
        return __('crm_offers.currency_symbols.'.$this->currency_code);
    }

    public function getPriceWithCurrencyAttribute(): ?string
    {
        return $this->formatMoney($this->price);
    }

    public function getFinalPriceWithCurrencyAttribute(): ?string
    {
        return $this->formatMoney($this->final_price);
    }

    private function formatMoney(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return number_format((float) $value, 2, '.', ',').' '.$this->currency_symbol;
    }

    private static function minorUnits(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    protected static function newFactory(): CrmOfferFactory
    {
        return CrmOfferFactory::new();
    }
}
