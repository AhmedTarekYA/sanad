@php($sale = $sale ?? null)
<form id="crm-sale-form" data-action="{{ $action }}">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div id="crm-sale-error" class="alert alert-danger d-none" role="alert"></div>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('customer_name') }}</label>
            <input type="text" name="customer_name" class="form-control" maxlength="255" value="{{ old('customer_name', $sale->customer_name ?? '') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('phone') }}</label>
            <input type="text" name="phone" class="form-control" dir="ltr" maxlength="30" value="{{ old('phone', $sale->phone ?? '') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('price') }}</label>
            <input type="number" step="0.01" min="0" name="price" class="form-control" dir="ltr" value="{{ old('price', $sale->price ?? '') }}">
        </div>
        <div class="col-md-6">
            <label for="crm-sale-team-member" class="form-label fw-semibold">{{ __('crm_sales_fields.assignee') }} <span class="text-muted small">({{ __('crm_sales_fields.optional') }})</span></label>
            <select id="crm-sale-team-member" name="team_member_id" class="form-select"
                data-slots-url="{{ route('crm.team.appointment_slots', ['id' => 'TEAM_MEMBER_ID']) }}"
                aria-describedby="crm-sale-team-member-hint crm-sale-team-member-id-error">
                <option value="">{{ __('crm_sales_fields.unassigned') }}</option>
                @foreach($teamMembers as $member)
                    <option value="{{ $member->id }}" @selected((string) old('team_member_id', $sale?->team_member_id) === (string) $member->id)>{{ $member->name }}{{ $member->is_active ? '' : ' ('.__('inactive').')' }}</option>
                @endforeach
            </select>
            <div class="form-text" id="crm-sale-team-member-hint">{{ __('crm_sales_fields.assignee_hint') }}</div>
            <div class="invalid-feedback" id="crm-sale-team-member-id-error"></div>
        </div>
        <div class="col-md-6">
            <label for="crm-sale-manual-appointment" class="form-label fw-semibold">{{ __('crm_sales_fields.appointment_at') }} <span class="text-muted small">({{ __('crm_sales_fields.optional') }})</span></label>
            <input type="hidden" id="crm-sale-appointment" name="appointment_at"
                data-initial-appointment="{{ session()->hasOldInput('appointment_at') ? '' : $sale?->appointment_at?->toIso8601String() }}">
            <input type="hidden" id="crm-sale-timezone" name="timezone">
            <input type="datetime-local" id="crm-sale-manual-appointment" class="form-control" dir="ltr"
                aria-describedby="crm-sale-appointment-hint crm-sale-appointment-at-error"
                value="{{ old('appointment_at', $sale?->appointment_at?->format('Y-m-d\TH:i')) }}">
            <div id="crm-sale-scheduled-appointment" class="d-none">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label for="crm-sale-appointment-date" class="form-label small">{{ __('crm_sales_fields.appointment_date') }}</label>
                        <input type="date" id="crm-sale-appointment-date" class="form-control" dir="ltr"
                            aria-describedby="crm-sale-appointment-hint crm-sale-appointment-at-error">
                    </div>
                    <div class="col-sm-6">
                        <label for="crm-sale-appointment-slot" class="form-label small">{{ __('crm_sales_fields.appointment_time') }}</label>
                        <select id="crm-sale-appointment-slot" class="form-select" dir="ltr" disabled
                            aria-describedby="crm-sale-appointment-hint crm-sale-appointment-at-error">
                            <option value="">{{ __('crm_sales_fields.appointment_select_date') }}</option>
                        </select>
                    </div>
                </div>
                <div id="crm-sale-appointment-status" class="visually-hidden" role="status" aria-live="polite"></div>
            </div>
            <div class="form-text" id="crm-sale-appointment-hint">{{ __('crm_sales_fields.appointment_hint') }}</div>
            <div class="invalid-feedback" id="crm-sale-appointment-at-error"></div>
        </div>
        <div class="col-12">
            <label class="form-label fw-semibold">{{ __('request_text') }}</label>
            <textarea name="request_text" class="form-control" rows="4" maxlength="5000">{{ old('request_text', $sale->request_text ?? '') }}</textarea>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit">{{ __('save') }}</button>
        <a href="{{ route('crm.crm_sales.index') }}" class="btn btn-outline-secondary">{{ __('cancel') }}</a>
    </div>
</form>
