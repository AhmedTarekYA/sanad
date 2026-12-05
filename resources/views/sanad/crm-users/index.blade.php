@extends('sanad.layout.indexs.index')

@section('style')
    <link rel="stylesheet" href="{{ asset('admin') }}/assets/cssbundle/dataTables.min.css">
    @include('sanad.components.date-range-picker-style')
@endsection

@section('page-title')
    {{ __('auth.crm_users') }}
@endsection

@section('page-links')
    <li class="breadcrumb-item active" aria-current="page">{{ __('auth.crm_users') }}</li>
@endsection

@section('content')
    @if(checkIfHasPermission('crm-users-create'))
        {!! addButton(route('crm-users.create'), __('auth.crm_user')) !!}
    @endif

    <div class="card mb-3" id="crm-login-link-panel" data-copied="{{ __('copied') }}" data-copy-failed="{{ __('crm_user_profile.copy_failed') }}">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" id="copy-crm-login-link" class="btn btn-outline-primary" aria-label="{{ __('crm_user_profile.copy_crm_link') }}">
                    <i class="ti ti-copy me-1" aria-hidden="true"></i>{{ __('crm_user_profile.crm_link') }}
                </button>
                <label for="crm-login-link" class="visually-hidden">{{ __('crm_user_profile.crm_link') }}</label>
                <input type="url" id="crm-login-link" class="form-control" style="max-width:420px;" dir="ltr" readonly value="https://crm.sanadcx.com/login">
            </div>
            <p id="crm-login-copy-status" class="small mt-2 mb-0" role="status" aria-live="polite"></p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label mb-1 small fw-semibold">{{ __('auth.status') }}</label>
                    <select id="filter-status" class="form-select form-select-sm">
                        <option value="">{{ __('all') }}</option>
                        <option value="1">{{ __('active') }}</option>
                        <option value="0">{{ __('inactive') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label mb-1 small fw-semibold" for="filter-date-range">{{ __('auth.date_from') }} – {{ __('auth.date_to') }}</label>
                    <input type="text" id="filter-date-range" class="form-control form-control-sm crm-date-range-input"
                           data-start-field="#filter-date-from" data-end-field="#filter-date-to"
                           autocomplete="off">
                    <input type="hidden" id="filter-date-from">
                    <input type="hidden" id="filter-date-to">
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button id="btn-filter" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="ti ti-filter me-1"></i>{{ __('auth.filter') }}
                    </button>
                    <button id="btn-reset-filter" class="btn btn-outline-secondary btn-sm" aria-label="{{ __('date_range_reset') }}" title="{{ __('date_range_reset') }}">
                        <i class="ti ti-refresh"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <table id="dataTableObject" class="table display dataTable table-hover" style="width:100%">
        <thead>
            <tr>
                <th>{{ __('auth.SL') }}</th>
                <th>{{ __('auth.name') }}</th>
                <th>{{ __('auth.email') }}</th>
                <th>{{ __('auth.subscription_ends_at') }}</th>
                <th>{{ __('auth.status') }}</th>
                <th>{{ __('auth.actions') }}</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
@endsection

@section('js')
    <script src="{{ asset('admin') }}/assets/js/bundle/dataTables.bundle.js"></script>
    @include('sanad.components.date-range-picker-script')
    <script>
        (function () {
            const panel = document.getElementById('crm-login-link-panel');
            const button = document.getElementById('copy-crm-login-link');
            const input = document.getElementById('crm-login-link');
            const status = document.getElementById('crm-login-copy-status');
            if (!panel || !button || !input || !status) return;

            button.addEventListener('click', async function () {
                status.textContent = '';
                let copied = false;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    try {
                        await navigator.clipboard.writeText(input.value);
                        copied = true;
                    } catch (error) {
                        copied = false;
                    }
                }
                if (!copied) {
                    input.focus();
                    input.select();
                    input.setSelectionRange(0, input.value.length);
                    try {
                        copied = document.execCommand('copy');
                    } catch (error) {
                        copied = false;
                    }
                }
                status.textContent = copied ? panel.dataset.copied : panel.dataset.copyFailed;
                status.classList.toggle('text-success', copied);
                status.classList.toggle('text-danger', !copied);
                if (copied) button.focus();
            });
        })();
    </script>
    <script>
        $(document).ready(function () {
            window.initSanadDateRangePicker('#filter-date-range');
            let columns = [
                { data: 'DT_RowIndex',           name: 'DT_RowIndex',           orderable: false, searchable: false },
                { data: 'name',                  name: 'name',                  orderable: false, searchable: true },
                { data: 'email',                 name: 'email',                 orderable: false, searchable: true },
                { data: 'subscription_ends_at',  name: 'subscription_ends_at',  orderable: true,  searchable: false },
                { data: 'is_active',             name: 'is_active',             orderable: false, searchable: false },
                { data: 'actions',               name: 'actions',               orderable: false, searchable: false },
            ];

            showDataTableWithFilters("{{ $dataTableRoute }}", columns, function () {
                return {
                    status:    $('#filter-status').val(),
                    date_from: $('#filter-date-from').val(),
                    date_to:   $('#filter-date-to').val(),
                };
            });

            $('#btn-filter').on('click', function () { window.reloadDataTable(); });
            $('#btn-reset-filter').on('click', function () {
                $('#filter-status, #filter-date-from, #filter-date-to, #filter-date-range').val('');
                window.reloadDataTable();
            });
        });
    </script>
@endsection
