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
         data-index-url="{{ route('crm.crm_offers.index', ['type' => $type, 'page' => $offers->currentPage()]) }}"
         data-show-url-template="{{ route('crm.crm_offers.show', ['id' => '__ID__']) }}"
         data-edit-url-template="{{ route('crm.crm_offers.edit', ['id' => '__ID__']) }}"
         data-delete-url-template="{{ route('crm.crm_offers.destroy', ['id' => '__ID__']) }}"
         data-row-offset="{{ max(0, ($offers->firstItem() ?? 1) - 1) }}"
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
                <form method="GET" action="{{ route('crm.crm_offers.index') }}" class="d-flex flex-wrap align-items-end gap-2">
                    <div>
                        <label for="crm-offers-type" class="form-label">{{ __('crm_offers.type') }}</label>
                        <select id="crm-offers-type" name="type" class="form-select">
                            <option value="" @selected($type === null)>{{ __('crm_offers.all_types') }}</option>
                            <option value="product" @selected($type === 'product')>{{ __('crm_offers.product') }}</option>
                            <option value="offer" @selected($type === 'offer')>{{ __('crm_offers.offer') }}</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">{{ __('crm_offers.filter') }}</button>
                </form>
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
                                    <th>{{ __('crm_offers.price') }}</th>
                                    <th>{{ __('crm_offers.type') }}</th>
                                    <th style="width:120px;">{{ __('crm_offers.ends_at') }}</th>
                                    <th>{{ __('crm_offers.description') }}</th>
                                    @if($canEditOffers || $canDeleteOffers)
                                        <th style="width:130px;">{{ __('actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody id="crm-offers-body">
                                @forelse($offers as $offer)
                                    <tr>
                                        <td>{{ $offers->firstItem() + $loop->index }}</td>
                                        <td><img src="{{ $offer->image_url }}" alt="{{ $offer->name }}" loading="lazy" width="64" height="52" class="rounded-2" style="object-fit:cover;"></td>
                                        <td><a class="fw-semibold text-break" href="{{ route('crm.crm_offers.show', $offer->id) }}">{{ $offer->name }}</a></td>
                                        <td>@if($offer->has_active_discount)<del class="text-muted">{{ $offer->price_with_currency }}</del> <strong>{{ $offer->final_price_with_currency }}</strong>@else{{ $offer->price_with_currency ?? '—' }}@endif</td>
                                        <td><span class="badge {{ $offer->is_offer ? 'bg-warning' : 'bg-primary' }}">{{ $offer->is_offer ? __('crm_offers.offer') : __('crm_offers.product') }}</span></td>
                                        <td>@if($offer->ends_at)<time datetime="{{ $offer->ends_at->format('Y-m-d') }}" dir="ltr">{{ $offer->ends_at->format('Y-m-d') }}</time>@else—@endif</td>
                                        <td>{{ $offer->description ? \Illuminate\Support\Str::limit($offer->description, 80) : '—' }}</td>
                                        @if($canEditOffers || $canDeleteOffers)
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('crm.crm_offers.show', $offer->id) }}" aria-label="{{ __('crm_offers.details') }}"><i class="fal fa-eye" aria-hidden="true"></i></a>
                                                    @if($canEditOffers)
                                                        <a class="btn btn-sm btn-primary" href="{{ route('crm.crm_offers.edit', $offer->id) }}" aria-label="{{ __('crm_offers.edit') }}"><i class="fal fa-pen" aria-hidden="true"></i></a>
                                                    @endif
                                                    @if($canDeleteOffers)
                                                        <button type="button" class="btn btn-sm btn-danger" data-action="delete" data-url="{{ route('crm.crm_offers.destroy', $offer->id) }}" aria-label="{{ __('delete') }}"><i class="fal fa-trash" aria-hidden="true"></i></button>
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ ($canEditOffers || $canDeleteOffers) ? 8 : 7 }}" class="text-center text-muted">{{ __('crm_offers.empty') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($offers->hasPages())
                    <div class="mt-3">{{ $offers->links('pagination::bootstrap-5') }}</div>
                @endif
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
            const rowOffset = parseInt(root.dataset.rowOffset, 10) || 0;
            const colSpan = hasActions ? 8 : 7;
            const labels = {
                product: @json(__('crm_offers.product')),
                offer: @json(__('crm_offers.offer')),
                empty: @json(__('crm_offers.empty')),
                details: @json(__('crm_offers.details')),
                edit: @json(__('crm_offers.edit')),
                remove: @json(__('delete')),
                failed: @json(__('crm_offers.failed')),
            };
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }

            function render(items) {
                if (!items.length) {
                    body.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-muted">${escapeHtml(labels.empty)}</td></tr>`;
                    return;
                }
                body.innerHTML = items.map(function (offer, index) {
                    const desc = offer.description ? (offer.description.length > 80 ? offer.description.slice(0, 80) + '…' : offer.description) : '—';
                    const showUrl = root.dataset.showUrlTemplate.replace('__ID__', offer.id);
                    const editUrl = root.dataset.editUrlTemplate.replace('__ID__', offer.id);
                    const deleteUrl = root.dataset.deleteUrlTemplate.replace('__ID__', offer.id);
                    return `<tr>
                        <td>${rowOffset + index + 1}</td>
                        <td><img src="${escapeHtml(offer.image_url)}" alt="${escapeHtml(offer.name)}" loading="lazy" width="64" height="52" class="rounded-2" style="object-fit:cover;"></td>
                        <td><a class="fw-semibold text-break" href="${escapeHtml(showUrl)}">${escapeHtml(offer.name)}</a></td>
                        <td>${offer.has_active_discount ? `<del class="text-muted">${escapeHtml(offer.price_formatted || offer.price)}</del> <strong>${escapeHtml(offer.final_price_formatted || offer.final_price)}</strong>` : escapeHtml(offer.price_formatted || offer.price || '—')}</td>
                        <td><span class="badge ${offer.is_offer ? 'bg-warning' : 'bg-primary'}">${escapeHtml(offer.is_offer ? labels.offer : labels.product)}</span></td>
                        <td>${offer.ends_at ? `<time datetime="${escapeHtml(offer.ends_at)}" dir="ltr">${escapeHtml(offer.ends_at)}</time>` : '—'}</td>
                        <td>${escapeHtml(desc)}</td>
                        ${hasActions ? `<td><div class="d-flex gap-1">
                            <a class="btn btn-sm btn-outline-secondary" href="${escapeHtml(showUrl)}" aria-label="${escapeHtml(labels.details)}"><i class="fal fa-eye" aria-hidden="true"></i></a>
                            ${canEdit ? `<a class="btn btn-sm btn-primary" href="${escapeHtml(editUrl)}" aria-label="${escapeHtml(labels.edit)}"><i class="fal fa-pen" aria-hidden="true"></i></a>` : ''}
                            ${canDelete ? `<button type="button" class="btn btn-sm btn-danger" data-action="delete" data-url="${escapeHtml(deleteUrl)}" aria-label="${escapeHtml(labels.remove)}"><i class="fal fa-trash" aria-hidden="true"></i></button>` : ''}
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
                        body.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-danger">${escapeHtml(labels.failed)}</td></tr>`;
                    }
                });
            }

            load();
        })();
    </script>
@endsection
