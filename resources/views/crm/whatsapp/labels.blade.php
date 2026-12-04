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
@endsection

@section('js')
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
