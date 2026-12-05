@extends('sanad.layout.indexs.index')

@section('page-title', __('crm_user_profile.title').' · '.$owner->name)

@section('page-links')
    <li class="breadcrumb-item"><a href="{{ route('crm-users.index') }}">{{ __('auth.crm_users') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('crm_user_profile.title') }}</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-primary flex-shrink-0 fs-3" style="width:72px;height:72px;" aria-hidden="true">{{ mb_strtoupper(mb_substr($owner->name, 0, 1)) }}</span>
            <div>
                <h1 class="h4 mb-1">{{ $owner->name }}</h1>
                <p class="text-muted mb-0">{{ __('crm_user_profile.all_time') }}</p>
            </div>
        </div>
        <a href="{{ route('crm-users.index') }}" class="btn btn-outline-secondary">{{ __('crm_user_profile.back') }}</a>
    </div>

    <section class="card mb-4" aria-labelledby="profile-account-title">
        <div class="card-header"><h2 class="h5 mb-0" id="profile-account-title">{{ __('crm_user_profile.account_details') }}</h2></div>
        <div class="card-body">
            <dl class="row g-3 mb-0">
                <div class="col-md-6 col-xl-4">
                    <dt class="text-muted fw-normal mb-1">{{ __('crm_user_profile.email') }}</dt>
                    <dd class="mb-0 text-break" dir="ltr">{{ $owner->email }}</dd>
                </div>
                <div class="col-md-6 col-xl-4">
                    <dt class="text-muted fw-normal mb-1">{{ __('crm_user_profile.phone') }}</dt>
                    <dd class="mb-0" dir="ltr">{{ $owner->phone ?: '—' }}</dd>
                </div>
                <div class="col-md-6 col-xl-4">
                    <dt class="text-muted fw-normal mb-1">{{ __('crm_user_profile.created_at') }}</dt>
                    <dd class="mb-0" dir="ltr">{{ $owner->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                <div class="col-md-6 col-xl-4">
                    <dt class="text-muted fw-normal mb-1">{{ __('crm_user_profile.status') }}</dt>
                    <dd class="mb-0"><span class="badge {{ $owner->is_active ? 'bg-success' : 'bg-danger' }}">{{ $owner->is_active ? __('active') : __('inactive') }}</span></dd>
                </div>
                <div class="col-md-6 col-xl-4">
                    <dt class="text-muted fw-normal mb-1">{{ __('crm_user_profile.subscription') }}</dt>
                    <dd class="mb-0"><span class="badge {{ $subscription['expired'] ? 'bg-danger' : 'bg-success' }}">{{ $subscription['expired'] ? __('crm_user_profile.subscription_expired') : __('crm_user_profile.subscription_active') }}</span></dd>
                </div>
                <div class="col-md-6 col-xl-4">
                    <dt class="text-muted fw-normal mb-1">{{ __('crm_user_profile.subscription_ends_at') }}</dt>
                    <dd class="mb-0">@if($owner->subscription_ends_at)<span dir="ltr">{{ $owner->subscription_ends_at->format('Y-m-d H:i') }}</span>@else{{ __('crm_user_profile.unlimited') }}@endif</dd>
                </div>
            </dl>
        </div>
    </section>

    <div class="row g-3 mb-4">
        @foreach(['users' => 'active_users', 'team' => 'active_team', 'whatsapp_accounts' => 'active_whatsapp_accounts', 'contacts' => null, 'conversations' => null, 'messages' => null] as $key => $activeKey)
            <div class="col-6 col-xl-4">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <h2 class="h6 text-muted mb-2">{{ __('crm_user_profile.'.$key) }}</h2>
                        <p class="h3 mb-1" data-stat="{{ $key }}">{{ number_format($statistics[$key]) }}</p>
                        @if($activeKey)<small class="text-muted">{{ __('crm_user_profile.active_count', ['count' => number_format($statistics[$activeKey])]) }}</small>@endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            'activity' => ['inbound_messages', 'outbound_messages', 'unread_messages', 'open_conversations', 'resolved_conversations', 'quick_replies'],
            'catalogue_sales' => ['products', 'offers', 'expired_offers', 'sales', 'sales_total', 'assistant_documents'],
            'broadcasts_summary' => ['broadcasts', 'draft_broadcasts', 'scheduled_broadcasts', 'sending_broadcasts', 'sent_broadcasts', 'canceled_broadcasts'],
        ] as $group => $keys)
            <div class="col-xl-4">
                <section class="card h-100 mb-0" aria-labelledby="profile-{{ $group }}-title">
                    <div class="card-header"><h2 class="h5 mb-0" id="profile-{{ $group }}-title">{{ __('crm_user_profile.'.$group) }}</h2></div>
                    <div class="card-body">
                        <dl class="mb-0">
                            @foreach($keys as $key)
                                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                    <dt class="fw-normal text-muted">{{ __('crm_user_profile.'.$key) }}</dt>
                                    <dd class="fw-semibold mb-0" data-stat="{{ $key }}" dir="ltr">{{ number_format((float) $statistics[$key], $key === 'sales_total' ? 2 : 0) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @if($group === 'activity')
                            <p class="small text-muted mb-0">{{ __('crm_user_profile.last_message_at') }}: <span dir="ltr">{{ $statistics['last_message_at'] ?? '—' }}</span></p>
                        @elseif($group === 'catalogue_sales')
                            <p class="small text-muted mb-0">{{ $statistics['assistant_configured'] ? __('crm_user_profile.assistant_configured') : __('crm_user_profile.assistant_not_configured') }}</p>
                        @endif
                    </div>
                </section>
            </div>
        @endforeach
    </div>

    <section class="card mb-4" id="tenant-users" aria-labelledby="profile-users-title">
        <div class="card-header">
            <h2 class="h5 mb-1" id="profile-users-title">{{ __('crm_user_profile.users') }} ({{ number_format($tenantUsers->total()) }})</h2>
            <p class="text-muted small mb-0">{{ __('crm_user_profile.users_hint') }}</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>
                    <th scope="col">{{ __('crm_user_profile.name') }}</th>
                    <th scope="col">{{ __('crm_user_profile.email') }}</th>
                    <th scope="col">{{ __('crm_user_profile.phone') }}</th>
                    <th scope="col">{{ __('crm_user_profile.role') }}</th>
                    <th scope="col">{{ __('crm_user_profile.status') }}</th>
                    <th scope="col">{{ __('crm_user_profile.joined_at') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($tenantUsers as $user)
                        <tr>
                            <th scope="row">{{ $user->name }}</th>
                            <td class="text-break" dir="ltr">{{ $user->email }}</td>
                            <td dir="ltr">{{ $user->phone ?: '—' }}</td>
                            <td>{{ $user->role === 'admin' ? __('crm_user_profile.administrator') : __('crm_user_profile.employee') }}</td>
                            <td><span class="badge {{ $user->is_active ? 'bg-success' : 'bg-danger' }}">{{ $user->is_active ? __('active') : __('inactive') }}</span></td>
                            <td dir="ltr">{{ $user->created_at?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('crm_user_profile.no_users') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tenantUsers->hasPages())<div class="card-footer">{{ $tenantUsers->fragment('tenant-users')->links('pagination::bootstrap-5') }}</div>@endif
    </section>

    <section class="card mb-4" id="tenant-team" aria-labelledby="profile-team-title">
        <div class="card-header">
            <h2 class="h5 mb-1" id="profile-team-title">{{ __('crm_user_profile.team') }} ({{ number_format($teamMembers->total()) }})</h2>
            <p class="text-muted small mb-0">{{ __('crm_user_profile.team_hint') }}</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>
                    <th scope="col">{{ __('crm_user_profile.name') }}</th>
                    <th scope="col">{{ __('crm_user_profile.phone') }}</th>
                    <th scope="col">{{ __('crm_user_profile.specialty') }}</th>
                    <th scope="col">{{ __('crm_user_profile.session_duration') }}</th>
                    <th scope="col">{{ __('crm_user_profile.schedule_days') }}</th>
                    <th scope="col">{{ __('crm_user_profile.status') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($teamMembers as $member)
                        <tr>
                            <th scope="row">{{ $member->name }}</th>
                            <td dir="ltr">{{ $member->phone ?: '—' }}</td>
                            <td>{{ $member->specialty ?: '—' }}</td>
                            <td>{{ __('crm_user_profile.minutes', ['count' => $member->session_duration]) }}</td>
                            <td>{{ $member->schedules_count }}</td>
                            <td><span class="badge {{ $member->is_active ? 'bg-success' : 'bg-danger' }}">{{ $member->is_active ? __('active') : __('inactive') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('crm_user_profile.no_team') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($teamMembers->hasPages())<div class="card-footer">{{ $teamMembers->fragment('tenant-team')->links('pagination::bootstrap-5') }}</div>@endif
    </section>

    <section class="card mb-0" aria-labelledby="profile-whatsapp-title">
        <div class="card-header"><h2 class="h5 mb-0" id="profile-whatsapp-title">{{ __('crm_user_profile.whatsapp_accounts') }}</h2></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th scope="col">{{ __('crm_user_profile.name') }}</th>
                    <th scope="col">{{ __('crm_user_profile.phone_number_id') }}</th>
                    <th scope="col">{{ __('crm_user_profile.status') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($whatsappAccounts as $account)
                        <tr>
                            <th scope="row">{{ $account->name ?: '—' }}</th>
                            <td dir="ltr">{{ $account->phone_number_id ?: '—' }}</td>
                            <td><span class="badge {{ $account->is_active ? 'bg-success' : 'bg-danger' }}">{{ $account->is_active ? __('active') : __('inactive') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">{{ __('crm_user_profile.no_accounts') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
