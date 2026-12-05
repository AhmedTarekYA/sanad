@extends('crm.layout')

@section('page-title', $pageTitle)

@section('content')
<div id="whatsapp-template-manager" data-catalog-url="{{ route('crm.whatsapp_chat.templates.manage.catalog', [], false) }}"
     data-create-url="{{ route('crm.whatsapp_chat.templates.manage.store', [], false) }}" data-messages="{{ json_encode(__('whatsapp_window')) }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="h5 mb-0">{{ $pageTitle }}</h1>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary" id="template-manager-create" aria-expanded="false" aria-controls="template-manager-editor" @disabled($accounts->isEmpty())>{{ __('whatsapp_window.create') }}</button>
                <button type="button" class="btn btn-outline-secondary" id="template-manager-refresh" @disabled($accounts->isEmpty())>{{ __('whatsapp_window.refresh') }}</button>
            </div>
        </div>
        <div class="card-body">
            <p class="text-muted">{{ __('whatsapp_window.manage_hint') }}</p>
            <label for="template-manager-account" class="form-label">{{ __('whatsapp_window.account') }}</label>
            <select id="template-manager-account" class="form-select mb-3" @disabled($accounts->isEmpty())>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}">{{ $account->name ?: $account->phone_number_id }}</option>
                @endforeach
            </select>
            <a class="small" href="{{ route('crm.whatsapp_business_settings') }}">{{ __('whatsapp_window.connection_settings') }}</a>
            @if($accounts->isEmpty())
                <p class="alert alert-info mt-3">{{ __('whatsapp_window.no_accounts') }}</p>
            @endif
            <div id="template-manager-editor" class="mt-3" hidden>
                        <form id="wb-template-create-form" class="border rounded p-3 mb-3" aria-labelledby="wb-template-create-title">
                            @csrf
                            <h2 id="wb-template-create-title" class="h6">{{ __('whatsapp_window.create_title') }}</h2>
                            <p class="small" id="wb-template-create-hint">{{ __('whatsapp_window.manage_hint') }}</p>
                            <label class="form-label" for="wb-template-create-name">{{ __('whatsapp_window.create_name') }}</label>
                            <input class="form-control mb-1" id="wb-template-create-name" name="name" placeholder="{{ __('whatsapp_window.name_placeholder') }}" required pattern="[a-z0-9_]+" maxlength="512" dir="ltr" aria-describedby="wb-template-name-hint wb-template-create-result">
                            <p id="wb-template-name-hint" class="small">{{ __('whatsapp_window.create_name_hint') }}</p>
                            <div class="row g-2 mb-2">
                                <div class="col-sm-6">
                                    <label class="form-label" for="wb-template-create-language">{{ __('whatsapp_window.create_language') }}</label>
                                    <select id="wb-template-create-language" class="form-select" required>
                                        <option value="" selected disabled>{{ __('whatsapp_window.choose_language') }}</option>
                                        <option value="ar">{{ __('whatsapp_window.language_ar') }}</option>
                                        <option value="en_US">{{ __('whatsapp_window.language_en') }}</option>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="wb-template-create-category">{{ __('whatsapp_window.create_category') }}</label>
                                    <select id="wb-template-create-category" class="form-select" required>
                                        <option value="" selected disabled>{{ __('whatsapp_window.choose_category') }}</option>
                                        <option value="MARKETING">{{ __('whatsapp_window.marketing') }}</option><option value="UTILITY">{{ __('whatsapp_window.utility') }}</option>
                                    </select>
                                </div>
                            </div>
                            <label class="form-label" for="wb-template-create-body">{{ __('whatsapp_window.create_body') }}</label>
                            <textarea id="wb-template-create-body" placeholder="{{ __('whatsapp_window.body_placeholder_ar') }}" class="form-control" rows="4" maxlength="1024" required aria-describedby="wb-template-body-hint wb-template-create-result"></textarea>
                            <p id="wb-template-body-hint" class="small">{{ __('whatsapp_window.create_body_hint') }}</p>
                            <div id="wb-template-create-examples"></div>
                            <button id="wb-template-create-submit" type="submit" class="btn btn-primary">{{ __('whatsapp_window.create_submit') }}</button>
                            <p id="wb-template-create-result" class="small mt-2 mb-0" role="status"></p>
                        </form>

            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="h6 mb-0">{{ __('whatsapp_window.create_statuses') }}</h2></div>
        <div class="card-body">
            <p id="template-manager-result" role="status" class="mb-2"></p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th scope="col">{{ __('whatsapp_window.manage_name') }}</th><th scope="col">{{ __('whatsapp_window.create_language') }}</th><th scope="col">{{ __('whatsapp_window.create_category') }}</th><th scope="col">{{ __('whatsapp_window.manage_status') }}</th><th scope="col">{{ __('whatsapp_window.manage_text') }}</th></tr></thead>
                    <tbody id="template-manager-list"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
    @include('crm.whatsapp._templates-script')
@endsection
