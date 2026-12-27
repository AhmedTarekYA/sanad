<?php

namespace App\Http\Resources\CRM;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CrmOfferResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
            'currency' => $this->currency_code,
            'currency_symbol' => $this->currency_symbol,
            'price_formatted' => $this->price_with_currency,
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'final_price' => $this->final_price,
            'final_price_formatted' => $this->final_price_with_currency,
            'has_active_discount' => $this->has_active_discount,
            'is_offer' => $this->is_offer,
            'ends_at' => $this->ends_at?->format('Y-m-d'),
            'description' => $this->description,
            'image_url' => $this->image_url,
        ];
    }
}
