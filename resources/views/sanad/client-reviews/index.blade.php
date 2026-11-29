@extends('sanad.layout.indexs.index')

@section('style')
    <link rel="stylesheet" href="{{ asset('admin') }}/assets/cssbundle/dataTables.min.css">
    @include('sanad.components.date-range-picker-style')
@endsection

@section('page-title')
    {{ __('auth.client_reviews') }}
@endsection

@section('page-links')
    <li class="breadcrumb-item active" aria-current="page">{{ __('auth.client_reviews') }}</li>
@endsection

@section('content')
    @if (checkIfHasPermission('client-reviews-create'))
        {!! addButton(route('client-reviews.create'), __('auth.client_review')) !!}
    @endif

    {{-- Filter Bar --}}
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-8">
                    <label class="form-label mb-1 small fw-semibold" for="filter-date-range">{{ __('auth.date_from') }} – {{ __('auth.date_to') }}</label>
                    <input type="text" id="filter-date-range" class="form-control form-control-sm crm-date-range-input"
                           data-start-field="#filter-date-from" data-end-field="#filter-date-to"
                           autocomplete="off">
                    <input type="hidden" id="filter-date-from">
                    <input type="hidden" id="filter-date-to">
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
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
                <th>{{ __('auth.job') }}</th>
                <th>{{ __('auth.company_name') }}</th>
                <th>{{ __('auth.review_message') }}</th>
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
        $(document).ready(function () {
            window.initSanadDateRangePicker('#filter-date-range');
            let columns = [
                { data: 'DT_RowIndex',   name: 'DT_RowIndex',   orderable: false, searchable: false },
                { data: 'name',          name: 'name',          orderable: false, searchable: true },
                { data: 'job',           name: 'job',           orderable: false, searchable: true },
                { data: 'company_name',  name: 'company_name',  orderable: false, searchable: true },
                { data: 'review_message', name: 'review_message', orderable: false, searchable: true },
                { data: 'actions',       name: 'actions',       orderable: false, searchable: false },
            ];

            showDataTableWithFilters("{{ $dataTableRoute }}", columns, function () {
                return {
                    date_from: $('#filter-date-from').val(),
                    date_to:   $('#filter-date-to').val(),
                };
            });

            $('#btn-filter').on('click', function () {
                window.reloadDataTable();
            });

            $('#btn-reset-filter').on('click', function () {
                $('#filter-date-from').val('');
                $('#filter-date-range').val('');
                $('#filter-date-to').val('');
                window.reloadDataTable();
            });
        });
    </script>
@endsection
