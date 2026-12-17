@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    @include('crm.whatsapp._analytics-styles')
@endsection

@section('content')
    @include('crm.partials.pwa-install-card')

    <div id="whatsapp-analytics-root" class="wa-rp"
         data-url="{{ route('crm.whatsapp_analytics') }}"
         data-current-url="{{ request()->url() }}"
         data-days="{{ $days }}"
         data-t-no-data="{{ __('whatsapp_no_data') }}"
         data-t-no-responder="{{ __('crm_dashboard.no_responder') }}"
         data-t-error="{{ __('auth.an error occurred') }}"
         aria-busy="false">
        <header class="wa-rp-head">
            <div>
                <h1 class="wa-rp-title">{{ __('auth.dashboard') }}</h1>
                <p class="wa-rp-subtitle">{{ __('whatsapp_analytics_hint') }}</p>
            </div>
            <div class="wa-rp-actions">
                <div class="wa-rp-periods" role="group" aria-label="{{ __('whatsapp_analytics') }}">
                    @foreach ([7, 30, 90] as $option)
                        <button type="button"
                                class="wa-days-btn {{ $days === $option ? 'is-active' : '' }}"
                                data-days="{{ $option }}"
                                data-label="{{ __('whatsapp_last_' . $option . '_days') }}"
                                aria-pressed="{{ $days === $option ? 'true' : 'false' }}">
                            {{ __('whatsapp_last_' . $option . '_days') }}
                        </button>
                    @endforeach
                </div>
                <button type="button" class="wa-rp-export" id="wa-export-btn">
                    <i class="fal fa-arrow-down-to-line" aria-hidden="true"></i>{{ __('whatsapp_export') }}
                </button>
            </div>
        </header>

        <div class="alert alert-danger d-none" id="wa-feedback" role="alert" aria-live="polite"></div>

        <section class="row g-3 mb-4" aria-label="{{ __('crm_dashboard.summary_title') }}">
            <div class="col-12 col-md-4">
                <article class="wa-rp-card wa-stat-card">
                    <h2 class="wa-stat-label">{{ __('whatsapp_avg_response') }}</h2>
                    <div class="wa-stat-value" id="wa-avg-response">{{ $avgResponseHuman ?? '—' }}</div>
                    <span class="wa-rp-chip wa-period-chip">{{ __('whatsapp_last_' . $days . '_days') }}</span>
                </article>
            </div>
            <div class="col-12 col-md-4">
                <article class="wa-rp-card wa-stat-card">
                    <h2 class="wa-stat-label">{{ __('crm_dashboard.top_responder') }}</h2>
                    <div class="wa-stat-value wa-stat-value--name" id="wa-top-responder">{{ $topResponder['name'] ?? __('crm_dashboard.no_responder') }}</div>
                    <span class="wa-rp-chip">
                        <span id="wa-top-responder-replies">{{ number_format($topResponder['replies'] ?? 0) }}</span>
                        {{ __('crm_dashboard.reply_count') }}
                    </span>
                </article>
            </div>
            <div class="col-12 col-md-4">
                <article class="wa-rp-card wa-stat-card">
                    <h2 class="wa-stat-label">{{ __('whatsapp_response_rate') }}</h2>
                    <div class="wa-stat-value" id="wa-response-rate">{{ $responseRate === null ? '—' : $responseRate.'%' }}</div>
                    <span class="wa-rp-chip wa-period-chip">{{ __('whatsapp_last_' . $days . '_days') }}</span>
                </article>
            </div>
        </section>

        <section aria-labelledby="crm-dashboard-reports-title">
            <h2 class="h4 fw-bold mb-3" id="crm-dashboard-reports-title">{{ __('crm_dashboard.reports_title') }}</h2>
            <div class="row g-3">
                <div class="col-12 col-xl-8">
                    <article class="wa-rp-card wa-rp-panel">
                        <div class="wa-rp-panel-head">
                            <h3 class="wa-rp-panel-title">{{ __('whatsapp_conversations_over_time') }}</h3>
                            <span class="wa-rp-legend">{{ __('whatsapp_total_conversations') }}</span>
                        </div>
                        <div class="wa-trend" id="wa-trend" role="list" aria-label="{{ __('whatsapp_conversations_over_time') }}"></div>
                    </article>
                </div>
                <div class="col-12 col-xl-4">
                    <article class="wa-rp-card wa-rp-panel">
                        <div class="wa-rp-panel-head">
                            <h3 class="wa-rp-panel-title">{{ __('whatsapp_conversation_sources') }}</h3>
                        </div>
                        <div id="wa-sources"></div>
                    </article>
                </div>
            </div>
        </section>
    </div>

    @include('crm.partials.help-modal', [
        'title' => __('auth.dashboard'),
        'description' => __('whatsapp_analytics_hint'),
    ])

    @if($crmPushPromptAvailable)
        @include('crm.partials.push-prompt', ['copy' => $crmPushPromptCopy])
    @endif
@endsection

@section('js')
    @include('crm.whatsapp._analytics-script')
@endsection

