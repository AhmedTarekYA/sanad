@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    @include('crm.whatsapp._analytics-styles')
@endsection

@section('content')
    <div id="whatsapp-analytics-root" class="wa-rp"
         data-url="{{ route('crm.whatsapp_analytics') }}"
         data-current-url="{{ request()->url() }}"
         data-days="{{ $days }}"
         data-t-no-data="{{ __('whatsapp_no_data') }}"
         data-t-no-responder="{{ __('crm_dashboard.no_responder') }}"
         data-t-error="{{ __('auth.an error occurred') }}"
         aria-busy="false">

        <div class="wa-rp-head">
            <div>
                <h1 class="wa-rp-title">{{ __('whatsapp_analytics') }}</h1>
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
        </div>

        <div class="alert alert-danger d-none" id="wa-feedback" role="alert" aria-live="polite"></div>

        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="wa-rp-card wa-stat-card">
                    <div class="wa-stat-label">{{ __('whatsapp_total_messages') }}</div>
                    <div class="wa-stat-value" id="wa-total-messages">{{ number_format($totalMessages) }}</div>
                    <span class="wa-rp-chip">
                        <span id="wa-inbound-messages">{{ number_format($inboundMessages) }}</span> {{ __('whatsapp_messages_in') }}
                        ·
                        <span id="wa-outbound-messages">{{ number_format($outboundMessages) }}</span> {{ __('whatsapp_messages_out') }}
                    </span>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="wa-rp-card wa-stat-card">
                    <div class="wa-stat-label">{{ __('whatsapp_total_conversations') }}</div>
                    <div class="wa-stat-value" id="wa-total-conversations">{{ number_format($totalConversations) }}</div>
                    <span class="wa-rp-chip">
                        <span id="wa-new-conversations">{{ number_format($newConversations) }}</span> {{ __('whatsapp_new_conversations') }}
                    </span>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="wa-rp-card wa-stat-card">
                    <div class="wa-stat-label">{{ __('whatsapp_response_rate') }}</div>
                    <div class="wa-stat-value" id="wa-response-rate">{{ $responseRate === null ? '—' : $responseRate . '%' }}</div>
                    <span class="wa-rp-chip wa-period-chip">{{ __('whatsapp_last_' . $days . '_days') }}</span>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="wa-rp-card wa-stat-card">
                    <div class="wa-stat-label">{{ __('whatsapp_avg_response') }}</div>
                    <div class="wa-stat-value" id="wa-avg-response">{{ $avgResponseHuman ?? '—' }}</div>
                    <span class="wa-rp-chip wa-period-chip">{{ __('whatsapp_last_' . $days . '_days') }}</span>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="wa-rp-card wa-rp-panel">
                    <div class="wa-rp-panel-head">
                        <h2 class="wa-rp-panel-title">{{ __('whatsapp_conversations_over_time') }}</h2>
                        <span class="wa-rp-legend">{{ __('whatsapp_total_conversations') }}</span>
                    </div>
                    <div class="wa-trend" id="wa-trend" role="list" aria-label="{{ __('whatsapp_conversations_over_time') }}"></div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="wa-rp-card wa-rp-panel">
                    <div class="wa-rp-panel-head">
                        <h2 class="wa-rp-panel-title">{{ __('whatsapp_conversation_sources') }}</h2>
                    </div>
                    <div id="wa-sources"></div>
                </div>
            </div>
        </div>
    </div>
    @include('crm.partials.help-modal', [
        'title' => __('crm_help_analytics_title'),
        'description' => __('crm_help_analytics_desc'),
    ])
@endsection

@section('js')
    @include('crm.whatsapp._analytics-script')
@endsection
