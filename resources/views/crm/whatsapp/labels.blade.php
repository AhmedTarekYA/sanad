@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <style>
        .wb-label-card {
            border-radius: 12px;
            border: 2px solid transparent;
            transition: border-color 0.2s, box-shadow 0.2s, transform 0.15s;
            cursor: pointer;
            text-decoration: none;
            display: block;
            color: inherit;
        }
        .wb-label-card:hover {
            box-shadow: 0 4px 18px rgba(0,0,0,0.10);
            transform: translateY(-2px);
            color: inherit;
        }
        .wb-label-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }
        .wb-label-count {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
        }
    </style>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-12 d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-1">{{ __('whatsapp_labels') }}</h5>
                <small class="text-muted">{{ __('whatsapp_labels_hint') }}</small>
            </div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#wb-create-label-modal">
                <i class="fal fa-plus me-1" aria-hidden="true"></i>{{ __('whatsapp_new_tag') }}
            </button>
        </div>

        @if($tags->isEmpty())
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fal fa-tag fa-3x text-muted mb-3"></i>
                        <p class="fw-semibold mb-1">{{ __('whatsapp_labels_no_tags') }}</p>
                        <p class="text-muted small">{{ __('whatsapp_labels_no_tags_hint') }}</p>
                        <a href="{{ route('crm.whatsapp_chat') }}" class="btn btn-primary mt-2">
                            <i class="fal fa-comments me-1"></i>{{ __('whatsapp_labels_open_chat') }}
                        </a>
                    </div>
                </div>
            </div>
        @else
            {{-- Chart --}}
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">{{ __('whatsapp_labels_conversations_chart') }}</h6>
                    </div>
                    <div class="card-body">
                        <div id="wb-labels-chart"></div>
                    </div>
                </div>
            </div>

            {{-- Cards --}}
            <div class="col-12">
                <div class="row g-3">
                    @foreach($tags as $tag)
                        @php
                            $color = $tag->color ?: '#128C7E';
                        @endphp
                        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                            <a href="{{ route('crm.whatsapp_chat') }}?tag_id={{ $tag->id }}"
                               class="card wb-label-card"
                               style="border-color: {{ $color }}20;">
                                <div class="card-body">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="wb-label-dot" style="background:{{ $color }}"></span>
                                        <span class="fw-semibold text-truncate">{{ $tag->name }}</span>
                                    </div>
                                    <div class="wb-label-count" style="color:{{ $color }}">
                                        {{ $tag->conversations_count }}
                                    </div>
                                    <div class="text-muted small mt-1">{{ __('whatsapp_labels_conversations') }}</div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="modal fade" id="wb-create-label-modal" tabindex="-1" aria-labelledby="wb-create-label-title" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="wb-create-label-form" action="{{ route('crm.whatsapp_chat.tags.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="wb-create-label-title">{{ __('whatsapp_new_tag') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="wb-create-label-error" role="alert"></div>
                    <div class="mb-3">
                        <label for="wb-label-name" class="form-label">{{ __('whatsapp_tag_name') }}</label>
                        <input type="text" class="form-control" id="wb-label-name" name="name" maxlength="80" required aria-describedby="wb-create-label-error">
                    </div>
                    <div class="mb-3">
                        <label for="wb-label-color" class="form-label">{{ __('whatsapp_tag_color') }}</label>
                        <input type="color" class="form-control form-control-color" id="wb-label-color" name="color" value="#128c7e" aria-describedby="wb-create-label-error">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('js')
    <script>
        (function () {
            const form = document.getElementById('wb-create-label-form');
            const error = document.getElementById('wb-create-label-error');
            const submitButton = form.querySelector('[type="submit"]');

            document.getElementById('wb-create-label-modal').addEventListener('shown.bs.modal', function () {
                document.getElementById('wb-label-name').focus();
            });

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                error.classList.add('d-none');
                form.querySelectorAll('[aria-invalid]').forEach(input => input.removeAttribute('aria-invalid'));
                submitButton.disabled = true;
                form.setAttribute('aria-busy', 'true');

                $.ajax({
                    url: form.action,
                    type: 'POST',
                    headers: { 'Accept': 'application/json' },
                    data: $(form).serialize(),
                    success: function () {
                        window.location.reload();
                    },
                    error: function (xhr) {
                        const response = xhr.responseJSON || {};
                        const errors = response.errors || {};
                        error.textContent = Object.values(errors).flat().join(' ') || response.message || @json(__('error'));
                        error.classList.remove('d-none');
                        Object.keys(errors).forEach(function (name) {
                            const input = form.elements.namedItem(name);
                            if (input) input.setAttribute('aria-invalid', 'true');
                        });
                    },
                    complete: function () {
                        submitButton.disabled = false;
                        form.removeAttribute('aria-busy');
                    },
                });
            });
        })();
    </script>
    @if($tags->isNotEmpty())
        <script src="{{ asset('admin/assets/js/bundle/apexcharts.bundle.js') }}"></script>
        <script>
            (function () {
                @php
                    $chartTags = $tags->map(fn ($tag) => [
                        'name' => $tag->name,
                        'count' => $tag->conversations_count,
                        'color' => $tag->color ?: '#128C7E',
                        'url' => route('crm.whatsapp_chat', ['tag_id' => $tag->id]),
                    ])->values();
                @endphp
                const tags = @json($chartTags);
                const names  = tags.map(t => t.name);
                const counts = tags.map(t => t.count);
                const colors = tags.map(t => t.color);
                const urls   = tags.map(t => t.url);

                const isRtl = document.body.getAttribute('data-pc-direction') === 'rtl';

                new ApexCharts(document.querySelector('#wb-labels-chart'), {
                    chart: {
                        type: 'bar',
                        height: Math.max(200, tags.length * 48),
                        toolbar: { show: false },
                        events: {
                            dataPointSelection: function (event, chartContext, config) {
                                window.location.href = urls[config.dataPointIndex];
                            }
                        }
                    },
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 6,
                            distributed: true,
                            dataLabels: { position: 'top' },
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        offsetX: isRtl ? -8 : 8,
                        style: { fontSize: '13px', colors: ['#555'] },
                    },
                    series: [{ name: '{{ __('whatsapp_labels_conversations') }}', data: counts }],
                    xaxis: { categories: names },
                    colors: colors,
                    legend: { show: false },
                    tooltip: {
                        y: { formatter: val => val + ' {{ __('whatsapp_labels_conversations') }}' }
                    },
                    states: {
                        hover: { filter: { type: 'lighten', value: 0.1 } },
                        active: { filter: { type: 'none' } },
                    },
                    grid: { borderColor: 'rgba(0,0,0,0.06)' },
                }).render();
            })();
        </script>
    @endif
@endsection
