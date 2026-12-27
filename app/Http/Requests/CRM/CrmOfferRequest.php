<?php

namespace App\Http\Requests\CRM;

use App\Models\CRM\CrmOffer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrmOfferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('crm')?->canAccess($this->isMethod('POST') ? 'crm_offers_create' : 'crm_offers_edit') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'currency' => ['nullable', Rule::in(CrmOffer::CURRENCIES)],
            'discount_type' => [Rule::excludeIf($this->has('is_offer') && ! $this->boolean('is_offer')), Rule::requiredIf($this->boolean('is_offer')), 'nullable', Rule::in(['percentage', 'fixed'])],
            'discount_value' => [Rule::excludeIf($this->has('is_offer') && ! $this->boolean('is_offer')), Rule::requiredIf($this->boolean('is_offer')), 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'is_offer' => ['sometimes', 'boolean'],
            'ends_at' => [Rule::requiredIf($this->boolean('is_offer')), 'nullable', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:5000'],
            'image' => [$this->isMethod('POST') ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'price' => __('crm_offers.price'),
            'currency' => __('crm_offers.currency'),
            'discount_type' => __('crm_offers.discount_type'),
            'discount_value' => __('crm_offers.discount_value'),
            'name' => __('crm_offers.name'),
            'is_offer' => __('crm_offers.mark_as_offer'),
            'ends_at' => __('crm_offers.ends_at'),
            'description' => __('crm_offers.description'),
            'image' => __('crm_offers.image'),
        ];
    }
}
