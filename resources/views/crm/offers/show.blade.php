@extends('crm.layout')

@section('page-title', $pageTitle)

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">{{ __('crm_offers.details') }}</h5>
            <div class="d-flex gap-2">
                @if(auth('crm')->user()->canAccess('crm_offers_edit'))
                    <a class="btn btn-sm btn-primary" href="{{ route('crm.crm_offers.edit', $offer->id) }}">{{ __('crm_offers.edit') }}</a>
                @endif
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('crm.crm_offers.index') }}">{{ __('crm_offers.title') }}</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-4">
                    <img class="img-fluid rounded-3 w-100" src="{{ $offer->image_url }}" alt="{{ $offer->name }}" style="max-height:420px;object-fit:contain;">
                </div>
                <div class="col-md-8">
                    <h2 class="h4 text-break">{{ $offer->name }}</h2>
                    <span class="badge {{ $offer->is_offer ? 'bg-warning' : 'bg-primary' }}">{{ $offer->is_offer ? __('crm_offers.offer') : __('crm_offers.product') }}</span>
                    <p class="text-muted"><i class="fal fa-calendar-alt" aria-hidden="true"></i> {{ __('crm_offers.ends_at') }}: @if($offer->ends_at)<time datetime="{{ $offer->ends_at->format('Y-m-d') }}" dir="ltr">{{ $offer->ends_at->format('Y-m-d') }}</time>@else—@endif</p>
                    <p class="mt-3"><strong>{{ __('crm_offers.price') }}:</strong> {{ $offer->price_with_currency ?? __('crm_offers.price_unknown') }}</p>
                    <p><strong>{{ __('crm_offers.currency') }}:</strong> {{ __('crm_offers.currencies.'.$offer->currency_code) }}</p>
                    @if($offer->has_active_discount)
                        <p><strong>{{ __('crm_offers.final_price') }}:</strong> {{ $offer->final_price_with_currency }}
                            ({{ $offer->discount_value }}{{ $offer->discount_type === 'percentage' ? '%' : '' }})</p>
                    @endif
                    <h3 class="h6 mt-4">{{ __('crm_offers.description') }}</h3>
                    <p class="text-break" style="white-space:pre-line;">{{ $offer->description ?? __('crm_offers.no_description') }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
