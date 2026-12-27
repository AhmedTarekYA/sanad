<style>
    #crm-offer-form .form-control::placeholder{color:var(--crm-muted);opacity:.85}
    #crm-offer-form .dropify-wrapper{border:1px dashed var(--crm-border);border-radius:14px;background:var(--crm-card);color:var(--crm-muted)}
    #crm-offer-form .dropify-wrapper:hover{background:var(--crm-chip)}
    #crm-offer-form .dropify-wrapper:focus-within{outline:3px solid var(--crm-brand);outline-offset:3px}
    #crm-offer-form .dropify-message p{color:var(--crm-muted);font-size:14px;line-height:1.7}
    #crm-offer-form .crm-offer-currency{flex:0 1 auto;width:auto;max-width:11rem}
    #crm-offer-form .dropify-preview{background:var(--crm-card)}
    body.crm-app[data-pc-theme="dark"] #crm-offer-form .dropify-wrapper .dropify-message,
    body.crm-app[data-pc-theme="dark"] #crm-offer-form .dropify-wrapper .dropify-message p,
    body.crm-app[data-pc-theme="dark"] #crm-offer-form .dropify-wrapper .file-icon::before{color:var(--crm-muted)}
</style>
@php($isOffer = (bool) old('is_offer', $offer?->is_offer ?? false))
<form id="crm-offer-form" method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if($offer)
        @method('PUT')
    @endif
    <div id="crm-offer-error" class="alert alert-danger d-none" role="alert"></div>
    <div class="row g-4">
        <div class="col-md-6">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <label for="offer-name" class="form-label fw-semibold mb-0">{{ __('crm_offers.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" id="offer-is-offer" name="is_offer" value="1"
                        @checked($isOffer) aria-controls="offer-ends-at-field offer-discount-type-field offer-discount-value-field offer-price-preview" aria-describedby="offer-is-offer-error">
                    <label class="form-check-label" for="offer-is-offer">{{ __('crm_offers.mark_as_offer') }}</label>
                    <div class="invalid-feedback" id="offer-is-offer-error"></div>
                </div>
            </div>
            <input type="text" id="offer-name" name="name" class="form-control" required maxlength="255"
                value="{{ old('name', $offer?->name) }}" placeholder="{{ __('crm_offers.name_placeholder') }}" aria-describedby="offer-name-error">
            <div class="invalid-feedback" id="offer-name-error"></div>
        </div>
        <div class="col-md-6">
            <label for="offer-price" class="form-label fw-semibold">{{ __('crm_offers.price') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <div class="input-group">
                <input id="offer-price" name="price" type="number" class="form-control" required min="0" max="9999999999.99" step="0.01" dir="ltr"
                    value="{{ old('price', $offer?->price) }}" aria-describedby="offer-price-error">
                <select id="offer-currency" name="currency" class="form-select crm-offer-currency" aria-label="{{ __('crm_offers.currency') }}" aria-describedby="offer-currency-error">
                    @foreach(\App\Models\CRM\CrmOffer::CURRENCIES as $currencyCode)
                        <option value="{{ $currencyCode }}" data-symbol="{{ __('crm_offers.currency_symbols.'.$currencyCode) }}" @selected(old('currency', $offer?->currency_code ?? \App\Models\CRM\CrmOffer::DEFAULT_CURRENCY) === $currencyCode)>{{ __('crm_offers.currencies.'.$currencyCode) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="invalid-feedback" id="offer-price-error"></div>
            <div class="invalid-feedback" id="offer-currency-error"></div>
        </div>
        <div class="col-md-6" id="offer-discount-type-field" @if(!$isOffer) hidden @endif>
            <label for="offer-discount-type" class="form-label fw-semibold">{{ __('crm_offers.discount_type') }}</label>
            <select id="offer-discount-type" name="discount_type" class="form-select" @required($isOffer) @disabled(!$isOffer) aria-describedby="offer-discount-type-error">
                <option value="percentage" @selected(old('discount_type', $offer?->discount_type ?? 'percentage') === 'percentage')>{{ __('crm_offers.percentage') }}</option>
                <option value="fixed" @selected(old('discount_type', $offer?->discount_type) === 'fixed')>{{ __('crm_offers.fixed') }}</option>
            </select>
            <div class="invalid-feedback" id="offer-discount-type-error"></div>
        </div>
        <div class="col-md-6" id="offer-discount-value-field" @if(!$isOffer) hidden @endif>
            <label for="offer-discount-value" class="form-label fw-semibold">{{ __('crm_offers.discount_value') }}</label>
            <input id="offer-discount-value" name="discount_value" type="number" class="form-control" min="0.01" step="0.01" dir="ltr" @required($isOffer) @disabled(!$isOffer)
                value="{{ old('discount_value', $offer?->discount_value) }}" aria-describedby="offer-discount-value-error">
            <div class="invalid-feedback" id="offer-discount-value-error"></div>
        </div>
        <div class="col-md-6" id="offer-ends-at-field" @if(!$isOffer) hidden @endif>
            <label for="offer-ends-at" class="form-label fw-semibold">{{ __('crm_offers.ends_at') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" id="offer-ends-at" name="ends_at" class="form-control" @required($isOffer) @disabled(!$isOffer) autocomplete="off" dir="ltr"
                value="{{ old('ends_at', $offer?->ends_at?->format('Y-m-d')) }}" placeholder="{{ __('crm_offers.ends_at_placeholder') }}"
                aria-describedby="offer-ends-at-hint offer-ends-at-error">
            <div class="form-text" id="offer-ends-at-hint">{{ __('crm_offers.date_hint') }}</div>
            <div class="invalid-feedback" id="offer-ends-at-error"></div>
        </div>
        <div class="col-12" id="offer-price-preview" @if(!$isOffer) hidden @endif>
            <span class="fw-semibold">{{ __('crm_offers.final_price') }}:</span>
            <output id="offer-final-price" for="offer-price offer-discount-type offer-discount-value" aria-live="polite">—</output>
        </div>
        <div class="col-12">
            <label for="offer-description" class="form-label fw-semibold">{{ __('crm_offers.description') }} <span class="text-muted small">({{ __('crm_offers.optional') }})</span></label>
            <textarea id="offer-description" name="description" class="form-control" rows="4" maxlength="5000"
                placeholder="{{ __('crm_offers.description_placeholder') }}" aria-describedby="offer-description-error">{{ old('description', $offer?->description) }}</textarea>
            <div class="invalid-feedback" id="offer-description-error"></div>
        </div>
        <div class="col-12">
            <label for="offer-image" class="form-label fw-semibold">{{ __('crm_offers.image') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="file" id="offer-image" name="image" class="dropify" accept=".jpg,.jpeg,.png,.webp"
                data-allowed-file-extensions="jpg jpeg png webp" data-max-file-size="4M" data-height="200" data-show-remove="false"
                data-default-file="{{ $offer ? $offer->image_url : '' }}" aria-describedby="offer-image-hint offer-image-error" @if(!$offer) required @endif>
            <div class="form-text" id="offer-image-hint">{{ __('crm_offers.image_hint') }} @if($offer){{ __('crm_offers.image_keep_hint') }}@endif</div>
            <div class="invalid-feedback" id="offer-image-error"></div>
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary" type="submit">{{ __('save') }}</button>
        <a class="btn btn-outline-secondary" href="{{ route('crm.crm_offers.index') }}">{{ __('cancel') }}</a>
    </div>
</form>
