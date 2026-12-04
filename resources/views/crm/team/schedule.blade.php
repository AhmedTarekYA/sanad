@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <style>
        .crm-schedule-row {
            display: grid;
            grid-template-columns: 130px 1fr 1fr;
            gap: 12px;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }
        .crm-schedule-row:last-child {
            border-bottom: 0;
        }
        .crm-schedule-day-times[hidden] {
            display: none !important;
        }
        @media (max-width: 575.98px) {
            .crm-schedule-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection

@section('content')
    @php
        $schedulesMap = $member->schedules->keyBy('day_of_week');
        $days = [
            0 => __('crm_team_day_sunday'),
            1 => __('crm_team_day_monday'),
            2 => __('crm_team_day_tuesday'),
            3 => __('crm_team_day_wednesday'),
            4 => __('crm_team_day_thursday'),
            5 => __('crm_team_day_friday'),
            6 => __('crm_team_day_saturday'),
        ];
    @endphp

    <div id="crm-schedule-root"
         data-update-url="{{ route('crm.team.schedule.update', $member->id) }}"
         data-t-saved="{{ __('auth.done successfully') }}"
         data-t-error="{{ __('auth.an error occurred') }}"
         data-t-saving="{{ __('whatsapp_saving') }}">

        <div class="row g-3">
            <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="mb-1">{{ __('crm_team_schedule') }}</h5>
                    <div class="text-muted small">
                        {{ $member->name }}
                        @if($member->specialty)
                            &mdash; <span class="badge bg-primary-subtle text-primary">{{ $member->specialty }}</span>
                        @endif
                        &mdash; <span class="badge bg-info-subtle text-info"><i class="fal fa-clock me-1"></i>{{ $member->session_duration }} {{ __('crm_team_minutes') }}</span>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('crm.team.index') }}" class="btn btn-outline-secondary">
                        <i class="fal fa-arrow-left me-1" aria-hidden="true"></i>{{ __('back') }}
                    </a>
                    <button type="button" class="btn btn-primary" id="crm-schedule-save">
                        <i class="fal fa-save me-1" aria-hidden="true"></i>{{ __('save') }}
                    </button>
                </div>
            </div>

            <div class="col-12">
                <div class="alert d-none" id="crm-schedule-feedback" role="alert" aria-live="polite"></div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-light">
                        <strong>{{ __('crm_team_schedule') }}</strong>
                    </div>
                    <div class="card-body">
                        @foreach ($days as $dayIndex => $dayName)
                            @php
                                $schedule = $schedulesMap->get($dayIndex);
                                $isActive = $schedule ? $schedule->is_active : false;
                                $startTime = $schedule ? $schedule->start_time : '09:00';
                                $endTime = $schedule ? $schedule->end_time : '17:00';
                            @endphp
                            <div class="crm-schedule-row" data-day="{{ $dayIndex }}">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           id="crm-schedule-day-{{ $dayIndex }}"
                                           data-day-enabled
                                           {{ $isActive ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="crm-schedule-day-{{ $dayIndex }}">
                                        {{ $dayName }}
                                    </label>
                                </div>
                                <div class="crm-schedule-day-times d-flex align-items-center gap-2" {{ ! $isActive ? 'hidden' : '' }}>
                                    <label class="small text-muted mb-0 text-nowrap">{{ __('crm_team_start_time') }}</label>
                                    <input type="time" class="form-control form-control-sm" data-day-start
                                           value="{{ substr($startTime, 0, 5) }}">
                                </div>
                                <div class="crm-schedule-day-times d-flex align-items-center gap-2" {{ ! $isActive ? 'hidden' : '' }}>
                                    <label class="small text-muted mb-0 text-nowrap">{{ __('crm_team_end_time') }}</label>
                                    <input type="time" class="form-control form-control-sm" data-day-end
                                           value="{{ substr($endTime, 0, 5) }}">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        (function () {
            const root = document.getElementById('crm-schedule-root');
            if (!root) { return; }

            const updateUrl = root.dataset.updateUrl;
            const tSaved = root.dataset.tSaved;
            const tError = root.dataset.tError;
            const tSaving = root.dataset.tSaving;
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const feedback = document.getElementById('crm-schedule-feedback');
            const saveBtn = document.getElementById('crm-schedule-save');
            const defaultBtnHtml = saveBtn ? saveBtn.innerHTML : '';

            function escapeHtml(value) {
                return String(value || '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }

            function setFeedback(type, messages) {
                const items = (Array.isArray(messages) ? messages : [messages]).filter(Boolean);
                feedback.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-danger');
                feedback.innerHTML = items.map(function (m) { return '<div>' + escapeHtml(m) + '</div>'; }).join('');
            }

            function clearFeedback() {
                feedback.className = 'alert d-none';
                feedback.innerHTML = '';
            }

            function setSaving(isSaving) {
                saveBtn.disabled = isSaving;
                saveBtn.innerHTML = isSaving ? escapeHtml(tSaving) : defaultBtnHtml;
            }

            function collectSchedules() {
                const schedules = [];
                root.querySelectorAll('[data-day]').forEach(function (row) {
                    const day = parseInt(row.getAttribute('data-day'), 10);
                    const enabled = row.querySelector('[data-day-enabled]');
                    const startInput = row.querySelector('[data-day-start]');
                    const endInput = row.querySelector('[data-day-end]');

                    schedules.push({
                        day_of_week: day,
                        start_time: startInput ? startInput.value || '09:00' : '09:00',
                        end_time: endInput ? endInput.value || '17:00' : '17:00',
                        is_active: enabled && enabled.checked ? 1 : 0,
                    });
                });
                return schedules;
            }

            function save() {
                clearFeedback();
                setSaving(true);

                const schedules = collectSchedules();
                const data = {};
                schedules.forEach(function (s, i) {
                    data['schedules[' + i + '][day_of_week]'] = s.day_of_week;
                    data['schedules[' + i + '][start_time]'] = s.start_time;
                    data['schedules[' + i + '][end_time]'] = s.end_time;
                    data['schedules[' + i + '][is_active]'] = s.is_active;
                });

                $.ajax({
                    url: updateUrl,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    data: data,
                    success: function () {
                        setFeedback('success', tSaved);
                        if (window.successToster) { successToster(tSaved); }
                    },
                    error: function (xhr) {
                        const resp = xhr.responseJSON || {};
                        const errData = resp.data;
                        const msgs = [];
                        if (errData && typeof errData === 'object') {
                            Object.values(errData).forEach(function (v) {
                                if (Array.isArray(v)) { v.forEach(function (m) { msgs.push(m); }); }
                                else if (v) { msgs.push(String(v)); }
                            });
                        }
                        setFeedback('error', msgs.length ? msgs : (resp.message || tError));
                    },
                    complete: function () {
                        setSaving(false);
                    },
                });
            }

            // Toggle times visibility when day checkbox changes
            root.querySelectorAll('[data-day]').forEach(function (row) {
                const enabled = row.querySelector('[data-day-enabled]');
                if (!enabled) { return; }
                enabled.addEventListener('change', function () {
                    row.querySelectorAll('.crm-schedule-day-times').forEach(function (cell) {
                        cell.hidden = !enabled.checked;
                    });
                });
            });

            if (saveBtn) {
                saveBtn.addEventListener('click', save);
            }
        })();
    </script>
@endsection
