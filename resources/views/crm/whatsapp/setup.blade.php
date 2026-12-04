@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <style>
        .crm-whatsapp-help-card {
            background: var(--crm-card);
            border: 1px solid var(--crm-border) !important;
            color: var(--crm-ink);
        }
        .crm-whatsapp-help-card h5,
        .crm-whatsapp-help-card p { color: var(--crm-ink); }
        .crm-whatsapp-help-card p { opacity: .82; }
        .crm-whatsapp-help-card .crm-whatsapp-contact-link {
            background: var(--crm-brand);
            color: #fff !important;
        }
        .crm-whatsapp-help-card .crm-whatsapp-setup-link {
            background: var(--crm-chip);
            color: var(--crm-ink) !important;
            border: 1px solid var(--crm-border);
        }
    </style>
    <style>
        body.crm-app {
            --wb-green: var(--crm-brand, #203df4);
            --wb-green-dark: color-mix(in srgb, var(--wb-green) 82%, #000);
            --wb-bg: var(--crm-bg, #f0f2f5);
            --wb-border: var(--crm-border, rgba(0, 0, 0, 0.08));
            --wb-text: var(--crm-ink, #171923);
            --wb-muted: var(--crm-muted, #6b7080);
            --wb-card: var(--crm-card, #fff);
            --wb-hero-bg: var(--crm-card, #fff);
            --wb-hero-text: var(--crm-ink, #171923);
        }

        body.crm-app[data-pc-theme="light"] {
            --wb-hero-bg: #203df4;
            --wb-hero-text: #fff;
        }

        .wb-hero {
            background: var(--wb-hero-bg);
            color: var(--wb-hero-text);
            border: 1px solid var(--wb-border);
            box-shadow: 0 10px 30px rgba(0, 0, 0, .06);
        }
        .wb-hero h1,
        .wb-hero p { color: var(--wb-hero-text); }
        .wb-hero .wb-meta-link {
            background: var(--wb-card);
            color: var(--wb-green) !important;
        }
        .wb-hero .wb-settings-link {
            background: color-mix(in srgb, var(--wb-hero-text) 12%, transparent);
            color: var(--wb-hero-text) !important;
            border: 1.5px solid color-mix(in srgb, var(--wb-hero-text) 35%, transparent);
        }

        .wb-wrap {
            min-height: 78vh;
            background: var(--wb-bg);
            border: 1px solid var(--wb-border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
            display: flex;
            flex-direction: column;
        }

        .wb-head {
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(180deg, color-mix(in srgb, var(--wb-green) 8%, transparent), color-mix(in srgb, var(--wb-green) 3%, transparent));
            border-bottom: 1px solid var(--wb-border);
        }

        .wb-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 900;
            color: var(--wb-text);
        }

        .wb-wa-badge {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--wb-green);
            color: #fff;
            display: grid;
            place-items: center;
            box-shadow: 0 8px 18px rgba(74, 92, 255, 0.25);
            flex: 0 0 auto;
        }

        .wb-body {
            padding: 14px;
            overflow: auto;
        }

        .wb-card {
            background: var(--wb-card);
            border: 1px solid var(--wb-border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.06);
        }

        .wb-card-head {
            padding: 12px 14px;
            border-bottom: 1px solid var(--wb-border);
            font-weight: 900;
            color: var(--wb-text);
            background: linear-gradient(180deg, color-mix(in srgb, var(--wb-green) 7%, transparent), color-mix(in srgb, var(--wb-green) 2%, transparent));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .wb-card-body {
            padding: 14px;
        }

        .wb-pill {
            display: inline-flex;
            align-items: center;
            height: 28px;
            padding: 0 10px;
            border-radius: 999px;
            border: 1px solid color-mix(in srgb, var(--wb-green) 22%, transparent);
            background: color-mix(in srgb, var(--wb-green) 8%, transparent);
            color: rgba(0, 128, 105, 0.95);
            font-size: 12px;
            font-weight: 900;
            white-space: nowrap;
        }

        .wb-pill.is-danger {
            border-color: rgba(220, 53, 69, 0.25);
            background: rgba(220, 53, 69, 0.08);
            color: rgba(220, 53, 69, 0.95);
        }

        .wb-pill.is-ok {
            border-color: color-mix(in srgb, var(--wb-green) 22%, transparent);
            background: color-mix(in srgb, var(--wb-green) 8%, transparent);
            color: rgba(0, 128, 105, 0.95);
        }

        .wb-primary {
            height: 40px;
            padding: 0 14px;
            border-radius: 12px;
            border: 1px solid color-mix(in srgb, var(--wb-green) 25%, transparent);
            background: var(--wb-green);
            color: #fff;
            font-weight: 900;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .wb-primary:hover {
            background: var(--wb-green-dark);
            color: #fff;
        }

        .wb-secondary {
            height: 40px;
            padding: 0 14px;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            background: var(--wb-card);
            color: var(--wb-text);
            font-weight: 900;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .wb-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 12px;
        }

        @media (max-width: 1200px) {
            .wb-grid {
                grid-template-columns: 1fr;
            }
        }

        .wb-step {
            border: 1px solid var(--wb-border);
            background: color-mix(in srgb, var(--wb-card) 94%, var(--wb-text) 6%);
            border-radius: 14px;
            padding: 12px;
        }

        .wb-step-title {
            font-weight: 900;
            color: var(--wb-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .wb-step-num {
            width: 30px;
            height: 30px;
            border-radius: 10px;
            background: color-mix(in srgb, var(--wb-green) 12%, transparent);
            border: 1px solid color-mix(in srgb, var(--wb-green) 18%, transparent);
            color: var(--wb-green);
            display: grid;
            place-items: center;
            font-weight: 900;
            flex: 0 0 auto;
        }

        .wb-step-desc {
            margin-top: 8px;
            font-size: 13px;
            color: var(--wb-muted);
            line-height: 1.6;
        }

        .wb-kv {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 10px;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--wb-border);
        }

        .wb-kv:last-child {
            border-bottom: 0;
        }

        .wb-kv-k {
            font-weight: 900;
            color: var(--wb-text);
            font-size: 12px;
        }

        .wb-kv-v {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .wb-code {
            background: color-mix(in srgb, var(--wb-card) 88%, var(--wb-text) 12%);
            border: 1px solid var(--wb-border);
            border-radius: 12px;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 900;
            color: var(--wb-text);
            max-width: 100%;
            overflow: auto;
        }

        .wb-copy {
            height: 34px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid var(--wb-border);
            background: var(--wb-card);
            font-weight: 900;
            color: var(--wb-text);
        }

        .wb-ill {
            width: 100%;
            max-height: 240px;
            object-fit: contain;
            display: block;
            margin: 6px auto 0;
            opacity: 0.95;
        }
    </style>
@endsection

@section('content')
    @php($canManageSettings = auth('crm')->user()->canAccess('whatsapp_business_settings'))
    <div class="wb-hero mb-4"
         style="border-radius: 18px; overflow: hidden;">
        <div class="row g-0 align-items-center">
            <div class="col-md-8 p-4 p-md-5">
                <h1 class="fw-bold mb-3" style="font-size: 34px; line-height: 1.3;">{{ __('whatsapp_setup') }}</h1>
                <p class="mb-4" style="font-size: 16px; max-width: 620px; line-height: 1.8;">{{ __('whatsapp_setup_subtitle') }}</p>
                <div class="d-flex flex-wrap gap-3">
                    <a class="btn wb-meta-link fw-bold d-flex align-items-center gap-2" href="{{ $metaAppsUrl }}" target="_blank" rel="noopener"
                       style="border-radius:10px;font-size:15px;padding:10px 20px;box-shadow:0 4px 14px rgba(0,0,0,0.15);">
                        <i class="fa fa-external-link"></i> {{ __('whatsapp_open_meta_console') }}
                    </a>
                    @if($canManageSettings)
                    <a class="btn wb-settings-link fw-bold d-flex align-items-center gap-2" href="#whatsapp-account-settings" data-whatsapp-tab="whatsapp-settings-tab"
                       style="border-radius:10px;font-size:15px;padding:10px 20px;backdrop-filter:blur(4px);">
                        <i class="fa fa-cog"></i> {{ __('whatsapp_open_settings') }}
                    </a>
                    @endif
                    <a class="btn wb-settings-link fw-bold" href="#whatsapp-connection-guide" data-whatsapp-tab="whatsapp-guide-tab">{{ __('whatsapp_how_to_connect') }}</a>
                </div>
            </div>
            <div class="col-md-4 text-center p-4 p-md-5">
                <img src="{{ asset('admin/assets/img/whats.png') }}" alt="{{ __('whatsapp_setup') }}"
                     style="max-width: 100%; max-height: 220px; object-fit: contain; filter: drop-shadow(0 8px 22px rgba(0,0,0,0.2));">
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4" id="whatsapp-setup-tabs" role="tablist" aria-label="{{ __('whatsapp_setup') }}">
        @if($canManageSettings)
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="whatsapp-settings-tab" data-bs-toggle="tab"
                        data-bs-target="#whatsapp-settings-panel" type="button" role="tab"
                        aria-controls="whatsapp-settings-panel" aria-selected="true">
                    {{ __('whatsapp_business_settings') }}
                </button>
            </li>
        @endif
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $canManageSettings ? '' : 'active' }}" id="whatsapp-guide-tab" data-bs-toggle="tab"
                    data-bs-target="#whatsapp-connection-guide" type="button" role="tab"
                    aria-controls="whatsapp-connection-guide" aria-selected="{{ $canManageSettings ? 'false' : 'true' }}"
                    @if($canManageSettings) tabindex="-1" @endif>
                {{ __('whatsapp_how_to_connect') }}
            </button>
        </li>
    </ul>
    <div class="tab-content">
        @if($canManageSettings)
            <section class="tab-pane show active" id="whatsapp-settings-panel" role="tabpanel"
                     aria-labelledby="whatsapp-settings-tab" tabindex="0">
                @include('crm.whatsapp.business_settings')
            </section>
        @endif

    <section id="whatsapp-connection-guide" class="tab-pane {{ $canManageSettings ? '' : 'show active' }}"
             role="tabpanel" aria-labelledby="whatsapp-guide-tab" tabindex="0">
    <div class="wb-wrap" id="whatsapp-setup-root"
         data-t-copied="{{ __('whatsapp_copied') }}">
        <div class="wb-body">
            <div class="wb-grid">
                <div class="wb-card">
                    <div class="wb-card-head">
                        <span>{{ __('whatsapp_setup_steps') }}</span>
                        <span class="wb-pill {{ ($hasActive ?? false) ? 'is-ok' : 'is-danger' }}">
                            {{ ($hasActive ?? false) ? __('whatsapp_connected') : __('whatsapp_not_connected') }}
                        </span>
                    </div>
                    <div class="wb-card-body" style="display:grid; gap:10px;">
                        <div class="wb-step">
                            <div class="wb-step-title">
                                <span class="wb-step-num">1</span>
                                <span>{{ __('whatsapp_step_create_app') }}</span>
                            </div>
                            <div class="wb-step-desc">{{ __('whatsapp_step_create_app_desc') }}</div>
                        </div>

                        <div class="wb-step">
                            <div class="wb-step-title">
                                <span class="wb-step-num">2</span>
                                <span>{{ __('whatsapp_step_add_product') }}</span>
                            </div>
                            <div class="wb-step-desc">{{ __('whatsapp_step_add_product_desc') }}</div>
                        </div>

                        <div class="wb-step">
                            <div class="wb-step-title">
                                <span class="wb-step-num">3</span>
                                <span>{{ __('whatsapp_step_webhook') }}</span>
                            </div>
                            <div class="wb-step-desc">{{ __('whatsapp_step_webhook_desc') }}</div>
                        </div>

                        <div class="wb-step">
                            <div class="wb-step-title">
                                <span class="wb-step-num">4</span>
                                <span>{{ __('whatsapp_step_tokens') }}</span>
                            </div>
                            <div class="wb-step-desc">{{ __('whatsapp_step_tokens_desc') }}</div>
                        </div>

                        <div class="wb-step">
                            <div class="wb-step-title">
                                <span class="wb-step-num">5</span>
                                <span>{{ __('whatsapp_step_fill_settings') }}</span>
                            </div>
                            <div class="wb-step-desc">{{ __('whatsapp_step_fill_settings_desc') }}</div>
                        </div>
                    </div>
                </div>

                <div class="wb-card">
                    <div class="wb-card-head">
                        <span>{{ __('whatsapp_setup_values') }}</span>
                        <span class="wb-pill {{ ($hasRequired ?? false) ? 'is-ok' : 'is-danger' }}">
                            {{ ($hasRequired ?? false) ? __('whatsapp_settings_ready') : __('whatsapp_settings_missing') }}
                        </span>
                    </div>
                    <div class="wb-card-body">
                        <div class="wb-kv">
                            <div class="wb-kv-k">{{ __('whatsapp_webhook_callback_url') }}</div>
                            <div class="wb-kv-v">
                                <div class="wb-code" data-copy="{{ $webhookUrl }}">{{ $webhookUrl }}</div>
                                <button class="wb-copy" type="button" data-copy-btn="{{ $webhookUrl }}">{{ __('whatsapp_copy') }}</button>
                            </div>
                        </div>
                        <div class="wb-kv">
                            <div class="wb-kv-k">{{ __('whatsapp_webhook_verify_url') }}</div>
                            <div class="wb-kv-v">
                                <div class="wb-code" data-copy="{{ $verifyUrl }}">{{ $verifyUrl }}</div>
                                <button class="wb-copy" type="button" data-copy-btn="{{ $verifyUrl }}">{{ __('whatsapp_copy') }}</button>
                            </div>
                        </div>
                        <div class="wb-kv">
                            <div class="wb-kv-k">{{ __('whatsapp_verify_token') }}</div>
                            <div class="wb-kv-v">
                                <div class="wb-code">{{ __('whatsapp_verify_token_hint') }}</div>
                            </div>
                        </div>
                        <div class="wb-kv">
                            <div class="wb-kv-k">{{ __('whatsapp_phone_number_id') }}</div>
                            <div class="wb-kv-v">
                                <span class="wb-pill">{{ data_get($settings, 'phone_number_id') ?: '—' }}</span>
                            </div>
                        </div>
                        <div class="wb-kv">
                            <div class="wb-kv-k">{{ __('whatsapp_api_version') }}</div>
                            <div class="wb-kv-v">
                                <span class="wb-pill">{{ data_get($settings, 'api_version') ?: '—' }}</span>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    </section>
    </div>
    @include('crm.partials.help-modal', [
        'title' => __('crm_help_setup_title'),
        'description' => __('crm_help_setup_desc'),
    ])
@endsection

@section('js')
    @stack('whatsapp-settings-scripts')
    <script>
        (function () {
            function showLinkedTab(hash) {
                const tabId = hash === '#whatsapp-connection-guide' ? 'whatsapp-guide-tab'
                    : hash === '#whatsapp-account-settings' ? 'whatsapp-settings-tab' : null;
                const tab = tabId ? document.getElementById(tabId) : null;
                if (tab) {
                    bootstrap.Tab.getOrCreateInstance(tab).show();
                }
            }

            document.querySelectorAll('[data-whatsapp-tab]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    showLinkedTab(link.hash);
                    const tab = document.getElementById(link.dataset.whatsappTab);
                    if (tab) {
                        tab.focus();
                    }
                });
            });
            showLinkedTab(window.location.hash);
            window.addEventListener('hashchange', function () {
                showLinkedTab(window.location.hash);
            });

            const root = document.getElementById('whatsapp-setup-root');
            if (!root) return;
            const tCopied = root.dataset.tCopied || 'Copied';
            document.addEventListener('click', function (e) {
                const btn = e.target && e.target.closest ? e.target.closest('[data-copy-btn]') : null;
                if (!btn) return;
                const text = btn.getAttribute('data-copy-btn') || '';
                if (!text) return;

                const done = function () {
                    if (window.successToster) {
                        successToster(tCopied);
                    } else {
                        alert(tCopied);
                    }
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done);
                } else {
                    const el = document.createElement('textarea');
                    el.value = text;
                    document.body.appendChild(el);
                    el.select();
                    document.execCommand('copy');
                    document.body.removeChild(el);
                    done();
                }
            });
        })();
    </script>
@endsection
