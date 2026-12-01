@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <link rel="stylesheet" href="{{ asset('admin/assets/cssbundle/dataTables.min.css') }}">
@endsection

@section('content')
    @php
        $offerUser = auth('crm')->user();
        $canCreateOffers = $offerUser->canAccess('crm_offers_create');
        $canEditOffers = $offerUser->canAccess('crm_offers_edit');
        $canDeleteOffers = $offerUser->canAccess('crm_offers_delete');
    @endphp
    <div id="crm-offers-root"
         data-index-url="{{ route('crm.crm_offers.index') }}"
         data-show-url-template="{{ route('crm.crm_offers.show', ['id' => '__ID__']) }}"
         data-edit-url-template="{{ route('crm.crm_offers.edit', ['id' => '__ID__']) }}"
         data-delete-url-template="{{ route('crm.crm_offers.destroy', ['id' => '__ID__']) }}"
         data-can-create="{{ $canCreateOffers ? 'true' : 'false' }}"
         data-can-edit="{{ $canEditOffers ? 'true' : 'false' }}"
         data-can-delete="{{ $canDeleteOffers ? 'true' : 'false' }}">
        <div class="row g-3">
            <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h5 class="mb-0">{{ __('crm_offers.title') }}</h5>
                @if($canCreateOffers)
                    <a href="{{ route('crm.crm_offers.create') }}" class="btn btn-primary">
                        <i class="fal fa-plus me-1" aria-hidden="true"></i>{{ __('crm_offers.create') }}
                    </a>
                @endif
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="table-responsive">
                        <table class="table display dataTable table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th style="width:90px;">{{ __('crm_offers.image') }}</th>
                                    <th>{{ __('crm_offers.name') }}</th>
                                    <th style="width:120px;">{{ __('crm_offers.ends_at') }}</th>
                                    <th>{{ __('crm_offers.description') }}</th>
                                    @if($canEditOffers || $canDeleteOffers)
                                        <th style="width:130px;">{{ __('actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody id="crm-offers-body">
                                <tr><td colspan="{{ ($canEditOffers || $canDeleteOffers) ? 6 : 5 }}" class="text-center text-muted">{{ __('whatsapp_loading') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('admin/assets/js/bundle/dataTables.bundle.js') }}"></script>
    <script>
        (function () {
            const root = document.getElementById('crm-offers-root');
            const body = document.getElementById('crm-offers-body');
            const canEdit   = root.dataset.canEdit   === 'true';
            const canDelete = root.dataset.canDelete === 'true';
            const hasActions = canEdit || canDelete;
            const colSpan = hasActions ? 6 : 5;
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }

            function render(items) {
                if (!items.length) {
                    body.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-muted">@json(__('crm_offers.empty'))</td></tr>`;
                    return;
                }
                body.innerHTML = items.map(function (offer, index) {
                    const desc = offer.description ? (offer.description.length > 80 ? offer.description.slice(0, 80) + '…' : offer.description) : '—';
                    const showUrl = root.dataset.showUrlTemplate.replace('__ID__', offer.id);
                    const editUrl = root.dataset.editUrlTemplate.replace('__ID__', offer.id);
                    const deleteUrl = root.dataset.deleteUrlTemplate.replace('__ID__', offer.id);
                    return `<tr>
                        <td>${index + 1}</td>
                        <td><img src="${escapeHtml(offer.image_url)}" alt="${escapeHtml(offer.name)}" loading="lazy" width="64" height="52" class="rounded-2" style="object-fit:cover;"></td>
                        <td><a class="fw-semibold text-break" href="${escapeHtml(showUrl)}">${escapeHtml(offer.name)}</a></td>
                        <td><time datetime="${escapeHtml(offer.ends_at)}" dir="ltr">${escapeHtml(offer.ends_at)}</time></td>
                        <td>${escapeHtml(desc)}</td>
                        ${hasActions ? `<td><div class="d-flex gap-1">
                            <a class="btn btn-sm btn-outline-secondary" href="${escapeHtml(showUrl)}" title="@json(__('crm_offers.details'))"><i class="fal fa-eye" aria-hidden="true"></i></a>
                            ${canEdit ? `<a class="btn btn-sm btn-primary" href="${escapeHtml(editUrl)}" title="@json(__('crm_offers.edit'))"><i class="fal fa-pen" aria-hidden="true"></i></a>` : ''}
                            ${canDelete ? `<button type="button" class="btn btn-sm btn-danger" data-action="delete" data-url="${escapeHtml(deleteUrl)}" title="@json(__('delete'))"><i class="fal fa-trash" aria-hidden="true"></i></button>` : ''}
                        </div></td>` : ''}
                    </tr>`;
                }).join('');

                if (canDelete) {
                    body.querySelectorAll('[data-action="delete"]').forEach(function (btn) {
                        btn.addEventListener('click', function () { confirmDelete(btn.dataset.url); });
                    });
                }
            }

            function confirmDelete(url) {
                function execute() {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        success: function () { load(); },
                        error: function () { alert(@json(__('crm_offers.failed'))); }
                    });
                }
                if (window.Swal) {
                    Swal.fire({
                        text: @json(__('crm_offers.delete_confirm')),
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: @json(__('delete')),
                        cancelButtonText: @json(__('cancel')),
                        focusCancel: true
                    }).then(function (result) { if (result.isConfirmed) execute(); });
                } else if (window.confirm(@json(__('crm_offers.delete_confirm')))) {
                    execute();
                }
            }

            function load() {
                $.ajax({
                    url: root.dataset.indexUrl,
                    type: 'GET',
                    headers: { Accept: 'application/json' },
                    success: function (response) {
                        render((response.data || {}).items || []);
                    },
                    error: function () {
                        body.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-danger">@json(__('crm_offers.failed'))</td></tr>`;
                    }
                });
            }

            load();
        })();
    </script>
@endsection
