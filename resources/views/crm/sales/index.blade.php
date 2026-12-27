@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <link rel="stylesheet" href="{{ asset('admin/assets/cssbundle/dataTables.min.css') }}">
    @include('sanad.components.date-range-picker-style')
    <style>
        #crm-sales-root .crm-sales-filters { display: contents; }
        #crm-sales-root .crm-sales-filters > .crm-sales-filter {
            flex-shrink: 0;
            padding-right: calc(var(--bs-gutter-x) * .5);
            padding-left: calc(var(--bs-gutter-x) * .5);
            margin-top: var(--bs-gutter-y);
        }
        #crm-sales-root .crm-date-range-pill { position: relative; }
        #crm-sales-root .crm-date-range-icon { display: none; }
        @media (max-width: 767.98px) {
            #crm-sales-root .crm-sales-filters {
                flex: 0 0 100%;
                max-width: 100%;
                display: flex;
                flex-wrap: nowrap;
                align-items: stretch;
                gap: .5rem;
                overflow-x: auto;
                overflow-y: hidden;
                scrollbar-width: none;
                -webkit-overflow-scrolling: touch;
                padding-bottom: .15rem;
            }
            #crm-sales-root .crm-sales-filters::-webkit-scrollbar { display: none; }
            #crm-sales-root .crm-sales-filters > .crm-sales-filter {
                flex: 0 0 auto;
                width: auto;
                max-width: none;
                min-width: 6.5rem;
                padding: .3rem .45rem .25rem;
                margin-top: 0;
                display: flex;
                flex-direction: column;
                justify-content: center;
                border: 1px solid var(--bs-border-color, #dee2e6);
                border-radius: 999px;
                background-color: var(--bs-body-bg, #fff);
            }
            #crm-sales-root .crm-sales-filters > .crm-sales-filter:nth-child(2) { min-width: 7.5rem; }
            #crm-sales-root .crm-sales-filters > .crm-sales-filter:nth-child(3) { min-width: 6.5rem; }
            #crm-sales-root .crm-sales-filter-label {
                position: static;
                display: block;
                width: auto;
                height: auto;
                margin: 0 0 .1rem;
                padding: 0;
                overflow: hidden;
                clip: auto;
                font-size: .625rem;
                line-height: 1;
                white-space: nowrap;
                border: 0;
                color: var(--crm-muted, #6b7280);
            }
            #crm-sales-root .crm-sales-filters .form-select,
            #crm-sales-root .crm-sales-filters .form-control {
                height: 1.35rem;
                min-height: 1.35rem;
                width: 100%;
                padding-block: 0;
                padding-inline-start: .05rem;
                padding-inline-end: 1.5rem;
                border: 0;
                border-radius: 0;
                background-color: transparent;
                font-size: .8rem;
                line-height: 1.2;
                text-overflow: ellipsis;
                box-shadow: none;
            }
            #crm-sales-root .crm-sales-filter:focus-within {
                border-color: var(--bs-primary, #0d6efd);
                box-shadow: 0 0 0 .15rem rgba(var(--bs-primary-rgb, 13, 110, 253), .2);
            }
            #crm-sales-root .crm-date-range-pill .form-control { padding-inline-end: 2.25rem; }
            #crm-sales-root .crm-date-range-icon {
                display: block;
                position: absolute;
                inset-inline-end: .8rem;
                top: 50%;
                transform: translateY(-50%);
                font-size: .85rem;
                color: var(--crm-muted, #6b7280);
                pointer-events: none;
            }
        }
    </style>
@endsection

@php($crmSalesUser = auth('crm')->user())
@php($canEditSales   = $crmSalesUser?->canAccess('crm_sales_edit')   ?? false)
@php($canDeleteSales = $crmSalesUser?->canAccess('crm_sales_delete') ?? false)

@section('content')
    <div id="crm-sales-root"
         data-index-url="{{ route('crm.crm_sales.index') }}"
         data-edit-url-template="{{ route('crm.crm_sales.edit', ['id' => '__ID__']) }}"
         data-delete-url-template="{{ route('crm.crm_sales.destroy', ['id' => '__ID__']) }}"
         data-can-edit="{{ $canEditSales ? 'true' : 'false' }}"
         data-can-delete="{{ $canDeleteSales ? 'true' : 'false' }}">
        <div class="row g-3">
            <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h5 class="mb-0">{{ __('crm_sales') }}</h5>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('crm.crm_sales.export') }}" id="crm-sales-export" data-export-url="{{ route('crm.crm_sales.export') }}" class="btn btn-outline-primary">
                        <i class="fa fa-download" aria-hidden="true"></i> {{ __('crm_sales_fields.export') }}
                    </a>
                @if($canEditSales)
                <a href="{{ route('crm.crm_sales.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus"></i> {{ __('create') }}
                </a>
                @endif
                </div>
            </div>

            <div class="col-12">
                <div class="card mb-3">
                    <div class="card-body py-2">
                        <div class="row g-2 align-items-end">
                            <div class="crm-sales-filters">
                                <div class="col-12 col-sm-6 col-xxl-3 crm-sales-filter">
                                    <label for="crm-sales-filter-user" class="form-label mb-1 small fw-semibold crm-sales-filter-label">{{ __('added_by') }}</label>
                                    <select id="crm-sales-filter-user" class="form-select form-select-sm" aria-label="{{ __('added_by') }}">
                                        <option value="">{{ __('all') }}</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-xxl-3 crm-sales-filter">
                                    <label for="crm-sales-filter-team-member" class="form-label mb-1 small fw-semibold crm-sales-filter-label">{{ __('crm_sales_fields.assignee') }}</label>
                                    <select id="crm-sales-filter-team-member" class="form-select form-select-sm" aria-label="{{ __('crm_sales_fields.assignee') }}">
                                        <option value="">{{ __('all') }}</option>
                                        <option value="0">{{ __('crm_sales_fields.unassigned') }}</option>
                                        @foreach($teamMembers as $member)
                                            <option value="{{ $member->id }}">{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-xxl-3 crm-sales-filter">
                                    <label for="crm-sales-filter-date-range" class="form-label mb-1 small fw-semibold crm-sales-filter-label">{{ __('auth.date_from') }} – {{ __('auth.date_to') }}</label>
                                    <div class="crm-date-range-pill">
                                        <input type="text" id="crm-sales-filter-date-range" class="form-control form-control-sm crm-date-range-input"
                                               data-start-field="#crm-sales-date-from" data-end-field="#crm-sales-date-to"
                                               autocomplete="off" aria-label="{{ __('date_range_placeholder') }}">
                                        <i class="fa fa-calendar crm-date-range-icon" aria-hidden="true"></i>
                                    </div>
                                    <input type="hidden" id="crm-sales-date-from">
                                    <input type="hidden" id="crm-sales-date-to">
                                </div>
                            </div>
                            <div class="col-12 col-sm-6 col-xxl-3 d-flex gap-2">
                                <button type="button" class="btn btn-primary btn-sm w-100" id="crm-sales-filter-apply">
                                    <i class="fa fa-filter"></i> {{ __('auth.filter') }}
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm w-100" id="crm-sales-filter-reset" aria-label="{{ __('crm_sales_filter_reset') }}" title="{{ __('crm_sales_filter_reset') }}">
                                    <i class="fa fa-rotate-left" aria-hidden="true"></i> {{ __('crm_sales_filter_reset') }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table display dataTable table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:60px;">#</th>
                                    <th>{{ __('customer_name') }}</th>
                                    <th>{{ __('phone') }}</th>
                                    <th>{{ __('price') }}</th>
                                    <th>{{ __('request_text') }}</th>
                                    <th>{{ __('crm_sales_fields.assignee') }}</th>
                                    <th>{{ __('crm_sales_fields.appointment_at') }}</th>
                                    <th>{{ __('added_by') }}</th>
                                    <th>{{ __('created_at') }}</th>
                                    @if($canEditSales || $canDeleteSales)
                                    <th style="width:170px;">{{ __('actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody id="crm-sales-body">
                                <tr><td colspan="{{ ($canEditSales || $canDeleteSales) ? 10 : 9 }}" class="text-center text-muted">{{ __('whatsapp_loading') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('crm.partials.help-modal', [
        'title' => __('crm_help_sales_title'),
        'description' => __('crm_help_sales_desc'),
    ])
@endsection

@section('js')
    <script src="{{ asset('admin/assets/js/bundle/dataTables.bundle.js') }}"></script>
    @include('sanad.components.date-range-picker-script')
    <script>
        (function () {
            const root = document.getElementById('crm-sales-root');
            const body = document.getElementById('crm-sales-body');
            const indexUrl = root.dataset.indexUrl;
            const canEdit   = root.dataset.canEdit   === 'true';
            const canDelete = root.dataset.canDelete === 'true';
            const filterUser = document.getElementById('crm-sales-filter-user');
            const filterTeamMember = document.getElementById('crm-sales-filter-team-member');
            const filterDateRange = document.getElementById('crm-sales-filter-date-range');
            const labels = {
                noSales: '{{ __('whatsapp_no_results') }}',
                failed: '{{ __('whatsapp_request_failed') }}',
                confirmDelete: '{{ __('whatsapp_delete_contact_confirm') }}',
            };

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, function (character) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character];
                });
            }

            const hasActions = canEdit || canDelete;
            const colSpan = hasActions ? 10 : 9;

            function render(items) {
                if (!items.length) {
                    body.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-muted">${escapeHtml(labels.noSales)}</td></tr>`;
                    return;
                }

                body.innerHTML = items.map(function (sale) {
                    const requestText = sale.request_text || '';
                    const shortText = requestText.length > 80 ? requestText.slice(0, 80) + '…' : requestText;
                    const addedBy = sale.crm_user ? sale.crm_user.name : '—';
                    const assignee = sale.team_member ? sale.team_member.name : '—';
                    const appointmentAt = sale.appointment_at ? new Date(sale.appointment_at).toLocaleString() : '—';
                    const createdAt = sale.created_at ? new Date(sale.created_at).toLocaleString() : '—';

                    return `
                        <tr>
                            <td>${sale.id}</td>
                            <td>${escapeHtml(sale.customer_name || '')}</td>
                            <td dir="ltr">${escapeHtml(sale.phone || '')}</td>
                            <td>${escapeHtml(sale.price || '')}</td>
                            <td title="${escapeHtml(requestText)}">${escapeHtml(shortText)}</td>
                            <td>${escapeHtml(assignee)}</td>
                            <td><small class="text-muted">${escapeHtml(appointmentAt)}</small></td>
                            <td>${escapeHtml(addedBy)}</td>
                            <td><small class="text-muted">${escapeHtml(createdAt)}</small></td>
                            ${hasActions ? `<td><div class="d-flex gap-1">
                                    ${canEdit ? `<a class="btn btn-sm btn-primary" href="${root.dataset.editUrlTemplate.replace('__ID__', sale.id)}" title="{{ __('edit') }}"><i class="fas fa-pen"></i></a>` : ''}
                                    ${canDelete ? `<button type="button" class="btn btn-sm btn-danger" data-action="delete" data-id="${sale.id}" title="{{ __('delete') }}"><i class="fas fa-trash"></i></button>` : ''}
                                </div></td>` : ''}
                        </tr>
                    `;
                }).join('');
            }

            function load() {
                $.ajax({
                    url: indexUrl,
                    type: 'GET',
                    headers: { 'Accept': 'application/json' },
                    data: {
                        crm_user_id: filterUser.value,
                        team_member_id: filterTeamMember.value,
                        date_from: document.getElementById('crm-sales-date-from').value,
                        date_to: document.getElementById('crm-sales-date-to').value,
                    },
                    success: function (response) {
                        render((response.data || {}).items || []);
                    },
                    error: function () {
                        body.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-danger">${escapeHtml(labels.failed)}</td></tr>`;
                    }
                });
            }

            document.getElementById('crm-sales-export').addEventListener('click', function () {
                const url = new URL(this.dataset.exportUrl);
                const filters = {
                    crm_user_id: filterUser.value,
                    team_member_id: filterTeamMember.value,
                    date_from: document.getElementById('crm-sales-date-from').value,
                    date_to: document.getElementById('crm-sales-date-to').value,
                    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
                };
                Object.entries(filters).forEach(function ([key, value]) {
                    if (value) url.searchParams.set(key, value);
                });
                this.href = url.toString();
            });

            document.getElementById('crm-sales-filter-apply').addEventListener('click', load);
            document.getElementById('crm-sales-filter-reset').addEventListener('click', function () {
                filterUser.value = '';
                filterTeamMember.value = '';
                filterDateRange.value = '';
                document.getElementById('crm-sales-date-from').value = '';
                document.getElementById('crm-sales-date-to').value = '';
                load();
            });

            window.initSanadDateRangePicker('#crm-sales-filter-date-range');
            if (window.matchMedia('(max-width: 767.98px)').matches) {
                filterDateRange.setAttribute('placeholder', @json(__('date')));
            }

            body.addEventListener('click', function (event) {
                const button = event.target.closest('[data-action="delete"]');
                if (!button) return;

                const doDelete = function () {
                    $.ajax({
                        url: root.dataset.deleteUrlTemplate.replace('__ID__', button.dataset.id),
                        type: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        success: function () {
                            if (window.successToster) successToster('{{ __('auth.done successfully') }}');
                            load();
                        },
                        error: function () {
                            if (window.errorToster) errorToster(labels.failed);
                        }
                    });
                };

                if (window.Swal) {
                    Swal.fire({
                        text: labels.confirmDelete,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: '{{ __('delete') }}',
                        cancelButtonText: '{{ __('cancel') }}',
                    }).then(function (result) { if (result.isConfirmed) doDelete(); });
                } else if (window.confirm(labels.confirmDelete)) {
                    doDelete();
                }
            });

            load();
        })();
    </script>
@endsection
