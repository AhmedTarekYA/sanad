@extends('crm.layout')

@section('page-title', $pageTitle)

@section('content')
    @php
        $offerUser = auth('crm')->user();
        $canCreateOffers = $offerUser->canAccess('crm_offers_create');
        $canEditOffers = $offerUser->canAccess('crm_offers_edit');
        $canDeleteOffers = $offerUser->canAccess('crm_offers_delete');
    @endphp
    <div id="crm-offers-root">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h4 class="mb-0">{{ __('crm_offers.title') }}</h4>
            @if($canCreateOffers)
                <a class="btn btn-primary" href="{{ route('crm.crm_offers.create') }}"><i class="fal fa-plus me-1" aria-hidden="true"></i>{{ __('crm_offers.create') }}</a>
            @endif
        </div>
        <div class="alert alert-danger d-none" id="offers-error" role="alert"></div>
        <div class="card">
            @if($offers->isEmpty())
                <div class="card-body text-center py-5">
                    <i class="fal fa-gift fa-2x text-muted mb-3" aria-hidden="true"></i>
                    <h5>{{ __('crm_offers.empty') }}</h5>
                    @if($canCreateOffers)<p class="text-muted mb-0">{{ __('crm_offers.empty_hint') }}</p>@endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">{{ __('crm_offers.image') }}</th>
                                <th scope="col">{{ __('crm_offers.name') }}</th>
                                <th scope="col">{{ __('crm_offers.ends_at') }}</th>
                                <th scope="col">{{ __('crm_offers.description') }}</th>
                                <th scope="col">{{ __('actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($offers as $offer)
                                <tr>
                                    <td>{{ $offers->firstItem() + $loop->index }}</td>
                                    <td><img src="{{ $offer->image_url }}" alt="{{ $offer->name }}" loading="lazy" width="64" height="52" class="rounded-2" style="object-fit:cover;"></td>
                                    <td><a class="fw-semibold text-break" href="{{ route('crm.crm_offers.show', $offer->id) }}">{{ $offer->name }}</a></td>
                                    <td class="text-nowrap"><time datetime="{{ $offer->ends_at->format('Y-m-d') }}" dir="ltr">{{ $offer->ends_at->format('Y-m-d') }}</time></td>
                                    <td>{{ \Illuminate\Support\Str::limit($offer->description ?? '—', 90) }}</td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('crm.crm_offers.show', $offer->id) }}" aria-label="{{ __('crm_offers.details') }}" title="{{ __('crm_offers.details') }}"><i class="fal fa-eye" aria-hidden="true"></i></a>
                                            @if($canEditOffers)
                                                <a class="btn btn-sm btn-primary" href="{{ route('crm.crm_offers.edit', $offer->id) }}" aria-label="{{ __('crm_offers.edit') }}" title="{{ __('crm_offers.edit') }}"><i class="fal fa-pen" aria-hidden="true"></i></a>
                                            @endif
                                            @if($canDeleteOffers)
                                                <button class="btn btn-sm btn-danger offer-delete-button" type="button" data-delete-url="{{ route('crm.crm_offers.destroy', $offer->id) }}" aria-label="{{ __('delete') }}" title="{{ __('delete') }}"><i class="fal fa-trash" aria-hidden="true"></i></button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($offers->hasPages())<div class="card-footer pb-0">{{ $offers->links('pagination::bootstrap-5') }}</div>@endif
            @endif
        </div>
    </div>
@endsection

@section('js')
    <script>
        document.querySelectorAll('.offer-delete-button').forEach(function (button) {
            button.addEventListener('click', function () {
                const executeDelete = function () {
                    const errorBox = document.getElementById('offers-error');
                    errorBox.classList.add('d-none');
                    button.disabled = true;
                    $.ajax({
                        url: button.dataset.deleteUrl,
                        type: 'DELETE',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        success: function () { window.location.reload(); },
                        error: function () {
                            errorBox.textContent = @json(__('crm_offers.failed'));
                            errorBox.classList.remove('d-none');
                            button.disabled = false;
                        }
                    });
                };
                if (window.Swal) {
                    Swal.fire({
                        text: @json(__('crm_offers.delete_confirm')),
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: @json(__('delete')),
                        cancelButtonText: @json(__('cancel')),
                        focusCancel: true
                    }).then(function (result) { if (result.isConfirmed) executeDelete(); });
                } else if (window.confirm(@json(__('crm_offers.delete_confirm')))) {
                    executeDelete();
                }
            });
        });
    </script>
@endsection
