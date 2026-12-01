@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <link rel="stylesheet" href="{{ asset('admin/assets/cssbundle/flatpickr.min.css') }}">
@endsection

@section('content')
    <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('crm_offers.edit') }}</h5></div>
        <div class="card-body">
            @include('crm.offers._form', ['action' => route('crm.crm_offers.update', $offer->id), 'offer' => $offer])
        </div>
    </div>
@endsection

@section('js')
    @include('crm.offers._script')
@endsection
